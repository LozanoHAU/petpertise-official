{{-- One event row for the Posts page (/posts). Needs: $event (Post, loaded with active_count), $past (bool). --}}
@php
    $state = $event->signupState();
    $left = $event->slotsLeft();
    $pill = match ($state) {
        'Open' => 'border-green-600 bg-green-50 text-green-800',
        'Full' => 'border-yellow-500 bg-yellow-50 text-yellow-800',
        'Cancelled' => 'border-red-600 bg-red-50 text-red-800',
        default => 'border-slate-400 bg-slate-100 text-slate-600',
    };
@endphp

<a href="{{ route('posts.show', $event) }}"
   @class(['flex flex-wrap items-center gap-5 border border-slate-300 bg-white p-5 transition-colors hover:border-slate-900', 'opacity-80' => $past])>
    <div class="w-16 shrink-0 border border-slate-300 text-center">
        <div class="bg-slate-900 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">{{ $event->event_date->format('M') }}</div>
        <div class="py-1 text-2xl font-extrabold">{{ $event->event_date->format('j') }}</div>
    </div>

    <div class="min-w-0 flex-1">
        <p class="text-lg font-bold">{{ $event->title }}</p>
        <p class="mt-1 text-sm text-slate-500">{{ $event->date_label }} &middot; {{ $event->time_label }}</p>
        <p class="text-sm text-slate-500">{{ $event->location }}</p>
    </div>

    <div class="text-right">
        <span class="inline-block whitespace-nowrap border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $pill }}">{{ $state }}</span>
        @unless ($past || in_array($state, ['Cancelled', 'Completed'], true))
            <p class="mt-2 text-xs text-slate-500">{{ $left === null ? 'Unlimited places' : $left . ' ' . \Illuminate\Support\Str::plural('place', $left) . ' left' }}</p>
        @endunless
    </div>
</a>
