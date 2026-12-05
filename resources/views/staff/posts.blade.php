@php
    $inputClass = 'mt-1.5 w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand disabled:bg-brand-light/70 disabled:text-slate-400';
    $filterBase = 'rounded-md border border-slate-300 bg-white py-3 text-sm placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500';
    $icon = 'size-5 fill-none stroke-current stroke-[1.75]';
    $btnDark = 'rounded-md bg-brand px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark';
    $btnLine = 'rounded-md border border-brand px-6 py-3.5 text-xs font-bold uppercase tracking-wider hover:bg-brand-light/40';
    $iconBtn = 'inline-flex size-9 items-center justify-center rounded-md border border-slate-300 text-slate-700 hover:border-brand hover:text-brand';
    $path = parse_url(route('staff.posts'), PHP_URL_PATH);

    $badge = fn (string $s) => match ($s) {
        'Live' => 'bg-brand text-white',
        'Draft' => 'border border-dashed border-slate-400 bg-brand-light/70 text-slate-500',
        'Cancelled' => 'border border-red-300 bg-red-50 text-red-700',
        'Completed' => 'border border-green-300 bg-green-50 text-green-800',
        default => 'border border-slate-300 bg-white text-slate-500',
    };

    $icons = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'edit' => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4z"/><path d="m13.5 6.5 4 4"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'archive' => '<rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8M10 12h4"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
        'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
        'restore' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
    ];

    $errorList = function (string $bag) use ($errors) {
        if (! $errors->hasBag($bag)) {
            return '';
        }
        $items = collect($errors->getBag($bag)->all())->map(fn ($m) => '<li>' . e($m) . '</li>')->implode('');

        return new \Illuminate\Support\HtmlString('<ul class="mb-5 space-y-1 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">' . $items . '</ul>');
    };

    // After a failed save, show what was typed; otherwise show the saved / default value.
    $val = fn (string $bag, string $field, $default = '') => $errors->hasBag($bag) ? old($field, $default) : $default;

    // 1 2 3 ... style pager. $region is the id of the card to refresh when a page link is clicked.
    $pager = function ($p, string $region) {
        if (! $p->hasPages()) {
            return '';
        }

        $cur = $p->currentPage();
        $last = $p->lastPage();
        $pages = collect([1, $last])->merge(range(max(1, $cur - 1), min($last, $cur + 1)))->unique()->sort()->values();
        $base = 'inline-flex min-w-9 items-center justify-center rounded-md border px-3 py-2 text-xs font-bold';
        $link = fn ($url, $text) => '<a data-region="' . $region . '" href="' . e($url) . '" class="' . $base . ' border-slate-300 hover:border-brand">' . $text . '</a>';

        $html = $p->onFirstPage()
            ? '<span class="' . $base . ' cursor-not-allowed border-slate-200 text-slate-300">Previous</span>'
            : $link($p->previousPageUrl(), 'Previous');

        $before = 0;
        foreach ($pages as $n) {
            if ($n - $before > 1) {
                $html .= '<span class="px-1 text-slate-400">…</span>';
            }
            $html .= $n === $cur
                ? '<span aria-current="page" class="' . $base . ' border-brand bg-brand text-white">' . $n . '</span>'
                : $link($p->url($n), $n);
            $before = $n;
        }

        $html .= $p->hasMorePages()
            ? $link($p->nextPageUrl(), 'Next')
            : '<span class="' . $base . ' cursor-not-allowed border-slate-200 text-slate-300">Next</span>';

        return new \Illuminate\Support\HtmlString('<nav class="flex flex-wrap items-center gap-2" aria-label="Pages">' . $html . '</nav>');
    };

    $dateOptions = ['' => 'Any date', '7' => 'Last 7 days', '30' => 'Last 30 days', 'year' => 'This year'];
    $filtered = $view === 'list' && ($q !== '' || $typeFilter !== '' || $statusFilter !== '' || $dateFilter !== '');
@endphp

<x-layouts.staff title="Advisories and Events">

    <section class="mx-auto max-w-6xl px-6 pb-12 pt-14">

        <div id="ps-flash">
            @if (session('status'))
                <div class="mb-6 border border-slate-300 bg-brand-light/40 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
            @endif
            @if (session('warning'))
                <div class="mb-6 border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ session('warning') }}</div>
            @endif
        </div>

        {{-- Everything below is replaced in place when you switch between the list, the builder and a preview. --}}
        <div id="ps-main" class="transition-opacity">

            @if ($view === 'list')
                {{-- ============ LIST ============ --}}
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                            <span class="inline-block size-2 border border-slate-500"></span>Public health communications
                        </p>
                        <h1 class="text-brand-dark mt-5 text-5xl font-extrabold tracking-tight">Advisories &amp; events</h1>
                        <p class="mt-2 max-w-xl text-slate-500">Write and publish disease advisories and community events for pet owners, and manage the ones already posted.</p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('staff.posts', ['view' => 'builder']) }}"
                            class="flex items-center gap-2 rounded-md bg-brand px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark">
                            <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['plus'] !!}</svg>
                            New advisory
                        </a>
                        <a href="{{ route('staff.posts', ['view' => 'builder', 'new' => 'event']) }}"
                            class="flex items-center gap-2 rounded-md border border-brand px-5 py-3.5 text-xs font-bold uppercase tracking-wider hover:bg-brand-light/40">
                            <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['plus'] !!}</svg>
                            New event
                        </a>
                    </div>
                </div>

                <div class="mt-10 grid divide-y divide-slate-200 border border-slate-200 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
                    <div class="p-6">
                        <p class="flex items-center gap-2 text-sm text-slate-500"><span class="inline-block size-3 bg-brand"></span>Live advisories</p>
                        <p class="mt-2 text-4xl font-extrabold">{{ $stats['live_advisories'] }}</p>
                    </div>
                    <div class="p-6">
                        <p class="flex items-center gap-2 text-sm text-slate-500"><span class="inline-block size-3 bg-brand"></span>Live events</p>
                        <p class="mt-2 text-4xl font-extrabold">{{ $stats['live_events'] }}</p>
                    </div>
                    <div class="p-6">
                        <p class="flex items-center gap-2 text-sm text-slate-500"><span class="inline-block size-3 border border-dashed border-slate-500 bg-brand-light/70"></span>Drafts</p>
                        <p class="mt-2 text-4xl font-extrabold">{{ $stats['drafts'] }}</p>
                    </div>
                    <div class="p-6">
                        <p class="text-sm text-slate-500">This week</p>
                        <p class="mt-3 text-sm font-semibold">
                            {{ $stats['week'] }} {{ \Illuminate\Support\Str::plural('post', $stats['week']) }} published · {{ $stats['drafts'] }} {{ \Illuminate\Support\Str::plural('draft', $stats['drafts']) }}
                        </p>
                    </div>
                </div>

                <div class="mt-12">
                    <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                        <span class="inline-block size-2 border border-slate-500"></span>Content management
                    </p>
                    <h2 class="text-brand-dark mt-4 text-3xl font-extrabold tracking-tight">All posts</h2>

                    <form id="ps-filters" method="GET" action="{{ route('staff.posts') }}" role="search" class="mt-6 grid gap-3 sm:grid-cols-[1fr_auto_auto_auto]">
                        <div class="relative">
                            <svg viewBox="0 0 24 24" class="{{ $icon }} pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true">{!! $icons['search'] !!}</svg>
                            <input type="search" name="q" value="{{ $q }}" autocomplete="off" aria-label="Search posts"
                                placeholder="Search title or text…" class="{{ $filterBase }} w-full pl-10 pr-3">
                        </div>
                        <select name="type" aria-label="Type" class="{{ $filterBase }} px-3 sm:w-44">
                            <option value="">All types</option>
                            @foreach ([\App\Models\Post::TYPE_ADVISORY => 'Advisories', \App\Models\Post::TYPE_EVENT => 'Community events'] as $v => $text)
                                <option value="{{ $v }}" @selected($typeFilter === $v)>{{ $text }}</option>
                            @endforeach
                        </select>
                        <select name="status" aria-label="Status" class="{{ $filterBase }} px-3 sm:w-44">
                            <option value="">All statuses</option>
                            @foreach (\App\Models\Post::STATUSES as $s)
                                <option value="{{ $s }}" @selected($statusFilter === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                        <select name="date" aria-label="Date posted" class="{{ $filterBase }} px-3 sm:w-44">
                            @foreach ($dateOptions as $v => $text)
                                <option value="{{ $v }}" @selected($dateFilter === (string) $v)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </form>

                    <div id="ps-results" class="mt-6 border border-slate-200 bg-white transition-opacity">
                        @if ($posts->isEmpty())
                            <div class="px-6 py-14 text-center">
                                <p class="font-bold">{{ $filtered ? 'No posts match your search' : 'No posts yet' }}</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $filtered ? 'Try different words or clear the filters.' : 'Use "New advisory" or "New event" to write the first one.' }}
                                </p>
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[52rem] text-left text-sm">
                                    <thead class="bg-brand-light/40 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <tr>
                                            <th class="px-5 py-4">Ref ID</th>
                                            <th class="px-3 py-4">Title &amp; preview</th>
                                            <th class="px-3 py-4">Type</th>
                                            <th class="px-3 py-4">Date posted</th>
                                            <th class="px-3 py-4">Status</th>
                                            <th class="px-5 py-4 text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 border-t border-slate-200">
                                        @foreach ($posts as $p)
                                            <tr class="align-top hover:bg-brand-light/40">
                                                <td class="whitespace-nowrap px-5 py-5 text-slate-500">#{{ $p->code }}</td>
                                                <td class="max-w-sm px-3 py-5">
                                                    <p class="font-semibold">{{ $p->title }}</p>
                                                    @if ($p->isEvent())
                                                        <p class="mt-1 text-xs font-semibold text-slate-700">
                                                            @if ($p->event_date && $p->start_time)
                                                                {{ $p->event_date->format('M j, Y') }} · {{ $p->time_label }}@if ($p->location) · {{ $p->location }}@endif
                                                            @else
                                                                Date and time not set yet
                                                            @endif
                                                        </p>
                                                        <p class="mt-0.5 text-xs text-slate-500">
                                                            @if ($p->active_count > 0)
                                                                <a href="{{ route('staff.posts', ['view' => 'preview', 'post' => $p->post_id]) }}#ps-signup-first" class="font-semibold text-slate-900 underline underline-offset-2 hover:text-slate-600" title="Open the sign-up list">{{ $p->active_count }} {{ \Illuminate\Support\Str::plural('pet', $p->active_count) }} signed up</a>{{ $p->capacity !== null ? ' of ' . $p->capacity : '' }}
                                                            @else
                                                                0 pets signed up{{ $p->capacity !== null ? ' of ' . $p->capacity : '' }}
                                                            @endif
                                                        </p>
                                                    @endif
                                                    <p class="mt-1 text-slate-500">{{ $p->excerpt }}</p>
                                                </td>
                                                <td class="px-3 py-5">
                                                    <span class="inline-block whitespace-nowrap rounded-md border border-brand px-2.5 py-1 text-xs font-semibold">{{ $p->type_label }}</span>
                                                </td>
                                                <td class="whitespace-nowrap px-3 py-5">{{ $p->date_posted->format('M j, Y') }}</td>
                                                <td class="px-3 py-5">
                                                    <span class="inline-block whitespace-nowrap rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge($p->status) }}">{{ $p->status }}</span>
                                                    @if ($p->isEvent() && $p->isCancelled())
                                                        <span class="mt-1 inline-block whitespace-nowrap rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge('Cancelled') }}">Cancelled</span>
                                                    @elseif ($p->status === 'Live' && $p->isCompleted())
                                                        <span class="mt-1 inline-block whitespace-nowrap rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge('Completed') }}">Completed</span>
                                                    @endif
                                                </td>
                                                <td class="px-5 py-4">
                                                    <div class="flex flex-wrap justify-end gap-2">
                                                        <a href="{{ route('staff.posts', ['view' => 'preview', 'post' => $p->post_id]) }}" class="{{ $iconBtn }}" title="{{ $p->isEvent() ? 'Preview and sign-ups' : 'Preview' }}" aria-label="Preview {{ $p->title }}">
                                                            <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['eye'] !!}</svg>
                                                        </a>
                                                        <a href="{{ route('staff.posts', ['view' => 'builder', 'post' => $p->post_id]) }}" class="{{ $iconBtn }}" title="Edit" aria-label="Edit {{ $p->title }}">
                                                            <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['edit'] !!}</svg>
                                                        </a>

                                                        @if ($p->status === 'Live')
                                                            <form method="POST" action="{{ route('staff.posts.status', $p) }}">
                                                                @csrf @method('PATCH')
                                                                <input type="hidden" name="status" value="Draft">
                                                                <button type="submit" class="{{ $iconBtn }}" title="Move to draft" aria-label="Move {{ $p->title }} to draft"
                                                                    data-confirm="Move &quot;{{ $p->title }}&quot; back to draft? Owners will stop seeing it.">
                                                                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['undo'] !!}</svg>
                                                                </button>
                                                            </form>
                                                            <form method="POST" action="{{ route('staff.posts.status', $p) }}">
                                                                @csrf @method('PATCH')
                                                                <input type="hidden" name="status" value="Archived">
                                                                <button type="submit" class="{{ $iconBtn }}" title="Archive" aria-label="Archive {{ $p->title }}"
                                                                    data-confirm="Archive &quot;{{ $p->title }}&quot;? Owners will stop seeing it.">
                                                                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['archive'] !!}</svg>
                                                                </button>
                                                            </form>
                                                        @else
                                                            <form method="POST" action="{{ route('staff.posts.status', $p) }}">
                                                                @csrf @method('PATCH')
                                                                <input type="hidden" name="status" value="Live">
                                                                <button type="submit" class="{{ $iconBtn }}" title="{{ $p->status === 'Draft' ? 'Publish' : 'Restore and publish' }}" aria-label="{{ $p->status === 'Draft' ? 'Publish' : 'Restore' }} {{ $p->title }}">
                                                                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons[$p->status === 'Draft' ? 'check' : 'restore'] !!}</svg>
                                                                </button>
                                                            </form>
                                                            <form method="POST" action="{{ route('staff.posts.destroy', $p) }}">
                                                                @csrf @method('DELETE')
                                                                <button type="submit" class="{{ $iconBtn }}" title="Delete" aria-label="Delete {{ $p->title }}"
                                                                    data-confirm="Delete &quot;{{ $p->title }}&quot;? This cannot be undone.">
                                                                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['trash'] !!}</svg>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if ($posts->hasPages())
                            <div class="border-t border-slate-200 bg-brand-light/40 px-5 py-4">
                                {{ $pager($posts, 'ps-results') }}
                            </div>
                        @endif
                    </div>
                </div>

            @elseif ($view === 'builder')
                {{-- ============ BUILDER ============ --}}
                @php
                    $isEdit = (bool) $post;
                    $status = $post?->status;
                    $isEvent = $type === \App\Models\Post::TYPE_EVENT;
                    $noun = $isEvent ? 'event' : 'advisory';
                @endphp

                <a href="{{ route('staff.posts') }}" class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-brand">
                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['chevron-left'] !!}</svg>Back to all posts
                </a>

                <p class="mt-5 flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                    <span class="inline-block size-2 border border-slate-500"></span>{{ $isEdit ? ($isEvent ? 'Event ' : 'Advisory ') . $post->code : 'New ' . $noun }}
                </p>
                <h1 class="text-brand-dark mt-3 text-4xl font-extrabold tracking-tight">{{ $isEdit ? 'Edit ' . $noun : 'Create ' . $noun }}</h1>
                <p class="mt-2 max-w-xl text-slate-500">Add blocks to build the page. Each block has one, two or three sections, and each section holds either text or one picture.</p>

                @if ($isEdit)
                    <p class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500">
                        <span class="inline-block whitespace-nowrap rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge($status) }}">{{ $status }}</span>
                        <span>Posted {{ $post->date_posted->format('M j, Y') }}@if ($post->staff) by {{ $post->staff->full_name }}@endif</span>
                    </p>
                @endif

                <form id="ps-form" method="POST" action="{{ $isEdit ? route('staff.posts.update', $post) : route('staff.posts.store') }}" class="mt-8">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <input type="hidden" name="type" value="{{ $type }}">

                    {{ $errorList('post') }}

                    <div class="border border-slate-200 p-6 sm:p-7">
                        <div class="flex items-end justify-between gap-4">
                            <label for="ps-title" class="{{ $labelClass }}">Title</label>
                            <span class="text-xs text-slate-400"><span id="ps-title-count">0</span>/100</span>
                        </div>
                        <input id="ps-title" type="text" name="title" value="{{ $val('post', 'title', $post?->title ?? '') }}" maxlength="100" autocomplete="off"
                            placeholder="{{ $isEvent ? 'e.g. Free rabies vaccination day' : 'e.g. Parvovirus cases rising in Barangay Dau' }}" class="{{ $inputClass }}">
                        <p class="mt-3 text-xs text-slate-500">{{ $isEvent ? 'Published as a community event.' : 'Published as a disease advisory.' }} The posting date and your name are added automatically.</p>
                    </div>

                    @if ($isEvent)
                        <div class="mt-6 border border-slate-200 p-6 sm:p-7">
                            <p class="{{ $labelClass }}">Event details</p>
                            <p class="mt-2 text-xs text-slate-500">
                                Date, start time, end time and location are required to publish. The start must be in the future and the end after the start.
                                Capacity counts pets; leave it blank for no limit.
                            </p>

                            @if ($isEdit && $signupStats['pets'] > 0)
                                <p class="mt-3 border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                                    <a href="{{ route('staff.posts', ['view' => 'preview', 'post' => $post->post_id]) }}#ps-signup-first" class="font-semibold underline underline-offset-2">{{ $signupStats['pets'] }} {{ \Illuminate\Support\Str::plural('pet', $signupStats['pets']) }} signed up</a>.
                                    If you change the date, time or location, those owners are emailed and texted.
                                </p>
                            @endif

                            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label for="ps-event-date" class="{{ $labelClass }}">Date</label>
                                    <input id="ps-event-date" type="date" name="event_date" value="{{ $val('post', 'event_date', $post?->event_date?->format('Y-m-d') ?? '') }}" class="{{ $inputClass }}">
                                </div>
                                <div>
                                    <label for="ps-start-time" class="{{ $labelClass }}">Start time</label>
                                    <input id="ps-start-time" type="time" name="start_time" value="{{ $val('post', 'start_time', $post?->start_time ? substr((string) $post->start_time, 0, 5) : '') }}" class="{{ $inputClass }}">
                                </div>
                                <div>
                                    <label for="ps-end-time" class="{{ $labelClass }}">End time</label>
                                    <input id="ps-end-time" type="time" name="end_time" value="{{ $val('post', 'end_time', $post?->end_time ? substr((string) $post->end_time, 0, 5) : '') }}" class="{{ $inputClass }}">
                                </div>
                            </div>

                            <div class="mt-4 grid gap-4 sm:grid-cols-[2fr_1fr]">
                                <div>
                                    <label for="ps-location" class="{{ $labelClass }}">Location</label>
                                    <input id="ps-location" type="text" name="location" maxlength="150" value="{{ $val('post', 'location', $post?->location ?? '') }}" placeholder="e.g. {{ config('clinic.city') }} City Plaza" class="{{ $inputClass }}">
                                </div>
                                <div>
                                    <label for="ps-capacity" class="{{ $labelClass }}">Capacity (pets)</label>
                                    <input id="ps-capacity" type="number" name="capacity" min="1" max="1000" value="{{ $val('post', 'capacity', $post?->capacity ?? '') }}" placeholder="No limit" class="{{ $inputClass }}">
                                </div>
                            </div>
                        </div>
                    @endif

                    <div id="ps-builder" class="mt-6" data-blocks="{{ json_encode($builderBlocks) }}" data-upload="{{ route('staff.posts.images') }}">
                        <input type="hidden" name="blocks" id="ps-blocks-field" value="[]">

                        <p id="ps-empty" class="hidden border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500">No blocks yet. Add a block below to start building the page.</p>

                        <div id="ps-blocks" class="space-y-4"></div>

                        <div class="mt-4 border border-dashed border-slate-300 p-5">
                            <p class="{{ $labelClass }}">Add a block</p>
                            <div class="mt-3 flex flex-wrap gap-3">
                                @foreach ([1 => 'One section', 2 => 'Two sections', 3 => 'Three sections'] as $n => $text)
                                    <button type="button" data-add="{{ $n }}"
                                        class="flex items-center gap-3 rounded-md border border-slate-300 bg-white px-4 py-3 text-sm font-semibold hover:border-brand">
                                        <span class="flex h-6 w-10 gap-0.5" aria-hidden="true">
                                            @for ($i = 0; $i < $n; $i++)
                                                <span class="flex-1 border border-slate-500 bg-brand-light/70"></span>
                                            @endfor
                                        </span>
                                        {{ $text }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex flex-wrap gap-3 border-t border-slate-200 pt-6">
                        @if (! $isEdit || $status === 'Draft')
                            <button type="submit" name="intent" value="draft" class="{{ $btnLine }}">Save draft</button>
                            <button type="submit" name="intent" value="publish" class="{{ $btnDark }}">Publish</button>
                        @elseif ($status === 'Live')
                            <button type="submit" name="intent" value="save" class="{{ $btnDark }}">Save changes</button>
                            <button type="submit" name="intent" value="draft" class="{{ $btnLine }}"
                                data-confirm="Move this {{ $noun }} back to draft? Owners will stop seeing it.">Move to draft</button>
                        @else
                            <button type="submit" name="intent" value="save" class="{{ $btnLine }}">Save changes</button>
                            <button type="submit" name="intent" value="publish" class="{{ $btnDark }}">Restore and publish</button>
                        @endif
                        <a href="{{ route('staff.posts') }}" class="{{ $btnLine }}">Cancel</a>
                    </div>
                </form>

            @else
                {{-- ============ PREVIEW ============ --}}
                <a href="{{ route('staff.posts') }}" class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-brand">
                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['chevron-left'] !!}</svg>Back to all posts
                </a>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border border-slate-300 bg-brand-light/40 px-5 py-4">
                    <p class="flex flex-wrap items-center gap-3 text-sm text-slate-600">
                        <span class="inline-block whitespace-nowrap rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge($post->status) }}">{{ $post->status }}</span>
                        @if ($post->isEvent() && $post->isCancelled())
                            <span class="inline-block whitespace-nowrap rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge('Cancelled') }}">Cancelled</span>
                        @elseif ($post->status === 'Live' && $post->isCompleted())
                            <span class="inline-block whitespace-nowrap rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge('Completed') }}">Completed</span>
                            @if ($post->completedEarly())
                                <span class="text-xs text-slate-500">Marked complete early on {{ $post->completed_at->format('M j, g:i A') }}.</span>
                            @endif
                        @endif
                        Preview of the saved version.
                    </p>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($post->isEvent() && $post->status === 'Live' && ! $post->isCancelled() && ! $post->hasEnded() && $post->starts_at && $post->starts_at->isPast())
                            <form method="POST" action="{{ route('staff.posts.complete', $post) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="rounded-md border border-green-700 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-green-800 hover:bg-green-50"
                                    data-confirm="Mark this event as complete? It ends now instead of at {{ $post->ends_at->format('g:i A') }}. Sign-ups stay on record and nobody is notified.">Mark complete</button>
                            </form>
                        @endif
                        @if ($post->isEvent() && $post->status === 'Live' && ! $post->isCancelled() && $post->ends_at && ! $post->hasEnded())
                            <form method="POST" action="{{ route('staff.posts.cancel', $post) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="rounded-md border border-red-700 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-red-700 hover:bg-red-50"
                                    data-confirm="Cancel this event? Sign-ups close, the event stays visible with a Cancelled label, and {{ $signupStats['pets'] }} signed-up {{ \Illuminate\Support\Str::plural('pet', $signupStats['pets']) }} will be emailed and texted to their owners.">Cancel event</button>
                            </form>
                        @endif
                        <a href="{{ route('staff.posts', ['view' => 'builder', 'post' => $post->post_id]) }}" class="{{ $btnLine }} py-2.5">Edit</a>
                    </div>
                </div>

                <article class="mx-auto mt-10 max-w-3xl">
                    <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                        <span class="inline-block size-2 border border-slate-500"></span>{{ $post->type_label }}
                    </p>
                    <h1 class="text-brand-dark mt-4 text-4xl font-extrabold tracking-tight">{{ $post->title }}</h1>
                    <p class="mt-3 text-sm text-slate-500">
                        {{ $post->date_posted->format('F j, Y') }}@if ($post->staff) · {{ $post->staff->full_name }}@endif
                    </p>

                    @if ($post->isEvent())
                        <dl class="mt-8 grid gap-px border border-slate-300 bg-slate-300 sm:grid-cols-2">
                            <div class="bg-white p-4">
                                <dt class="{{ $labelClass }}">Date and time</dt>
                                <dd class="mt-1.5 text-sm font-semibold">{{ $post->event_date ? $post->date_label . ', ' . $post->time_label : 'Not set yet' }}</dd>
                            </div>
                            <div class="bg-white p-4">
                                <dt class="{{ $labelClass }}">Location</dt>
                                <dd class="mt-1.5 text-sm font-semibold">{{ $post->location ?: 'Not set yet' }}</dd>
                            </div>
                            <div class="bg-white p-4">
                                <dt class="{{ $labelClass }}">Capacity</dt>
                                <dd class="mt-1.5 text-sm font-semibold">{{ $post->capacity === null ? 'No limit' : $post->capacity . ' ' . \Illuminate\Support\Str::plural('pet', $post->capacity) }}</dd>
                            </div>
                            <div class="bg-white p-4">
                                <dt class="{{ $labelClass }}">Owners see</dt>
                                <dd class="mt-1.5 text-sm font-semibold">{{ $post->status === 'Live' ? $post->signupState() : 'Nothing yet (not live)' }}</dd>
                            </div>
                        </dl>
                    @endif

                    {{-- Same component the owner page uses, so the preview matches what owners will see. --}}
                    <x-post-blocks :blocks="$post->content ?? []" class="mt-10 border-t border-slate-200 pt-10">
                        <p class="border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500">This {{ $post->isEvent() ? 'event' : 'advisory' }} has no content yet.</p>
                    </x-post-blocks>
                </article>

                @if ($post->isEvent())
                    {{-- Sign-up list: staff only. Owners and visitors never see who signed up. --}}
                    <section id="ps-signups" class="mx-auto mt-14 max-w-5xl scroll-mt-6">
                        <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                            <span class="inline-block size-2 border border-slate-500"></span>Sign-ups
                        </p>
                        <h2 class="text-brand-dark mt-3 text-2xl font-extrabold tracking-tight">Sign-up list</h2>

                        <div class="mt-5 border border-slate-200 bg-white">
                            @if ($signupStats['pets'] === 0)
                                <p id="ps-signup-first" class="px-6 py-10 text-center text-sm text-slate-500">Nobody is signed up yet.</p>
                            @else
                                {{-- Search: owner, contact number, pet, species or the event ID (dashes and capitals do not matter). Runs on the server, so it covers every page. --}}
                                <form id="ps-signup-filters" method="GET" action="{{ route('staff.posts') }}" role="search" class="border-b border-slate-200 p-4">
                                    <input type="hidden" name="view" value="preview">
                                    <input type="hidden" name="post" value="{{ $post->post_id }}">
                                    <label for="ps-signup-find" class="{{ $labelClass }}">Search sign-ups</label>
                                    <div class="mt-1.5 flex max-w-md gap-2">
                                        <input id="ps-signup-find" type="search" name="find" value="{{ $find }}" autocomplete="off" placeholder="Event ID, owner, contact number or pet" class="{{ $inputClass }} mt-0">
                                        <button type="submit" class="{{ $btnDark }} py-2.5">Search</button>
                                    </div>
                                </form>

                                <div id="ps-signup-results">
                                    @if ($signups->isEmpty())
                                        <p id="ps-signup-first" class="px-6 py-10 text-center text-sm text-slate-500">No sign-up matches &ldquo;{{ $find }}&rdquo;.</p>
                                    @else
                                        <div class="overflow-x-auto">
                                            <table class="w-full min-w-[52rem] text-left text-sm">
                                                <thead class="bg-brand-light/40 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                                    <tr>
                                                        <th class="px-5 py-3">Owner</th>
                                                        <th class="px-3 py-3">Event ID</th>
                                                        <th class="px-3 py-3">Contact number</th>
                                                        <th class="px-3 py-3">Pet</th>
                                                        <th class="px-3 py-3">Species</th>
                                                        <th class="px-3 py-3">Signed up</th>
                                                        <th class="px-5 py-3 text-right">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-200 border-t border-slate-200">
                                                    @foreach ($signups as $s)
                                                        <tr @if ($loop->first) id="ps-signup-first" @endif class="align-top">
                                                            <td class="px-5 py-3.5 font-semibold">{{ $s->pet->owner->full_name }}</td>
                                                            <td class="whitespace-nowrap px-3 py-3.5 font-mono text-xs font-bold tracking-wider">{{ $s->ticket_code ?? 'No ID' }}</td>
                                                            <td class="whitespace-nowrap px-3 py-3.5">{{ $s->pet->owner->contact_number }}</td>
                                                            <td class="px-3 py-3.5">{{ $s->pet->pet_name }}</td>
                                                            <td class="px-3 py-3.5">{{ $s->pet->species }}</td>
                                                            <td class="whitespace-nowrap px-3 py-3.5">{{ $s->registered_at->format('M j, Y g:i A') }}</td>
                                                            <td class="px-5 py-3 text-right">
                                                                <form method="POST" action="{{ route('staff.posts.signups.destroy', [$post, $s]) }}">
                                                                    @csrf @method('DELETE')
                                                                    <button type="submit" class="text-xs font-semibold text-red-700 underline underline-offset-4 hover:text-red-900"
                                                                        data-confirm="Remove {{ $s->pet->pet_name }} from this event? The owner will be emailed and texted.">Remove</button>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif

                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-brand-light/40 px-5 py-3">
                                        <p class="text-sm font-semibold">
                                            Total: {{ $signupStats['pets'] }} {{ \Illuminate\Support\Str::plural('pet', $signupStats['pets']) }}
                                            from {{ $signupStats['owners'] }} {{ \Illuminate\Support\Str::plural('owner', $signupStats['owners']) }}
                                            @if ($post->capacity !== null) · capacity {{ $post->capacity }}@else · no limit @endif
                                            @if ($find !== '' && ! $signups->isEmpty())
                                                <span class="font-normal text-slate-500">· {{ $signups->total() }} {{ $signups->total() === 1 ? 'match' : 'matches' }}</span>
                                            @endif
                                        </p>
                                        @if ($signups->hasPages())
                                            {{ $pager($signups, 'ps-signup-results') }}
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif
            @endif

        </div>
    </section>

    <div id="ps-toast" class="pointer-events-none fixed bottom-6 right-6 z-50 w-80 max-w-[calc(100vw-3rem)] space-y-2" aria-live="polite"></div>

    <script>
        (function () {
            var PATH = @json($path);
            var CLS = @json(['input' => $inputClass, 'label' => $labelClass]);
            var loads = {};
            var busy = false;
            var controller = null;
            var typingTimer = null;

            // ---------- Messages ----------
            function toast(text, kind) {
                var box = document.getElementById('ps-toast');
                var el = document.createElement('div');
                el.className = 'pointer-events-auto cursor-pointer border px-4 py-3 text-sm shadow-lg '
                    + (kind === 'alert' ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-slate-300 bg-white');
                el.setAttribute('role', kind === 'alert' ? 'alert' : 'status');
                el.textContent = text;
                el.addEventListener('click', function () { el.remove(); });
                box.appendChild(el);
                setTimeout(function () { el.remove(); }, 6000);
            }

            // ---------- Update the page in place ----------
            function setLoading(id, on) {
                loads[id] = (loads[id] || 0) + (on ? 1 : -1);
                var el = document.getElementById(id);
                if (!el) return;
                var active = loads[id] > 0;
                el.classList.toggle('opacity-60', active);
                el.classList.toggle('pointer-events-none', active);
                el.setAttribute('aria-busy', active ? 'true' : 'false');
            }

            function swap(doc, ids) {
                ids.forEach(function (id) {
                    var fresh = doc.getElementById(id);
                    var old = document.getElementById(id);
                    if (fresh && old) old.replaceWith(document.importNode(fresh, true));
                });
            }

            // mode: 'push' | 'replace' | false (what to do with the address bar)
            function go(url, options, ids, mode, after) {
                var isGet = !options;
                var target = ids[0];

                if (isGet) {
                    if (controller) controller.abort();
                    controller = new AbortController();
                } else {
                    if (busy) return;
                    busy = true;
                }

                var opts = Object.assign({ headers: { Accept: 'text/html' }, credentials: 'same-origin' }, options || {});
                if (isGet) opts.signal = controller.signal;

                setLoading(target, true);

                fetch(url, opts)
                    .then(function (res) {
                        // Sent somewhere else (for example the staff sign-in after the session expired): follow it normally.
                        if (res.redirected && new URL(res.url).pathname !== PATH) {
                            window.location.href = res.url;
                            return null;
                        }
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.text().then(function (html) { return { html: html, url: res.url }; });
                    })
                    .then(function (result) {
                        if (!result) return;

                        var doc = new DOMParser().parseFromString(result.html, 'text/html');
                        if (!doc.getElementById('ps-main')) throw new Error('Unexpected response');

                        // Flash messages become a toast, so they are seen wherever you are on the page.
                        document.getElementById('ps-flash').innerHTML = '';
                        doc.querySelectorAll('#ps-flash [role]').forEach(function (n) {
                            toast(n.textContent.trim(), n.getAttribute('role'));
                        });

                        swap(doc, ids);
                        initAll();

                        if (mode === 'push' && result.url !== window.location.href) history.pushState(null, '', result.url);
                        if (mode === 'replace' && result.url !== window.location.href) history.replaceState(null, '', result.url);

                        if (after) {
                            // A link with a #target (for example the sign-up list): scroll there once the new content is in place.
                            requestAnimationFrame(function () { requestAnimationFrame(after); });
                        } else if (mode && target === 'ps-main') {
                            var err = document.querySelector('#ps-main ul.border-red-200');
                            var main = document.getElementById('ps-main');
                            if (err) err.scrollIntoView({ block: 'center', behavior: 'smooth' });
                            else if (main && main.getBoundingClientRect().top < 0) main.scrollIntoView({ block: 'start', behavior: 'smooth' });
                        }
                    })
                    .catch(function (err) {
                        if (err.name === 'AbortError') return;
                        if (isGet) { window.location.href = url; return; } // fall back to a normal page load
                        toast('Something went wrong. Reload the page and try again.', 'alert');
                    })
                    .finally(function () {
                        setLoading(target, false);
                        if (!isGet) busy = false;
                    });
            }

            // Links: Create, Edit, Preview, Back, pagination
            document.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

                var link = e.target.closest('a[href]');
                if (!link || !link.closest('#ps-main')) return;
                if (link.target && link.target !== '_self') return;

                var target = new URL(link.href, window.location.href);
                if (target.origin !== window.location.origin || target.pathname !== PATH) return;

                e.preventDefault();
                // data-region = refresh just that card (the pager)
                var region = link.dataset.region ? [link.dataset.region] : ['ps-main'];
                var hash = target.hash;
                // A link like ...#ps-signups: once the page is swapped in, scroll to that spot (fetch drops the #part).
                var after = hash ? function () {
                    var el = document.getElementById(hash.slice(1));
                    if (el) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
                } : null;
                go(target.href, null, region, 'push', after);
            });

            // Search and filters: only the results table is replaced, so typing never loses focus
            function runFilters(mode) {
                var form = document.getElementById('ps-filters');
                if (!form) return;
                var params = new URLSearchParams();
                new FormData(form).forEach(function (v, k) {
                    v = String(v).trim();
                    if (v !== '') params.set(k, v);
                });
                var qs = params.toString();
                go(PATH + (qs ? '?' + qs : ''), null, ['ps-results'], mode);
            }

            // Sign-up list search: only the results (table, total, pager) are replaced
            function runSignupFilters(mode) {
                var form = document.getElementById('ps-signup-filters');
                if (!form) return;
                var params = new URLSearchParams();
                new FormData(form).forEach(function (v, k) {
                    v = String(v).trim();
                    if (v !== '') params.set(k, v);
                });
                go(PATH + '?' + params.toString(), null, ['ps-signup-results'], mode);
            }

            document.addEventListener('input', function (e) {
                if (e.target.matches('#ps-signup-filters input[name=find]')) {
                    clearTimeout(typingTimer);
                    typingTimer = setTimeout(function () { runSignupFilters('replace'); }, 300);
                    return;
                }
                if (!e.target.matches('#ps-filters input[name=q]')) return;
                clearTimeout(typingTimer);
                typingTimer = setTimeout(function () { runFilters('replace'); }, 300);
            });
            document.addEventListener('change', function (e) {
                if (e.target.matches('#ps-filters select')) runFilters('push');
            });

            // Forms: save / publish, and the list buttons (publish, archive, delete). They post to Laravel as usual.
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.closest('#ps-main')) return;

                // data-confirm questions are asked first by the site-wide dialog (resources/js/app.js)
                e.preventDefault();

                if (form.id === 'ps-filters') {
                    clearTimeout(typingTimer);
                    runFilters('push');
                    return;
                }

                if (form.id === 'ps-signup-filters') {
                    clearTimeout(typingTimer);
                    runSignupFilters('push');
                    return;
                }

                var builder = document.getElementById('ps-builder');
                if (builder && form.contains(builder) && Number(builder.dataset.uploading || 0) > 0) {
                    toast('Wait for the picture to finish uploading, then try again.', 'alert');
                    return;
                }

                var body = new FormData(form);
                if (e.submitter && e.submitter.name) body.set(e.submitter.name, e.submitter.value);

                go(form.action, { method: 'POST', body: body }, ['ps-main'], 'push');
            });

            // Browser back / forward
            window.addEventListener('popstate', function () {
                go(window.location.href, null, ['ps-main'], false);
            });

            // ---------- The block builder ----------
            var COLS = { 1: 'md:grid-cols-1', 2: 'md:grid-cols-2', 3: 'md:grid-cols-3' };
            var NAMES = { 1: 'One section', 2: 'Two sections', 3: 'Three sections' };
            var SMALL = 'text-xs font-semibold underline underline-offset-4 hover:text-slate-600 disabled:cursor-not-allowed disabled:text-slate-300 disabled:no-underline';
            var SMALL_DANGER = 'text-xs font-semibold text-red-700 underline underline-offset-4 hover:text-red-900';
            var TILE = 'rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold hover:border-brand';

            function h(tag, props, kids) {
                var el = document.createElement(tag);
                Object.keys(props || {}).forEach(function (k) {
                    var v = props[k];
                    if (v === false || v === null || v === undefined) return;
                    if (k === 'class') el.className = v;
                    else if (k === 'text') el.textContent = v;
                    else if (k.slice(0, 2) === 'on') el.addEventListener(k.slice(2), v);
                    else el.setAttribute(k, v === true ? '' : v);
                });
                (kids || []).forEach(function (c) { if (c) el.appendChild(c); });
                return el;
            }

            function initBuilder() {
                var root = document.getElementById('ps-builder');
                if (!root || root.dataset.bound) return;
                root.dataset.bound = '1';
                root.dataset.uploading = '0';

                var list = document.getElementById('ps-blocks');
                var field = document.getElementById('ps-blocks-field');
                var empty = document.getElementById('ps-empty');
                var uploadUrl = root.dataset.upload;

                var title = document.getElementById('ps-title');
                var count = document.getElementById('ps-title-count');
                if (title && count) {
                    var showCount = function () { count.textContent = String(title.value.length); };
                    title.addEventListener('input', showCount);
                    showCount();
                }

                var state = JSON.parse(root.dataset.blocks || '[]').map(function (b) {
                    return {
                        layout: b.layout,
                        sections: b.sections.map(function (s) {
                            return { type: s.type, text: s.text || '', path: s.path || '', url: s.url || '', busy: false };
                        })
                    };
                });

                // The hidden field always holds the current blocks, so submitting just sends it.
                function sync() {
                    field.value = JSON.stringify(state.map(function (b) {
                        return {
                            layout: b.layout,
                            sections: b.sections.map(function (s) {
                                if (s.type === 'text') return { type: 'text', text: s.text };
                                if (s.type === 'image' && s.path) return { type: 'image', path: s.path };
                                return { type: 'empty' };
                            })
                        };
                    }));
                }

                function hasContent(block) {
                    return block.sections.some(function (s) {
                        return (s.type === 'text' && s.text.trim() !== '') || (s.type === 'image' && s.path);
                    });
                }

                function token() {
                    var input = document.querySelector('#ps-form [name=_token]');
                    return input ? input.value : '';
                }

                function bump(n) {
                    root.dataset.uploading = String(Number(root.dataset.uploading || 0) + n);
                }

                function upload(sec, file) {
                    if (file.size > 2 * 1024 * 1024) {
                        toast('The picture must be 2 MB or smaller.', 'alert');
                        return;
                    }

                    var body = new FormData();
                    body.append('image', file);
                    sec.busy = true;
                    bump(1);
                    render();

                    fetch(uploadUrl, {
                        method: 'POST',
                        body: body,
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token() }
                    })
                        .then(function (res) {
                            return res.json().catch(function () { return {}; }).then(function (data) {
                                return { ok: res.ok, status: res.status, data: data };
                            });
                        })
                        .then(function (r) {
                            if (!r.ok) {
                                var msg = r.data && r.data.errors && r.data.errors.image
                                    ? r.data.errors.image[0]
                                    : (r.status === 419 ? 'Your session expired. Reload the page and try again.' : 'The picture could not be uploaded.');
                                toast(msg, 'alert');
                                return;
                            }
                            sec.type = 'image';
                            sec.path = r.data.path;
                            sec.url = r.data.url;
                        })
                        .catch(function () { toast('The picture could not be uploaded.', 'alert'); })
                        .finally(function () {
                            sec.busy = false;
                            bump(-1);
                            render();
                        });
                }

                function pickImage(sec) {
                    var input = document.createElement('input');
                    input.type = 'file';
                    input.accept = 'image/jpeg,image/png,image/webp';
                    input.addEventListener('change', function () {
                        if (input.files && input.files[0]) upload(sec, input.files[0]);
                    });
                    input.click();
                }

                function clearSection(sec) {
                    var filled = (sec.type === 'text' && sec.text.trim() !== '') || sec.type === 'image';
                    if (filled && !sec.confirmedClear) {
                        window.uiConfirm('Clear this section?', { ok: 'Clear' }).then(function (ok) { if (ok) { sec.confirmedClear = true; clearSection(sec); } });
                        return;
                    }
                    delete sec.confirmedClear;
                    sec.type = 'empty';
                    sec.text = '';
                    sec.path = '';
                    sec.url = '';
                    render();
                }

                function sectionEl(sec) {
                    var box = 'min-w-0 border border-slate-200 p-3';

                    if (sec.busy) {
                        return h('div', { class: box + ' flex min-h-40 items-center justify-center bg-brand-light/40 text-sm text-slate-500', text: 'Uploading…' });
                    }

                    if (sec.type === 'text') {
                        var area = h('textarea', {
                            rows: '7', maxlength: '5000', 'aria-label': 'Text', placeholder: 'Write your text here…', class: CLS.input + ' mt-0'
                        });
                        area.value = sec.text;
                        area.addEventListener('input', function () { sec.text = area.value; sync(); });
                        return h('div', { class: box }, [
                            area,
                            h('div', { class: 'mt-2 flex justify-end' }, [
                                h('button', { type: 'button', class: SMALL_DANGER, text: 'Clear section', onclick: function () { clearSection(sec); } })
                            ])
                        ]);
                    }

                    if (sec.type === 'image') {
                        return h('div', { class: box }, [
                            h('img', { src: sec.url, alt: '', class: 'max-h-72 w-full border border-slate-200 object-cover' }),
                            h('div', { class: 'mt-2 flex items-center justify-between gap-3' }, [
                                h('button', { type: 'button', class: SMALL, text: 'Replace picture', onclick: function () { pickImage(sec); } }),
                                h('button', { type: 'button', class: SMALL_DANGER, text: 'Clear section', onclick: function () { clearSection(sec); } })
                            ])
                        ]);
                    }

                    return h('div', { class: box + ' flex min-h-40 flex-col items-center justify-center gap-3 border-dashed bg-brand-light/40' }, [
                        h('p', { class: CLS.label, text: 'Empty section' }),
                        h('div', { class: 'flex flex-wrap justify-center gap-2' }, [
                            h('button', { type: 'button', class: TILE, text: 'Add text', onclick: function () { sec.type = 'text'; render(); } }),
                            h('button', { type: 'button', class: TILE, text: 'Add picture', onclick: function () { pickImage(sec); } })
                        ])
                    ]);
                }

                function move(index, by) {
                    var to = index + by;
                    if (to < 0 || to >= state.length) return;
                    state.splice(to, 0, state.splice(index, 1)[0]);
                    render();
                }

                function remove(index) {
                    if (hasContent(state[index]) && remove.confirmed !== index) {
                        window.uiConfirm('Remove this block and everything in it?', { ok: 'Remove' }).then(function (ok) { if (ok) { remove.confirmed = index; remove(index); } });
                        return;
                    }
                    remove.confirmed = null;
                    state.splice(index, 1);
                    render();
                }

                function blockEl(block, index) {
                    return h('div', { class: 'border border-slate-300 bg-white p-5' }, [
                        h('div', { class: 'flex flex-wrap items-center justify-between gap-3' }, [
                            h('p', { class: CLS.label, text: 'Block ' + (index + 1) + ' · ' + NAMES[block.layout] }),
                            h('div', { class: 'flex items-center gap-4' }, [
                                h('button', { type: 'button', class: SMALL, text: 'Move up', disabled: index === 0, onclick: function () { move(index, -1); } }),
                                h('button', { type: 'button', class: SMALL, text: 'Move down', disabled: index === state.length - 1, onclick: function () { move(index, 1); } }),
                                h('button', { type: 'button', class: SMALL_DANGER, text: 'Remove', onclick: function () { remove(index); } })
                            ])
                        ]),
                        h('div', { class: 'mt-4 grid gap-4 ' + COLS[block.layout] }, block.sections.map(sectionEl))
                    ]);
                }

                function render() {
                    list.innerHTML = '';
                    empty.classList.toggle('hidden', state.length > 0);
                    state.forEach(function (block, index) { list.appendChild(blockEl(block, index)); });
                    sync();
                }

                root.querySelectorAll('[data-add]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var n = Number(btn.dataset.add);
                        var sections = [];
                        for (var i = 0; i < n; i++) sections.push({ type: 'empty', text: '', path: '', url: '', busy: false });
                        state.push({ layout: n, sections: sections });
                        render();
                        list.lastElementChild.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    });
                });

                render();
            }

            function initAll() {
                initBuilder();
            }

            initAll();
        })();
    </script>
</x-layouts.staff>
