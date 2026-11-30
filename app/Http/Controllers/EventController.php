<?php

namespace App\Http\Controllers;

use App\Models\EventRegistration;
use App\Models\Post;
use App\Support\EventNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Owner side of community events: the ACTIONS only. Reading events (list and one event) is part of Posts now:
 * /posts and /posts/{id} (App\Http\Controllers\PostController). Signing up and cancelling need a signed-in owner and only
 * ever touch that owner's own pets (the owner comes from the session, never from the form). Nobody sees who else signed up.
 *
 * Check-in ID: every sign-up carries a random ticket_code. One owner gets ONE code per event, shared by all of their pets
 * signed up to it (a later sign-up of another pet reuses the code). Staff see the code in the sign-up list.
 *
 * Overbooking: sign-up and cancel lock the event row (SELECT ... FOR UPDATE) as the FIRST query of the transaction,
 * then re-check status, start time, capacity and the per-owner limit before saving. Staff changes to the same event
 * (Staff\PostController) take the same lock, so they never run at the same time as a sign-up.
 */
class EventController extends Controller
{
    /** Where the "Sign in to sign up" button goes: the login page remembers it, then returns the owner to the event. */
    public function start(Post $post): RedirectResponse
    {
        $this->ensureVisible($post);

        return redirect()->route('posts.show', $post);
    }

    /** Sign one or more of the owner's own pets up. All or nothing. */
    public function signUp(Request $request, Post $post): RedirectResponse
    {
        $this->ensureVisible($post);

        $limit = $this->limit();

        $data = $request->validate([
            'pets' => ['required', 'array', 'min:1', 'max:' . $limit],
            'pets.*' => ['integer', 'distinct'],
        ], [
            'pets.required' => 'Tick at least one pet to sign up.',
            'pets.min' => 'Tick at least one pet to sign up.',
            'pets.max' => "You can sign up at most {$limit} pets per event.",
            'pets.*.integer' => 'Choose your pets from the list.',
            'pets.*.distinct' => 'Each pet can only be picked once.',
        ]);

        $owner = $request->user();
        $ids = array_map('intval', $data['pets']);

        // Every picked pet must belong to the signed-in owner.
        $picked = $owner->pets()->whereIn('pet_id', $ids)->get();

        if ($picked->count() !== count($ids)) {
            $this->reject('Choose only your own pets.');
        }

        $ownerPetIds = $owner->pets()->pluck('pet_id')->all();
        $event = null;
        $added = collect();
        $ticket = null;

        DB::transaction(function () use ($post, $limit, $picked, $ownerPetIds, &$event, &$added, &$ticket) {
            $event = Post::whereKey($post->getKey())->lockForUpdate()->firstOrFail(); // must stay the first query

            if ($event->status !== 'Live' || ! $event->isEvent()) {
                $this->reject('This event is no longer available.');
            }

            if ($event->isCancelled()) {
                $this->reject('This event was cancelled, so sign-ups are closed. Nothing was saved.');
            }

            if (! $event->starts_at || ! $event->starts_at->isFuture()) {
                $this->reject('Sign-ups closed when the event started. Nothing was saved.');
            }

            $active = EventRegistration::where('post_id', $event->post_id)->active()->get();
            $mine = $active->whereIn('pet_id', $ownerPetIds);
            $already = $mine->pluck('pet_id')->all();

            $toAdd = $picked->reject(fn ($pet) => in_array($pet->pet_id, $already))->values();

            if ($toAdd->isEmpty()) {
                $this->reject('Those pets are already signed up.');
            }

            if ($mine->count() + $toAdd->count() > $limit) {
                $more = max(0, $limit - $mine->count());

                $this->reject($more === 0
                    ? "You already have {$limit} pets signed up to this event, which is the most one owner can sign up. Nothing was saved."
                    : "You can sign up at most {$limit} pets per event. You already have {$mine->count()}, so you can add {$more} more. Nothing was saved.");
            }

            if ($event->capacity !== null) {
                $left = max(0, $event->capacity - $active->count());

                if ($toAdd->count() > $left) {
                    $this->reject($left === 0
                        ? 'This event is full. Nothing was saved.'
                        : "Only {$left} " . Str::plural('place', $left) . " left, but you picked {$toAdd->count()} pets. Nothing was saved. Pick {$left} or fewer.");
                }
            }

            // One ID per owner per event: reuse the code this owner already has for the event (even from a cancelled row), else make one.
            $ticket = EventRegistration::where('post_id', $event->post_id)
                ->whereIn('pet_id', $ownerPetIds)
                ->whereNotNull('ticket_code')
                ->orderBy('registration_id')
                ->value('ticket_code') ?? EventRegistration::newTicketCode();

            foreach ($toAdd as $pet) {
                // Signing up again after cancelling reactivates the old row (unique post_id + pet_id).
                $row = EventRegistration::where('post_id', $event->post_id)->where('pet_id', $pet->pet_id)->first()
                    ?? new EventRegistration(['post_id' => $event->post_id, 'pet_id' => $pet->pet_id]);

                $row->fill([
                    'status' => EventRegistration::REGISTERED,
                    'ticket_code' => $ticket,
                    'registered_at' => now(),
                    'cancelled_at' => null,
                ])->save();
            }

            $added = $toAdd;
        });

        $names = $added->pluck('pet_name')->all();

        EventNotifier::signedUp($event, $owner, $names, $ticket);

        return redirect()->route('posts.show', $post)->with('signed_up', $names);
    }

    /** Cancel one or more of the owner's own sign-ups, before the event starts. The places are freed. */
    public function cancel(Request $request, Post $post): RedirectResponse
    {
        $this->ensureVisible($post);

        $data = $request->validate([
            'pets' => ['required', 'array', 'min:1', 'max:' . $this->limit()],
            'pets.*' => ['integer', 'distinct'],
        ], [
            'pets.required' => 'Choose a sign-up to cancel.',
            'pets.min' => 'Choose a sign-up to cancel.',
        ]);

        $owner = $request->user();
        $ids = array_map('intval', $data['pets']);

        $picked = $owner->pets()->whereIn('pet_id', $ids)->get();

        if ($picked->count() !== count($ids)) {
            $this->reject('Choose only your own pets.');
        }

        $event = null;
        $cancelled = collect();

        DB::transaction(function () use ($post, $picked, &$event, &$cancelled) {
            $event = Post::whereKey($post->getKey())->lockForUpdate()->firstOrFail(); // must stay the first query

            if ($event->isCancelled()) {
                $this->reject('The clinic cancelled this event, so there is nothing for you to cancel.');
            }

            if (! $event->starts_at || ! $event->starts_at->isFuture()) {
                $this->reject('The event has started, so sign-ups can no longer be cancelled online. Please call ' . config('clinic.phone') . '.');
            }

            $rows = EventRegistration::where('post_id', $event->post_id)
                ->active()
                ->whereIn('pet_id', $picked->pluck('pet_id')->all())
                ->get();

            if ($rows->isEmpty()) {
                $this->reject('Those pets are not signed up.');
            }

            foreach ($rows as $row) {
                $row->update(['status' => EventRegistration::CANCELLED, 'cancelled_at' => now()]);
            }

            $cancelled = $picked->whereIn('pet_id', $rows->pluck('pet_id')->all())->values();
        });

        $names = $cancelled->pluck('pet_name')->all();

        EventNotifier::ownerCancelled($event, $owner, $names);

        return redirect()->route('posts.show', $post)->with('status', 'Sign-up cancelled for ' . implode(', ', $names) . '. The ' . (count($names) === 1 ? 'place was' : 'places were') . ' released.');
    }

    // ------------------------------------------------------------------

    /** Only a Live community event with a complete schedule exists for the public. */
    private function ensureVisible(Post $post): void
    {
        abort_unless(
            $post->isEvent() && $post->status === 'Live' && $post->event_date && $post->start_time && $post->end_time,
            404,
        );
    }

    private function limit(): int
    {
        return max(1, (int) config('events.max_pets_per_owner', 3));
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['pets' => [$message]]);
    }
}
