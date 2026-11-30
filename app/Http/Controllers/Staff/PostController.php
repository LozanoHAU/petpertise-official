<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\EventRegistration;
use App\Models\Post;
use App\Support\EventNotifier;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Staff > Advisories & Events. One page for both kinds of post (advisory | community event).
 *
 * Events: whenever this controller changes an event's status, schedule or capacity, or removes a sign-up, it first
 * locks the event row (SELECT ... FOR UPDATE) as the FIRST query of a transaction. Owner sign-ups
 * (EventController) lock the same row, so a sign-up and a staff change to the same event never run at the same time.
 */
class PostController extends Controller implements HasMiddleware
{
    private const PER_PAGE = 6;

    /** Sign-up list rows per page. */
    private const SIGNUPS_PER_PAGE = 10;

    private const MAX_BLOCKS = 30;

    private const MAX_TEXT = 5000;

    /** Images are only ever stored here, so a path coming back from the browser can be checked against this. */
    private const IMAGE_PATH = '#^post-images/[A-Za-z0-9._-]+$#';

    /** Only the veterinarian may open any of these pages. The assistant role gets a 403. */
    public static function middleware(): array
    {
        return [
            function (Request $request, Closure $next) {
                abort_unless(Post::canManage($request->user('staff')), 403, 'Only the veterinarian can manage advisories and events.');

                return $next($request);
            },
        ];
    }

    /**
     * The one Advisories & Events page. ?view=list (default) | builder | preview, and:
     *   list:    ?q= &type=Advisory|Community Event &status=Draft|Live|Archived &date=7|30|year &page=
     *   builder: (nothing) -> a new advisory;  ?new=event -> a new event;  ?post=ID -> edit that post
     *   preview: ?post=ID -> the saved post as a reader sees it (events also show the sign-up list)
     */
    public function index(Request $request): View|RedirectResponse
    {
        $view = match ($request->query('view')) {
            'builder' => 'builder',
            'preview' => 'preview',
            default => 'list',
        };
        $postId = ctype_digit((string) $request->query('post')) ? (int) $request->query('post') : null;
        $post = $postId ? Post::with('staff')->find($postId) : null;

        if ($postId && ! $post) {
            return redirect()->route('staff.posts')->with('warning', 'That post no longer exists.');
        }

        if ($view === 'preview' && ! $post) {
            $view = 'list';
        }

        $type = $post?->type ?? ($request->query('new') === 'event' ? Post::TYPE_EVENT : Post::TYPE_ADVISORY);

        $builderBlocks = [];
        if ($view === 'builder') {
            // After a failed save, show what was typed; otherwise the saved blocks.
            $old = $request->old('blocks');
            $builderBlocks = $this->withUrls($this->normalize(is_string($old) ? $old : ($post?->content ?? [])));
        }

        // Sign-up list: counts for the builder and preview, and a searchable page of 10 for the preview.
        $find = trim((string) $request->query('find'));
        $signups = null;
        $signupStats = ['pets' => 0, 'owners' => 0];
        if ($post && $post->isEvent() && in_array($view, ['preview', 'builder'], true)) {
            $signupStats = $this->signupStats($post);

            if ($view === 'preview') {
                $signups = $this->signupList($post, $find);
            }
        }

        return view('staff.posts', [
            'view' => $view,
            'post' => $post,
            'type' => $type,
            'signups' => $signups,
            'signupStats' => $signupStats,
            'find' => $find,
            'posts' => $view === 'list' ? $this->listing($request) : null,
            'stats' => $view === 'list' ? $this->stats() : null,
            'builderBlocks' => $builderBlocks,
            'q' => trim((string) $request->query('q')),
            'typeFilter' => in_array($request->query('type'), Post::TYPES, true) ? (string) $request->query('type') : '',
            'statusFilter' => in_array($request->query('status'), Post::STATUSES, true) ? (string) $request->query('status') : '',
            'dateFilter' => in_array($request->query('date'), ['7', '30', 'year'], true) ? (string) $request->query('date') : '',
        ]);
    }

    /** Save a new post as a draft, or publish it straight away. */
    public function store(Request $request): RedirectResponse
    {
        [$data, $blocks, $event] = $this->validated($request, null);

        $live = $data['intent'] === 'publish';

        $post = Post::create([
            'staff_id' => auth('staff')->id(),
            'title' => $data['title'],
            'type' => $data['type'],
            'status' => $live ? 'Live' : 'Draft',
            'content' => $blocks,
            'body_text' => $this->bodyText($blocks),
            'date_posted' => today(),
            'published_at' => $live ? now() : null,
        ] + $event);

        if ($live) {
            return $this->toList()->with('status', '"' . $post->title . '" is now live.');
        }

        return $this->toBuilder($post)->with('status', 'Draft saved.');
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        [$data, $blocks, $event] = $this->validated($request, $post);

        $before = $post->imagePaths();
        $wasLive = false;
        $blocked = null;
        $scheduleChange = null;

        DB::transaction(function () use ($data, $blocks, $event, $post, &$wasLive, &$blocked, &$scheduleChange) {
            $locked = $this->lock($post);

            $wasLive = $locked->status === 'Live';
            $status = match ($data['intent']) {
                'publish' => 'Live',
                'draft' => 'Draft',
                default => $locked->status, // "Save changes" keeps the status
            };

            $attributes = [
                'title' => $data['title'],
                'status' => $status,
                'content' => $blocks,
                'body_text' => $this->bodyText($blocks),
            ];

            if ($locked->isEvent()) {
                $active = $locked->activeCount();

                // Capacity can never be set below the pets already signed up.
                if ($event['capacity'] !== null && $event['capacity'] < $active) {
                    throw ValidationException::withMessages([
                        'capacity' => ["The capacity cannot be lower than the {$active} " . Str::plural('pet', $active) . ' already signed up.'],
                    ])->errorBag('post');
                }

                if ($wasLive && $status !== 'Live' && ($reason = $this->cancelFirstReason($locked))) {
                    $blocked = $reason;

                    return;
                }

                $old = $this->scheduleOfPost($locked);
                $attributes += $event;

                // Moving a completed event to a new date or time reopens it (otherwise the old "complete" mark would stick).
                $timeKeys = array_flip(['event_date', 'start_time', 'end_time']);

                if ($locked->completed_at !== null
                    && array_intersect_key($old, $timeKeys) !== array_intersect_key($this->scheduleOf($event), $timeKeys)) {
                    $attributes['completed_at'] = null;
                }

                // Owners who are signed up must hear about a new date, time or place.
                if ($wasLive && $status === 'Live' && ! $locked->isCancelled() && $active > 0 && $old !== $this->scheduleOf($event)) {
                    $scheduleChange = $old;
                }
            }

            // The first time it goes live, the posting date becomes that day.
            if ($status === 'Live' && ! $locked->published_at) {
                $attributes['published_at'] = now();
                $attributes['date_posted'] = today();
            }

            $locked->update($attributes);
        });

        if ($blocked) {
            return $this->toBuilder($post)->with('warning', $blocked);
        }

        $post->refresh();

        // Images that were taken out of the post are deleted from disk.
        $this->deleteImages(array_diff($before, Post::imagesIn($blocks)));

        if ($scheduleChange !== null) {
            $registrations = $post->registrations()->active()->with('pet.owner')->get();
            EventNotifier::changed($post, $scheduleChange, $registrations);
        }

        $notified = $scheduleChange !== null ? ' The owners who are signed up were emailed and texted.' : '';

        if ($data['intent'] === 'publish') {
            return $this->toList()->with('status', '"' . $post->title . '" is now live.');
        }

        if ($data['intent'] === 'draft' && $wasLive) {
            return $this->toList()->with('status', '"' . $post->title . '" was moved back to draft.');
        }

        return $this->toBuilder($post)->with('status', ($data['intent'] === 'draft' ? 'Draft saved.' : 'Changes saved.') . $notified);
    }

    /** Publish, move back to draft, archive or restore, from the list. */
    public function updateStatus(Request $request, Post $post): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(Post::STATUSES)]]);

        if ($data['status'] === 'Live') {
            $reason = $this->incomplete($post->content ?? [])
                ?? ($post->isEvent() ? ($this->eventProblems($this->scheduleOfPost($post), ! $post->isCancelled())[0] ?? null) : null);

            if ($reason) {
                return $this->backToList()->with('warning', '"' . $post->title . '" cannot go live yet. ' . $reason . ' Open it with Edit to finish it.');
            }
        }

        $blocked = null;

        DB::transaction(function () use ($post, $data, &$blocked) {
            $locked = $this->lock($post);

            if ($locked->status === 'Live' && $data['status'] !== 'Live' && ($reason = $this->cancelFirstReason($locked))) {
                $blocked = $reason;

                return;
            }

            $attributes = ['status' => $data['status']];

            if ($data['status'] === 'Live' && ! $locked->published_at) {
                $attributes['published_at'] = now();
                $attributes['date_posted'] = today();
            }

            $locked->update($attributes);
        });

        if ($blocked) {
            return $this->backToList()->with('warning', $blocked);
        }

        $message = match ($data['status']) {
            'Live' => '"' . $post->title . '" is now live.',
            'Draft' => '"' . $post->title . '" was moved back to draft.',
            default => '"' . $post->title . '" was archived. It is no longer shown to owners.',
        };

        return $this->backToList()->with('status', $message);
    }

    public function destroy(Post $post): RedirectResponse
    {
        if ($post->status === 'Live') {
            return $this->backToList()->with('warning', 'Archive a live post before deleting it.');
        }

        $title = $post->title;
        $images = $post->imagePaths();
        $blocked = null;

        DB::transaction(function () use ($post, &$blocked) {
            $locked = $this->lock($post);

            if ($reason = $this->cancelFirstReason($locked)) {
                $blocked = $reason;

                return;
            }

            $locked->delete(); // sign-ups are deleted with it (cascade)
        });

        if ($blocked) {
            return $this->backToList()->with('warning', $blocked);
        }

        $this->deleteImages($images);

        return $this->backToList()->with('status', '"' . $title . '" was deleted.');
    }

    /**
     * Cancel an event: it stays visible with a Cancelled label, sign-ups close, and everyone signed up is emailed and texted.
     * The sign-ups themselves are kept, so the list still shows who was signed up.
     */
    public function cancelEvent(Post $post): RedirectResponse
    {
        abort_unless($post->isEvent(), 404);

        $warning = null;

        DB::transaction(function () use ($post, &$warning) {
            $locked = $this->lock($post);

            if ($locked->status !== 'Live') {
                $warning = 'Only a live event can be cancelled.';
            } elseif ($locked->isCancelled()) {
                $warning = 'This event is already cancelled.';
            } elseif (! $locked->ends_at || $locked->hasEnded()) {
                $warning = 'This event has already ended, so there is nothing to cancel.';
            } else {
                $locked->update(['cancelled_at' => now()]);
            }
        });

        if ($warning) {
            return $this->toPreview($post)->with('warning', $warning);
        }

        $post->refresh();
        $registrations = $post->registrations()->active()->with('pet.owner')->get();
        EventNotifier::cancelled($post, $registrations);

        $owners = $registrations->pluck('pet.owner_id')->unique()->count();

        return $this->toPreview($post)->with('status', $owners > 0
            ? "\"{$post->title}\" was cancelled. {$owners} " . Str::plural('owner', $owners) . ' emailed and texted.'
            : "\"{$post->title}\" was cancelled. Nobody was signed up.");
    }

    /**
     * Mark an event as complete before its scheduled end (it finished early). Only a live, started, not-yet-ended,
     * not-cancelled event can be completed. Sign-ups are kept as they are and nobody is notified.
     * An event that simply reaches its end time needs no action: Post::hasEnded() sees it by itself.
     */
    public function completeEvent(Post $post): RedirectResponse
    {
        abort_unless($post->isEvent(), 404);

        $warning = null;

        DB::transaction(function () use ($post, &$warning) {
            $locked = $this->lock($post);

            if ($locked->status !== 'Live') {
                $warning = 'Only a live event can be marked complete.';
            } elseif ($locked->isCancelled()) {
                $warning = 'This event was cancelled, so it cannot be marked complete.';
            } elseif (! $locked->starts_at || ! $locked->ends_at) {
                $warning = 'This event has no date and time yet.';
            } elseif ($locked->hasEnded()) {
                $warning = 'This event is already complete.';
            } elseif ($locked->starts_at->isFuture()) {
                $warning = 'This event has not started yet. If it is not going ahead, cancel it instead.';
            } else {
                $locked->update(['completed_at' => now()]);
            }
        });

        if ($warning) {
            return $this->toPreview($post)->with('warning', $warning);
        }

        return $this->toPreview($post)->with('status', '"' . $post->title . '" was marked complete. It now shows as Completed to owners.');
    }

    /** Remove one pet's sign-up and notify its owner. The place is freed. */
    public function removeSignup(Post $post, EventRegistration $registration): RedirectResponse
    {
        abort_unless($post->isEvent() && (int) $registration->post_id === (int) $post->post_id, 404);

        $removed = null;

        DB::transaction(function () use ($post, $registration, &$removed) {
            $this->lock($post);

            $row = EventRegistration::whereKey($registration->getKey())->lockForUpdate()->first();

            if ($row && $row->status === EventRegistration::REGISTERED) {
                $row->update(['status' => EventRegistration::CANCELLED, 'cancelled_at' => now()]);
                $removed = $row;
            }
        });

        if (! $removed) {
            return $this->toPreview($post)->with('warning', 'That sign-up was already removed.');
        }

        $removed->load('pet.owner');
        EventNotifier::removed($post, $removed);

        return $this->toPreview($post)->with('status', $removed->pet->pet_name . ' was removed from the event. The owner was emailed and texted.');
    }

    /** The builder uploads a picture as soon as it is chosen; only the saved path travels with the form. */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'image.required' => 'Choose a photo to upload.',
            'image.uploaded' => 'The photo could not be uploaded. Try a smaller file.',
            'image.image' => 'Use a JPG, PNG or WebP image.',
            'image.mimes' => 'Use a JPG, PNG or WebP image.',
            'image.max' => 'The photo must be 2 MB or smaller.',
        ]);

        $path = $request->file('image')->store('post-images', 'public');

        return response()->json(['path' => $path, 'url' => Post::imageUrl($path)]);
    }

    // ------------------------------------------------------------------

    /** Re-read the post with a row lock. Must be the first query inside the transaction. */
    private function lock(Post $post): Post
    {
        return Post::whereKey($post->getKey())->lockForUpdate()->firstOrFail();
    }

    /** Why an upcoming event with sign-ups cannot be archived, deleted or moved to draft yet, or null when it can. */
    private function cancelFirstReason(Post $post): ?string
    {
        if (! $post->needsCancelFirst()) {
            return null;
        }

        $n = $post->activeCount();

        return '"' . $post->title . '" is upcoming and has ' . $n . ' ' . Str::plural('pet', $n)
            . ' signed up. Cancel the event first (the owners are notified), then try again.';
    }

    /**
     * Validate the title, the blocks and (for events) the event details. A draft may be unfinished; anything that ends up
     * (or stays) live must have at least one block, no empty sections and, for an event, a complete schedule.
     *
     * @return array{0: array, 1: array, 2: array}  [validated fields, cleaned blocks, event columns (empty for an advisory)]
     */
    private function validated(Request $request, ?Post $post): array
    {
        $type = $post?->type ?? ($request->input('type') === Post::TYPE_EVENT ? Post::TYPE_EVENT : Post::TYPE_ADVISORY);
        $isEvent = $type === Post::TYPE_EVENT;
        $noun = $isEvent ? 'event' : 'advisory';

        $rules = [
            'title' => ['required', 'string', 'max:100'],
            'blocks' => ['nullable', 'string'],
            'intent' => ['required', Rule::in(['draft', 'publish', 'save'])],
        ];

        if ($isEvent) {
            $rules += [
                'event_date' => ['nullable', 'date_format:Y-m-d'],
                'start_time' => ['nullable', 'date_format:H:i'],
                'end_time' => ['nullable', 'date_format:H:i'],
                'location' => ['nullable', 'string', 'max:150'],
                'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            ];
        }

        $data = $request->validateWithBag('post', $rules, [
            'title.required' => "Enter a title for the {$noun}.",
            'title.max' => 'The title can be at most 100 characters.',
            'event_date.date_format' => 'Pick a valid date for the event.',
            'start_time.date_format' => 'Pick a valid start time.',
            'end_time.date_format' => 'Pick a valid end time.',
            'location.max' => 'The location can be at most 150 characters.',
            'capacity.integer' => 'The capacity must be a whole number, or blank for no limit.',
            'capacity.min' => 'The capacity must be at least 1, or blank for no limit.',
            'capacity.max' => 'The capacity can be at most 1000 pets.',
        ]);

        $data['type'] = $type;

        $raw = json_decode($data['blocks'] ?? '[]', true);

        if (! is_array($raw)) {
            $this->fail('The page content could not be read. Reload the page and try again.');
        }

        if (count($raw) > self::MAX_BLOCKS) {
            $this->fail('A post can have at most ' . self::MAX_BLOCKS . ' blocks.');
        }

        $blocks = $this->normalize($raw);

        foreach (Post::imagesIn($blocks) as $path) {
            if (! Storage::disk('public')->exists($path)) {
                $this->fail('One of the pictures is missing. Upload it again.');
            }
        }

        $mustBeComplete = $data['intent'] === 'publish' || ($data['intent'] === 'save' && $post?->status === 'Live');

        if ($mustBeComplete && ($reason = $this->incomplete($blocks))) {
            $this->fail($reason);
        }

        $event = [];

        if ($isEvent) {
            $event = [
                'event_date' => ($data['event_date'] ?? null) ?: null,
                'start_time' => ($data['start_time'] ?? null) ?: null,
                'end_time' => ($data['end_time'] ?? null) ?: null,
                'location' => ($location = trim((string) ($data['location'] ?? ''))) !== '' ? $location : null,
                'capacity' => isset($data['capacity']) && $data['capacity'] !== '' ? (int) $data['capacity'] : null,
            ];

            // A start in the future is needed to publish, and again when a live event moves to a new date or start time.
            $moved = $post && ($event['event_date'] !== $post->event_date?->format('Y-m-d')
                || $event['start_time'] !== ($post->start_time ? substr((string) $post->start_time, 0, 5) : null));

            $needFuture = ! ($post?->isCancelled())
                && ($data['intent'] === 'publish' || ($data['intent'] === 'save' && $post?->status === 'Live' && $moved));

            $problems = $mustBeComplete
                ? $this->eventProblems($event, $needFuture)
                : $this->orderProblems($event);

            if ($problems) {
                throw ValidationException::withMessages(['event' => $problems])->errorBag('post');
            }
        }

        return [$data, $blocks, $event];
    }

    /** What is wrong with an event's schedule for publishing. Empty when it is fine. */
    private function eventProblems(array $e, bool $needFuture): array
    {
        $missing = [];

        foreach (['event_date' => 'a date', 'start_time' => 'a start time', 'end_time' => 'an end time', 'location' => 'a location'] as $key => $what) {
            if (empty($e[$key])) {
                $missing[] = "Add {$what} for the event.";
            }
        }

        if ($missing) {
            return $missing;
        }

        $problems = $this->orderProblems($e);

        if ($needFuture && $this->moment($e['event_date'], $e['start_time'])->isPast()) {
            $problems[] = 'The start time must be in the future.';
        }

        return $problems;
    }

    /** The end must be after the start, whenever both are given. */
    private function orderProblems(array $e): array
    {
        if (! empty($e['event_date']) && ! empty($e['start_time']) && ! empty($e['end_time'])
            && $this->moment($e['event_date'], $e['end_time']) <= $this->moment($e['event_date'], $e['start_time'])) {
            return ['The end time must be after the start time.'];
        }

        return [];
    }

    private function moment(string $date, string $time): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $time, config('app.timezone'));
    }

    /** The schedule fields of a saved event, in the same shape as the validated form values. */
    private function scheduleOfPost(Post $post): array
    {
        return [
            'event_date' => $post->event_date?->format('Y-m-d'),
            'start_time' => $post->start_time ? substr((string) $post->start_time, 0, 5) : null,
            'end_time' => $post->end_time ? substr((string) $post->end_time, 0, 5) : null,
            'location' => $post->location,
        ];
    }

    /** Only the fields that decide whether owners must be told (date, times, location). */
    private function scheduleOf(array $event): array
    {
        return [
            'event_date' => $event['event_date'],
            'start_time' => $event['start_time'],
            'end_time' => $event['end_time'],
            'location' => $event['location'],
        ];
    }

    /** Why these blocks cannot be published, or null when they are fine. */
    private function incomplete(array $blocks): ?string
    {
        if ($blocks === []) {
            return 'Add at least one block.';
        }

        foreach ($blocks as $block) {
            foreach ($block['sections'] as $section) {
                $empty = $section['type'] === 'empty' || ($section['type'] === 'text' && $section['text'] === '');

                if ($empty) {
                    return 'Fill in or remove the empty sections.';
                }
            }
        }

        return null;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['blocks' => [$message]])->errorBag('post');
    }

    /** Make the blocks sent by the browser safe and well-formed. Anything unexpected becomes an empty section. */
    private function normalize(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        if (! is_array($raw)) {
            return [];
        }

        $blocks = [];

        foreach (array_slice(array_values($raw), 0, self::MAX_BLOCKS) as $block) {
            if (! is_array($block)) {
                continue;
            }

            $layout = (int) ($block['layout'] ?? 1);
            $layout = in_array($layout, [1, 2, 3], true) ? $layout : 1;
            $given = array_values(is_array($block['sections'] ?? null) ? $block['sections'] : []);

            $sections = [];
            for ($i = 0; $i < $layout; $i++) {
                $s = is_array($given[$i] ?? null) ? $given[$i] : [];
                $type = $s['type'] ?? 'empty';

                if ($type === 'text') {
                    $sections[] = ['type' => 'text', 'text' => mb_substr(trim((string) ($s['text'] ?? '')), 0, self::MAX_TEXT)];
                } elseif ($type === 'image' && is_string($s['path'] ?? null) && preg_match(self::IMAGE_PATH, $s['path'])) {
                    $sections[] = ['type' => 'image', 'path' => $s['path']];
                } else {
                    $sections[] = ['type' => 'empty'];
                }
            }

            $blocks[] = ['layout' => $layout, 'sections' => $sections];
        }

        return $blocks;
    }

    /** The builder needs a picture address next to each saved path. */
    private function withUrls(array $blocks): array
    {
        foreach ($blocks as &$block) {
            foreach ($block['sections'] as &$section) {
                if ($section['type'] === 'image') {
                    $section['url'] = Post::imageUrl($section['path']);
                }
            }
            unset($section);
        }
        unset($block);

        return $blocks;
    }

    private function bodyText(array $blocks): string
    {
        return collect($blocks)
            ->flatMap(fn ($block) => $block['sections'])
            ->where('type', 'text')
            ->pluck('text')
            ->filter()
            ->implode("\n\n");
    }

    private function deleteImages(array $paths): void
    {
        foreach ($paths as $path) {
            if (preg_match(self::IMAGE_PATH, $path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function toList(): RedirectResponse
    {
        return redirect()->route('staff.posts');
    }

    private function toBuilder(Post $post): RedirectResponse
    {
        return redirect()->route('staff.posts', ['view' => 'builder', 'post' => $post->post_id]);
    }

    private function toPreview(Post $post): RedirectResponse
    {
        return redirect()->route('staff.posts', ['view' => 'preview', 'post' => $post->post_id]);
    }

    /** Back to the list the staff member was looking at (same filters and page). */
    private function backToList(): RedirectResponse
    {
        $previous = url()->previous();

        if (str_starts_with($previous, route('staff.posts'))) {
            parse_str((string) parse_url($previous, PHP_URL_QUERY), $query);

            if (! isset($query['post']) && ($query['view'] ?? 'list') === 'list') {
                return redirect($previous);
            }
        }

        return $this->toList();
    }

    /** Active sign-ups of an event: pets and distinct owners (not affected by the search box). */
    private function signupStats(Post $post): array
    {
        $rows = $post->registrations()
            ->where('event_registrations.status', EventRegistration::REGISTERED)
            ->join('pets', 'pets.pet_id', '=', 'event_registrations.pet_id');

        return [
            'pets' => (clone $rows)->count(),
            'owners' => (clone $rows)->distinct()->count('pets.owner_id'),
        ];
    }

    /**
     * One page (10) of an event's active sign-ups, sorted by owner name. $find matches the owner name, contact number,
     * pet name, species and the event ID (dashes and capitals do not matter).
     */
    private function signupList(Post $post, string $find): LengthAwarePaginator
    {
        $query = $post->registrations()
            ->where('event_registrations.status', EventRegistration::REGISTERED)
            ->join('pets', 'pets.pet_id', '=', 'event_registrations.pet_id')
            ->join('pet_owners', 'pet_owners.owner_id', '=', 'pets.owner_id')
            ->select('event_registrations.*')
            ->with('pet.owner')
            ->when($find !== '', function (Builder $query) use ($find) {
                $like = '%' . addcslashes($find, '%_\\') . '%';
                $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $find));

                $query->where(function (Builder $w) use ($like, $code) {
                    $w->where('pet_owners.full_name', 'like', $like)
                        ->orWhere('pet_owners.contact_number', 'like', $like)
                        ->orWhere('pets.pet_name', 'like', $like)
                        ->orWhere('pets.species', 'like', $like);

                    if ($code !== '') {
                        $w->orWhereRaw("REPLACE(event_registrations.ticket_code, '-', '') LIKE ?", ['%' . $code . '%']);
                    }
                });
            })
            ->orderBy('pet_owners.full_name')
            ->orderBy('pets.owner_id')
            ->orderBy('event_registrations.registration_id');

        $page = (clone $query)->paginate(self::SIGNUPS_PER_PAGE)->withQueryString();

        // After removing the last sign-up on a page, fall back to the new last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::SIGNUPS_PER_PAGE, ['*'], 'page', $page->lastPage())->withQueryString();
        }

        return $page;
    }

    private function stats(): array
    {
        return [
            'live_advisories' => Post::advisories()->where('status', 'Live')->count(),
            'live_events' => Post::events()->where('status', 'Live')->count(),
            'drafts' => Post::where('status', 'Draft')->count(),
            'week' => Post::where('status', 'Live')->where('published_at', '>=', now()->startOfWeek())->count(),
        ];
    }

    /** Searchable, filterable list, newest first. */
    private function listing(Request $request): LengthAwarePaginator
    {
        $q = trim((string) $request->query('q'));
        $type = (string) $request->query('type');
        $status = (string) $request->query('status');
        $date = (string) $request->query('date');

        $query = Post::query()
            ->with('staff')
            ->withCount(['registrations as active_count' => fn (Builder $r) => $r->where('status', EventRegistration::REGISTERED)])
            ->when($q !== '', function (Builder $query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';

                $query->where(function (Builder $w) use ($q, $like) {
                    $w->where('title', 'like', $like)->orWhere('body_text', 'like', $like);

                    // "ADV-0012" / "EVT-0012" style IDs
                    if (preg_match('/^#?(?:adv|evt)-?(\d+)$/i', $q, $m)) {
                        $w->orWhere('post_id', (int) $m[1]);
                    }
                });
            })
            ->when(in_array($type, Post::TYPES, true), fn (Builder $query) => $query->where('type', $type))
            ->when(in_array($status, Post::STATUSES, true), fn (Builder $query) => $query->where('status', $status))
            ->when($date === '7', fn (Builder $query) => $query->where('date_posted', '>=', today()->subDays(7)))
            ->when($date === '30', fn (Builder $query) => $query->where('date_posted', '>=', today()->subDays(30)))
            ->when($date === 'year', fn (Builder $query) => $query->where('date_posted', '>=', today()->startOfYear()))
            ->orderByDesc('date_posted')
            ->orderByDesc('post_id');

        $page = (clone $query)->paginate(self::PER_PAGE)->withQueryString();

        // If the last item on a page was just deleted, fall back to the new last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, ['*'], 'page', $page->lastPage())->withQueryString();
        }

        return $page;
    }
}
