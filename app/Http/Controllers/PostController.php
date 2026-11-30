<?php

namespace App\Http\Controllers;

use App\Models\EventRegistration;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Owner / visitor side of everything staff publish: disease advisories AND community events, on one page (/posts)
 * and one detail route (/posts/{id}). Read only and public. Only Live posts are ever shown; Draft and Archived
 * posts behave as if they do not exist. Signing up to an event and cancelling are in EventController.
 */
class PostController extends Controller
{
    /** Home page: the latest three advisories sit in their own section (events are not shown here). */
    public function home(): View
    {
        return view('user.home', [
            'latestPosts' => Post::live()->advisories()->latestFirst()->limit(3)->get(),
        ]);
    }

    /**
     * /posts: ?type= all (default) | advisories | events, plus ?q= search.
     *   all        upcoming events, then the advisories (numbered pager)
     *   advisories advisories only
     *   events     upcoming events, then past events
     */
    public function index(Request $request): View
    {
        $q = $request->string('q')->trim()->limit(100, '')->toString();
        $type = in_array($request->query('type'), ['advisories', 'events'], true) ? $request->query('type') : 'all';

        $upcoming = collect();
        $past = collect();
        $posts = null;

        if ($type !== 'advisories') {
            [$upcoming, $past] = $this->events($q, $type === 'events');
        }

        if ($type !== 'events') {
            $posts = Post::live()
                ->advisories()
                ->search($q)
                ->latestFirst()
                ->paginate(6)
                ->withQueryString();
        }

        return view('user.posts', [
            'q' => $q,
            'type' => $type,
            'upcoming' => $upcoming,
            'past' => $past,
            'posts' => $posts,
        ]);
    }

    /** /posts/{post}: one advisory or one event. */
    public function show(Request $request, Post $post): View
    {
        abort_unless($post->status === 'Live', 404);

        return $post->isEvent() ? $this->showEvent($request, $post) : $this->showAdvisory($post);
    }

    // ------------------------------------------------------------------

    private function showAdvisory(Post $post): View
    {
        abort_unless($post->type === Post::TYPE_ADVISORY, 404);

        $post->load('staff');

        $more = Post::live()
            ->advisories()
            ->whereKeyNot($post->getKey())
            ->latestFirst()
            ->limit(3)
            ->get();

        return view('user.post-show', ['post' => $post, 'more' => $more]);
    }

    /** One event. Signed-in owners also see their own pets, which of them are signed up, and their check-in ID. */
    private function showEvent(Request $request, Post $post): View
    {
        // An event without a complete schedule does not exist for the public.
        abort_unless($post->event_date && $post->start_time && $post->end_time, 404);

        $limit = $this->limit();
        $owner = $request->user();

        $pets = $owner ? $owner->pets()->orderBy('pet_name')->get() : collect();

        $mine = $owner
            ? EventRegistration::where('post_id', $post->post_id)->active()->whereIn('pet_id', $pets->pluck('pet_id')->all())->get()
            : collect();

        $activeIds = $mine->pluck('pet_id')->all();

        $signed = $pets->filter(fn ($pet) => in_array($pet->pet_id, $activeIds))->values();
        $available = $pets->reject(fn ($pet) => in_array($pet->pet_id, $activeIds))->values();

        $slotsLeft = $post->slotsLeft();
        $room = max(0, $limit - $signed->count());

        $post->load('staff');

        return view('user.post-show', [
            'post' => $post,
            'more' => collect(),
            'owner' => $owner,
            'pets' => $pets,
            'signed' => $signed,
            'available' => $available,
            'ticket' => $mine->pluck('ticket_code')->filter()->first(),
            'state' => $post->signupState(),
            'slotsLeft' => $slotsLeft,
            'limit' => $limit,
            'pickMax' => $slotsLeft === null ? $room : min($room, $slotsLeft),
            'canCancel' => ! $post->isCancelled() && $post->starts_at->isFuture(),
        ]);
    }

    /**
     * Live events with a complete schedule, matching the search. "Upcoming" = not ended yet (one that has started but not
     * ended is still listed there, as Closed), soonest first. "Past" = ended: the end time passed, or staff marked it
     * complete early. Past events are only loaded when asked for.
     *
     * @return array{0: Collection, 1: Collection} [upcoming, past]
     */
    private function events(string $q, bool $withPast): array
    {
        $base = fn (): Builder => Post::live()
            ->events()
            ->search($q)
            ->whereNotNull('event_date')
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->withCount(['registrations as active_count' => fn (Builder $r) => $r->where('status', EventRegistration::REGISTERED)]);

        $today = today()->toDateString();

        $upcoming = $base()
            ->where('event_date', '>=', $today)
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->get()
            ->reject(fn (Post $e) => $e->hasEnded())
            ->values();

        $past = collect();

        if ($withPast) {
            $past = $base()
                ->where('event_date', '<=', $today)
                ->orderByDesc('event_date')
                ->orderByDesc('start_time')
                ->limit(30)
                ->get()
                ->filter(fn (Post $e) => $e->hasEnded())
                ->take(12)
                ->values();
        }

        return [$upcoming, $past];
    }

    private function limit(): int
    {
        return max(1, (int) config('events.max_pets_per_owner', 3));
    }
}
