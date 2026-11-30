<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An advisory or a community event written by staff (`type`: "Advisory" | "Community Event").
 *
 * Community events also use event_date, start_time, end_time, location, capacity (in pets, NULL = unlimited)
 * cancelled_at and completed_at. Owners sign their pets up through event_registrations.
 *
 * An event finishes in one of three ways: staff CANCEL it (cancelled_at), staff mark it COMPLETE early (completed_at),
 * or its end time passes. The last one is never stored: hasEnded() works it out from the clock, so nothing has to run
 * in the background.
 *
 * `content` is a list of blocks. A block is a container with 1, 2 or 3 sections, and each
 * section holds either text or one image:
 *   [
 *     { "layout": 2, "sections": [ {"type":"text","text":"..."}, {"type":"image","path":"post-images/x.jpg"} ] },
 *     { "layout": 1, "sections": [ {"type":"empty"} ] }
 *   ]
 */
class Post extends Model
{
    public const STATUSES = ['Draft', 'Live', 'Archived'];

    public const TYPE_ADVISORY = 'Advisory';

    public const TYPE_EVENT = 'Community Event';

    public const TYPES = ['Advisory', 'Community Event'];

    protected $primaryKey = 'post_id';

    protected $fillable = [
        'staff_id', 'title', 'type', 'status', 'content', 'body_text', 'date_posted', 'published_at',
        'event_date', 'start_time', 'end_time', 'location', 'capacity', 'cancelled_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'date_posted' => 'date',
            'published_at' => 'datetime',
            'event_date' => 'date',
            'capacity' => 'integer',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id', 'staff_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class, 'post_id', 'post_id');
    }

    // ---------- Owner side: what the public may see ----------

    /** Only published posts are visible to owners and visitors. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', 'Live');
    }

    /** Disease advisories only. Events must never show up in Disease Updates or Latest Advisories. */
    public function scopeAdvisories(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_ADVISORY);
    }

    /** Community events only (they have their own pages under /events). */
    public function scopeEvents(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_EVENT);
    }

    /** Newest first. */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('date_posted')->orderByDesc('published_at')->orderByDesc('post_id');
    }

    /** Search the title and the text of the post. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        if ($term === '') {
            return $query;
        }

        $like = '%' . addcslashes($term, '\\%_') . '%';

        return $query->where(fn (Builder $w) => $w->where('title', 'like', $like)->orWhere('body_text', 'like', $like));
    }

    /** Address of the first picture in the post, used as the thumbnail. Null when there is none. */
    public function getThumbnailUrlAttribute(): ?string
    {
        $path = $this->imagePaths()[0] ?? null;

        return $path ? self::imageUrl($path) : null;
    }

    /** Only the veterinarian may publish and manage posts. The Veterinary Assistant role is blocked. */
    public static function canManage($staff): bool
    {
        return $staff !== null && strcasecmp(trim((string) $staff->role), 'Veterinarian') === 0;
    }

    /** Public address of an uploaded image (relative to the current host, like the pet photos). */
    public static function imageUrl(string $path): string
    {
        return asset('storage/' . $path);
    }

    /** Every image path used by a list of blocks. */
    public static function imagesIn(array $blocks): array
    {
        return collect($blocks)
            ->flatMap(fn ($block) => $block['sections'] ?? [])
            ->where('type', 'image')
            ->pluck('path')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function imagePaths(): array
    {
        return self::imagesIn($this->content ?? []);
    }

    // ---------- Community events ----------

    public function isEvent(): bool
    {
        return $this->type === self::TYPE_EVENT;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * True once the event is over: staff marked it complete early, OR the end time has passed.
     * The second case is computed from the clock every time, so an event completes by itself with no scheduled job.
     */
    public function hasEnded(): bool
    {
        if (! $this->isEvent()) {
            return false;
        }

        return $this->completed_at !== null || ($this->ends_at !== null && $this->ends_at->isPast());
    }

    /** An event that finished normally (by staff or by the clock). A cancelled event is Cancelled, never Completed. */
    public function isCompleted(): bool
    {
        return $this->isEvent() && ! $this->isCancelled() && $this->hasEnded();
    }

    /** Staff marked it complete before its scheduled end time. */
    public function completedEarly(): bool
    {
        return $this->completed_at !== null && $this->ends_at !== null && $this->completed_at->lt($this->ends_at);
    }

    /** Start of the event in the clinic timezone (app.timezone), or null while it is an unfinished draft. */
    public function getStartsAtAttribute(): ?Carbon
    {
        return $this->eventMoment($this->start_time);
    }

    public function getEndsAtAttribute(): ?Carbon
    {
        return $this->eventMoment($this->end_time);
    }

    private function eventMoment(mixed $time): ?Carbon
    {
        if (! $this->event_date || ! $time) {
            return null;
        }

        return Carbon::parse($this->event_date->format('Y-m-d') . ' ' . substr((string) $time, 0, 5), config('app.timezone'));
    }

    /**
     * Pets signed up right now. Uses the active_count column when the query loaded it with withCount();
     * otherwise asks the database.
     */
    public function activeCount(): int
    {
        if (array_key_exists('active_count', $this->attributes)) {
            return (int) $this->attributes['active_count'];
        }

        return $this->registrations()->where('status', EventRegistration::REGISTERED)->count();
    }

    /** Places left, or null when the capacity is unlimited. */
    public function slotsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->activeCount());
    }

    /** What owners see: Open | Full | Closed (started, still running) | Completed (over) | Cancelled. */
    public function signupState(): string
    {
        if ($this->isCancelled()) {
            return 'Cancelled';
        }

        if ($this->hasEnded()) {
            return 'Completed';
        }

        if (! $this->starts_at || ! $this->starts_at->isFuture()) {
            return 'Closed';
        }

        if ($this->capacity !== null && $this->activeCount() >= $this->capacity) {
            return 'Full';
        }

        return 'Open';
    }

    /** True for an upcoming event that still has active sign-ups. It must be cancelled before it can be archived, deleted or moved to draft. */
    public function needsCancelFirst(): bool
    {
        return $this->isEvent()
            && ! $this->isCancelled()
            && $this->starts_at?->isFuture()
            && $this->activeCount() > 0;
    }

    /** "Saturday, December 6, 2026" */
    public function getDateLabelAttribute(): string
    {
        return $this->event_date ? $this->event_date->format('l, F j, Y') : '';
    }

    /** "9:00 AM – 11:00 AM" */
    public function getTimeLabelAttribute(): string
    {
        if (! $this->starts_at || ! $this->ends_at) {
            return '';
        }

        return $this->starts_at->format('g:i A') . ' – ' . $this->ends_at->format('g:i A');
    }

    /** "ADV-0012" */
    public function getCodeAttribute(): string
    {
        return ($this->type === 'Community Event' ? 'EVT-' : 'ADV-') . str_pad((string) $this->post_id, 4, '0', STR_PAD_LEFT);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'Community Event' ? 'Community event' : 'Disease advisory';
    }

    /** Short preview for the list. */
    public function getExcerptAttribute(): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', (string) $this->body_text));

        if ($text !== '') {
            return Str::limit($text, 110);
        }

        return empty($this->content) ? 'No content yet.' : 'Images only.';
    }
}
