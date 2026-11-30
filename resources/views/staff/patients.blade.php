@php
    $inputClass = 'mt-1.5 w-full rounded-sm border border-slate-300 bg-white px-3 py-2.5 text-sm placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400';
    $filterBase = 'rounded-sm border border-slate-300 bg-white py-3 text-sm placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500';
    $icon = 'size-5 fill-none stroke-current stroke-[1.75]';
    $btnDark = 'rounded-sm bg-slate-900 px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800';
    $btnLine = 'rounded-sm border border-slate-900 px-6 py-3.5 text-xs font-bold uppercase tracking-wider hover:bg-slate-50';
    $linkClass = 'text-sm font-semibold underline underline-offset-4 hover:text-slate-600';
    $path = parse_url(route('staff.patients'), PHP_URL_PATH);

    $badge = fn (string $s) => match ($s) {
        'overdue' => 'bg-slate-900 text-white',
        'due' => 'border border-slate-900 bg-white text-slate-900',
        'up_to_date' => 'border border-slate-200 bg-slate-100 text-slate-500',
        default => 'border border-dashed border-slate-300 text-slate-400',
    };
    $badgeText = ['overdue' => 'Overdue', 'due' => 'Due', 'up_to_date' => 'Up to date', 'none' => 'No record'];

    $openCreate = $errors->hasBag('create') || request()->boolean('create'); // ?create=1 opens it from the dashboard
    $openPetEdit = $errors->hasBag('pet_edit');
    $openOwnerEdit = $errors->hasBag('owner_edit');

    // After a failed save, show what was typed; otherwise show the saved / default value.
    $val = fn (string $bag, string $field, $default = '') => $errors->hasBag($bag) ? old($field, $default) : $default;

    $errorList = function (string $bag) use ($errors) {
        if (! $errors->hasBag($bag)) {
            return '';
        }
        $items = collect($errors->getBag($bag)->all())->map(fn ($m) => '<li>' . e($m) . '</li>')->implode('');

        return new \Illuminate\Support\HtmlString('<ul class="mb-5 space-y-1 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">' . $items . '</ul>');
    };

    $input = fn (string $id, string $name, string $label, string $type = 'text', $value = '', string $extra = '') => new \Illuminate\Support\HtmlString(
        '<div><label for="' . $id . '" class="' . $labelClass . '">' . e($label) . '</label>'
        . '<input id="' . $id . '" type="' . $type . '" name="' . $name . '" value="' . e($value) . '" class="' . $inputClass . '" ' . $extra . '></div>'
    );

    $select = fn (string $id, string $name, string $label, array $options, $value = '', string $placeholder = '') => new \Illuminate\Support\HtmlString(
        '<div><label for="' . $id . '" class="' . $labelClass . '">' . e($label) . '</label>'
        . '<select id="' . $id . '" name="' . $name . '" class="' . $inputClass . '">'
        . ($placeholder !== '' ? '<option value="">' . e($placeholder) . '</option>' : '')
        . collect($options)->map(fn ($text, $v) => '<option value="' . e($v) . '"' . ((string) $value === (string) $v ? ' selected' : '') . '>' . e($text) . '</option>')->implode('')
        . '</select></div>'
    );

    $avatar = fn ($p, string $size = 'size-10 text-sm') => new \Illuminate\Support\HtmlString(
        $p->photo_url
            ? '<img src="' . e($p->photo_url) . '" alt="' . e($p->pet_name) . '" class="' . $size . ' shrink-0 rounded-full border border-slate-200 object-cover">'
            : '<span class="' . $size . ' flex shrink-0 items-center justify-center rounded-full bg-slate-100 font-bold text-slate-600">' . e($p->initial) . '</span>'
    );

    // 1 2 3 ... style pager. $region is the id of the card to refresh when a page link is clicked.
    $pager = function ($p, string $region) {
        if (! $p->hasPages()) {
            return '';
        }

        $cur = $p->currentPage();
        $last = $p->lastPage();
        $pages = collect([1, $last])->merge(range(max(1, $cur - 1), min($last, $cur + 1)))->unique()->sort()->values();
        $base = 'inline-flex min-w-9 items-center justify-center rounded-sm border px-3 py-2 text-xs font-bold';
        $link = fn ($url, $text) => '<a data-region="' . $region . '" href="' . e($url) . '" class="' . $base . ' border-slate-300 hover:border-slate-900">' . $text . '</a>';

        $html = $p->onFirstPage()
            ? '<span class="' . $base . ' cursor-not-allowed border-slate-200 text-slate-300">Previous</span>'
            : $link($p->previousPageUrl(), 'Previous');

        $before = 0;
        foreach ($pages as $n) {
            if ($n - $before > 1) {
                $html .= '<span class="px-1 text-slate-400">…</span>';
            }
            $html .= $n === $cur
                ? '<span aria-current="page" class="' . $base . ' border-slate-900 bg-slate-900 text-white">' . $n . '</span>'
                : $link($p->url($n), $n);
            $before = $n;
        }

        $html .= $p->hasMorePages()
            ? $link($p->nextPageUrl(), 'Next')
            : '<span class="' . $base . ' cursor-not-allowed border-slate-200 text-slate-300">Next</span>';

        return new \Illuminate\Support\HtmlString('<nav class="flex flex-wrap items-center gap-2" aria-label="Pages">' . $html . '</nav>');
    };

    $today = today()->toDateString();
    $genders = ['Male' => 'Male', 'Female' => 'Female'];
    $sizeOptions = array_combine($sizes, $sizes);

    $icons = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'shield' => '<path d="M12 3 4 6v6c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V6l-8-3z"/><path d="M12 8v4.5M12 15.5v.01"/>',
        'pin' => '<path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    ];

    $railBase = 'block w-full border-2 px-5 py-4 text-left text-sm font-semibold';
    $logUrl = fn (string $tab) => route('staff.patients', ['view' => 'log', 'tab' => $tab] + ($selectedId ? ['patient' => $selectedId] : []));
@endphp

<x-layouts.staff title="Patients">

    <section class="mx-auto max-w-6xl px-6 pb-12 pt-14">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <span class="inline-block size-2 border border-slate-500"></span>Patient &amp; medical records
                </p>
                <h1 class="mt-5 text-5xl font-extrabold tracking-tight">Patients</h1>
                <p class="mt-2 text-slate-500">Search the directory, review patient profiles, and log visits or vaccinations.</p>
            </div>

            <button type="button" data-toggle="create-panel" aria-expanded="{{ $openCreate ? 'true' : 'false' }}"
                class="flex items-center gap-2 rounded-sm bg-slate-900 px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
                <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['plus'] !!}</svg>
                Create patient record
            </button>
        </div>

        <div id="pt-flash">
            @if (session('status'))
                <div class="mt-6 border border-slate-300 bg-slate-50 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
            @endif
            @if (session('warning'))
                <div class="mt-4 border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ session('warning') }}</div>
            @endif
        </div>

        {{-- Everything below is replaced in place when you switch between Directory, a profile and the log forms. --}}
        <div id="pt-main" class="transition-opacity">

            {{-- ============ Create patient record ============ --}}
            <div id="create-panel" @class(['mt-8 border border-slate-300 p-6 sm:p-8', 'hidden' => ! $openCreate])>
                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <span class="inline-block size-2 border border-slate-500"></span>Create patient record
                </p>
                <p class="mt-2 text-sm text-slate-500">Add a pet to the directory. Pick an existing owner, or add a new owner at the same time.</p>

                <form method="POST" action="{{ route('staff.patients.store') }}" class="mt-6 space-y-8">
                    @csrf
                    {{ $errorList('create') }}

                    <fieldset>
                        <legend class="text-sm font-bold">Owner</legend>
                        <div class="mt-3 grid gap-5 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <label for="cp-owner" class="{{ $labelClass }}">Owner</label>
                                <select id="cp-owner" name="owner_id" class="{{ $inputClass }}">
                                    <option value="new" @selected($val('create', 'owner_id', 'new') === 'new')>New owner (add details below)</option>
                                    @foreach ($owners as $o)
                                        <option value="{{ $o->owner_id }}" @selected((string) $val('create', 'owner_id', 'new') === (string) $o->owner_id)>{{ $o->full_name }} · {{ $o->contact_number }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div id="cp-new-owner" class="grid gap-5 md:col-span-2 md:grid-cols-2">
                                {{ $input('cp-oname', 'owner_name', 'Full name', 'text', $val('create', 'owner_name')) }}
                                {{ $input('cp-oemail', 'owner_email', 'Email', 'email', $val('create', 'owner_email')) }}
                                {{ $input('cp-ocontact', 'owner_contact', 'Contact number', 'text', $val('create', 'owner_contact')) }}
                                {{ $input('cp-oaddress', 'owner_address', 'Home address', 'text', $val('create', 'owner_address')) }}
                                <p class="text-xs text-slate-500 md:col-span-2">This owner has no online account yet. Their details are saved so the pet can be booked and logged.</p>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="text-sm font-bold">Pet</legend>
                        <div class="mt-3 grid gap-5 md:grid-cols-3">
                            {{ $input('cp-name', 'pet_name', 'Pet name', 'text', $val('create', 'pet_name')) }}
                            {{ $input('cp-species', 'species', 'Species', 'text', $val('create', 'species'), 'list="species-list" placeholder="Dog, Cat…"') }}
                            {{ $input('cp-breed', 'breed', 'Breed', 'text', $val('create', 'breed')) }}
                            {{ $select('cp-gender', 'gender', 'Gender', $genders, $val('create', 'gender'), 'Select') }}
                            {{ $input('cp-dob', 'date_of_birth', 'Date of birth', 'date', $val('create', 'date_of_birth'), 'max="' . $today . '"') }}
                            {{ $input('cp-weight', 'weight', 'Weight (kg, optional)', 'number', $val('create', 'weight'), 'step="0.1" min="0"') }}
                            {{ $select('cp-size', 'size', 'Size (optional)', $sizeOptions, $val('create', 'size'), 'Not set') }}
                        </div>
                    </fieldset>

                    <button type="submit" class="{{ $btnDark }}">Create patient record</button>
                </form>

                <datalist id="species-list">
                    @foreach ($speciesList as $s)
                        <option value="{{ $s }}"></option>
                    @endforeach
                </datalist>
            </div>

            <div class="mt-10 grid gap-8 lg:grid-cols-[13rem_minmax(0,1fr)]">

                {{-- ============ Left rail: Directory / Log / Overdue flags ============ --}}
                <nav class="space-y-3 self-start" aria-label="Patient pages">
                    <a href="{{ route('staff.patients') }}"
                        @class([$railBase, 'border-slate-500 bg-slate-100 text-slate-900' => $view === 'directory', 'border-slate-300 text-slate-500 hover:border-slate-500 hover:text-slate-900' => $view !== 'directory'])
                        @if ($view === 'directory') aria-current="page" @endif>Directory</a>
                    <a href="{{ $logUrl($tab) }}"
                        @class([$railBase, 'border-slate-500 bg-slate-100 text-slate-900' => $view === 'log', 'border-slate-300 text-slate-500 hover:border-slate-500 hover:text-slate-900' => $view !== 'log'])
                        @if ($view === 'log') aria-current="page" @endif>Log a visit / vaccination</a>
                    <a href="{{ route('staff.patients', ['view' => 'flags']) }}"
                        @class([$railBase, 'border-slate-500 bg-slate-100 text-slate-900' => $view === 'flags', 'border-slate-300 text-slate-500 hover:border-slate-500 hover:text-slate-900' => $view !== 'flags'])
                        @if ($view === 'flags') aria-current="page" @endif>Overdue flags</a>
                </nav>

                <div class="min-w-0">

                    @if ($view === 'directory' && ! $patient)
                        {{-- ============ DIRECTORY ============ --}}
                        <form id="pt-filters" method="GET" action="{{ route('staff.patients') }}" role="search" class="grid gap-3 sm:grid-cols-[1fr_auto_auto]">
                            <div class="relative">
                                <svg viewBox="0 0 24 24" class="{{ $icon }} pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true">{!! $icons['search'] !!}</svg>
                                <input type="search" name="q" value="{{ $q }}" autocomplete="off" aria-label="Search patients"
                                    placeholder="Search by pet name, owner name, species, or breed…" class="{{ $filterBase }} w-full pl-10 pr-3">
                            </div>
                            <select name="species" aria-label="Species" class="{{ $filterBase }} px-3 sm:w-44">
                                <option value="">All species</option>
                                @foreach ($speciesList as $s)
                                    <option value="{{ $s }}" @selected($speciesFilter === $s)>{{ $s }}</option>
                                @endforeach
                            </select>
                            <select name="status" aria-label="Vaccination status" class="{{ $filterBase }} px-3 sm:w-44">
                                <option value="">All statuses</option>
                                @foreach (['up_to_date' => 'Up to date', 'due' => 'Due', 'overdue' => 'Overdue', 'none' => 'No record'] as $v => $text)
                                    <option value="{{ $v }}" @selected($statusFilter === $v)>{{ $text }}</option>
                                @endforeach
                            </select>
                        </form>

                        <div id="pt-results" class="mt-6 border border-slate-200 bg-white transition-opacity">
                            @if ($patients->isEmpty())
                                <div class="px-6 py-14 text-center">
                                    <p class="font-bold">{{ ($q !== '' || $speciesFilter !== '' || $statusFilter !== '') ? 'No patients match your search' : 'No patients yet' }}</p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        {{ ($q !== '' || $speciesFilter !== '' || $statusFilter !== '') ? 'Try a different name or clear the filters.' : 'Use "Create patient record" to add the first one.' }}
                                    </p>
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[46rem] text-left text-sm">
                                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th class="px-5 py-4">Pet</th>
                                                <th class="px-3 py-4">Species / breed</th>
                                                <th class="px-3 py-4">Owner</th>
                                                <th class="px-3 py-4">Age</th>
                                                <th class="px-3 py-4">Vaccination status</th>
                                                <th class="px-5 py-4 text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 border-t border-slate-200">
                                            @foreach ($patients as $p)
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-5 py-4">
                                                        <div class="flex items-center gap-3">
                                                            {{ $avatar($p, 'size-11 text-sm') }}
                                                            <div>
                                                                <p class="font-semibold">{{ $p->pet_name }}</p>
                                                                <p class="text-xs text-slate-500">ID {{ $p->code }} · {{ $p->gender }}</p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-4">
                                                        <p>{{ $p->species }}</p>
                                                        <p class="text-xs text-slate-500">{{ $p->breed }}</p>
                                                    </td>
                                                    <td class="px-3 py-4">
                                                        <p class="font-medium">{{ $p->owner->full_name }}</p>
                                                        <p class="text-xs text-slate-500">{{ $p->owner->contact_number }}</p>
                                                    </td>
                                                    <td class="px-3 py-4 whitespace-nowrap">{{ $p->age }}</td>
                                                    <td class="px-3 py-4">
                                                        <span class="inline-block whitespace-nowrap rounded-sm px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge($p->vaccination_status) }}">{{ $badgeText[$p->vaccination_status] }}</span>
                                                    </td>
                                                    <td class="px-5 py-4 text-right">
                                                        <a href="{{ route('staff.patients', ['patient' => $p->pet_id]) }}" class="inline-block rounded-sm border border-slate-900 px-4 py-2 text-xs font-bold uppercase tracking-wider hover:bg-slate-100">View</a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 text-sm text-slate-500">
                                <p>
                                    @if ($patients->total())
                                        Showing {{ $patients->firstItem() }}–{{ $patients->lastItem() }} of {{ $patients->total() }} {{ \Illuminate\Support\Str::plural('patient', $patients->total()) }}
                                    @else
                                        Showing 0 patients
                                    @endif
                                </p>
                                @if ($patients->hasPages())
                                    <div class="flex items-center gap-5 text-xs font-bold uppercase tracking-wider text-slate-900">
                                        @if ($patients->previousPageUrl())
                                            <a data-results href="{{ $patients->previousPageUrl() }}" class="underline underline-offset-4">Previous</a>
                                        @endif
                                        <span class="font-medium normal-case tracking-normal text-slate-500">Page {{ $patients->currentPage() }} of {{ $patients->lastPage() }}</span>
                                        @if ($patients->nextPageUrl())
                                            <a data-results href="{{ $patients->nextPageUrl() }}" class="underline underline-offset-4">Next</a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                    @elseif ($view === 'directory' && $patient)
                        {{-- ============ SPECIFIC PATIENT ============ --}}
                        @php
                            $owner = $patient->owner;
                            $currentIds = $patient->currentVaccinations()->pluck('vaccination_id')->all();
                        @endphp

                        <a href="{{ route('staff.patients') }}" class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-slate-900">
                            <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['chevron-left'] !!}</svg>Back to directory
                        </a>

                        <p class="mt-5 flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <span class="inline-block size-2 border border-slate-500"></span>Patient {{ $patient->code }}
                        </p>
                        <h2 class="mt-3 text-4xl font-extrabold tracking-tight">{{ $patient->pet_name }}</h2>
                        <p class="mt-2 text-slate-500">Full biological details and owner information on file for this patient.</p>

                        <div class="mt-8 grid items-start gap-6 xl:grid-cols-2">
                            {{-- Pet biological details --}}
                            <div class="border border-slate-200 p-6 sm:p-7">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-xl font-bold">Pet biological details</h3>
                                    <button type="button" data-toggle="pet-edit" class="{{ $linkClass }}">Edit</button>
                                </div>

                                <div class="mt-6 flex items-center gap-4 border-b border-slate-200 pb-6">
                                    {{ $avatar($patient, 'size-16 text-xl') }}
                                    <div>
                                        <p class="text-2xl font-bold">{{ $patient->pet_name }}</p>
                                        <p class="text-sm text-slate-500">{{ $patient->breed }} · {{ $patient->gender }} · ID {{ $patient->code }}</p>
                                    </div>
                                </div>

                                <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-5 sm:grid-cols-3">
                                    @foreach ([
                                        'Species' => $patient->species,
                                        'Breed' => $patient->breed,
                                        'Gender' => $patient->gender,
                                        'Date of birth' => $patient->date_of_birth->format('M j, Y'),
                                        'Age' => $patient->age,
                                        'Weight' => $patient->weight !== null ? $patient->weight . ' kg' : '—',
                                        'Size' => $patient->size ?: '—',
                                    ] as $label => $value)
                                        <div>
                                            <dt class="{{ $labelClass }}">{{ $label }}</dt>
                                            <dd class="mt-1 text-sm font-semibold">{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>

                                <div id="pet-edit" @class(['mt-6 border-t border-slate-200 pt-6', 'hidden' => ! $openPetEdit])>
                                    {{ $errorList('pet_edit') }}
                                    <form method="POST" action="{{ route('staff.patients.update', $patient) }}" class="grid gap-4 sm:grid-cols-2">
                                        @csrf
                                        @method('PUT')
                                        {{ $input('pe-name', 'pet_name', 'Pet name', 'text', $val('pet_edit', 'pet_name', $patient->pet_name)) }}
                                        {{ $input('pe-species', 'species', 'Species', 'text', $val('pet_edit', 'species', $patient->species), 'list="species-list"') }}
                                        {{ $input('pe-breed', 'breed', 'Breed', 'text', $val('pet_edit', 'breed', $patient->breed)) }}
                                        {{ $select('pe-gender', 'gender', 'Gender', $genders, $val('pet_edit', 'gender', $patient->gender)) }}
                                        {{ $input('pe-dob', 'date_of_birth', 'Date of birth', 'date', $val('pet_edit', 'date_of_birth', $patient->date_of_birth->format('Y-m-d')), 'max="' . $today . '"') }}
                                        {{ $input('pe-weight', 'weight', 'Weight (kg)', 'number', $val('pet_edit', 'weight', $patient->weight), 'step="0.1" min="0"') }}
                                        {{ $select('pe-size', 'size', 'Size', $sizeOptions, $val('pet_edit', 'size', $patient->size), 'Not set') }}
                                        <div class="flex items-end gap-3 sm:col-span-2">
                                            <button type="submit" class="{{ $btnDark }}">Save pet details</button>
                                            <button type="button" data-toggle="pet-edit" class="{{ $btnLine }}">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            {{-- Owner --}}
                            <div class="border border-slate-200 p-6 sm:p-7">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-xl font-bold">Owner</h3>
                                    <button type="button" data-toggle="owner-edit" class="{{ $linkClass }}">Edit</button>
                                </div>

                                <dl class="mt-6 space-y-5">
                                    @foreach ([
                                        ['user', 'Full name', $owner->full_name],
                                        ['phone', 'Contact number', $owner->contact_number],
                                        ['mail', 'Email', $owner->email],
                                        ['pin', 'Home address', $owner->address],
                                    ] as [$ico, $label, $value])
                                        <div class="flex items-start gap-3">
                                            <svg viewBox="0 0 24 24" class="{{ $icon }} mt-1 size-4 shrink-0 text-slate-500" aria-hidden="true">{!! $icons[$ico] !!}</svg>
                                            <div class="min-w-0">
                                                <dt class="{{ $labelClass }}">{{ $label }}</dt>
                                                <dd class="mt-0.5 break-words text-sm font-medium">{{ $value }}</dd>
                                            </div>
                                        </div>
                                    @endforeach
                                </dl>

                                <div id="owner-edit" @class(['mt-6 border-t border-slate-200 pt-6', 'hidden' => ! $openOwnerEdit])>
                                    <p class="mb-4 text-xs text-slate-500">Changes apply to all of this owner's pets and to their account.</p>
                                    {{ $errorList('owner_edit') }}
                                    <form method="POST" action="{{ route('staff.patients.owner.update', $patient) }}" class="grid gap-4 sm:grid-cols-2">
                                        @csrf
                                        @method('PUT')
                                        {{ $input('oe-name', 'full_name', 'Full name', 'text', $val('owner_edit', 'full_name', $owner->full_name)) }}
                                        {{ $input('oe-contact', 'contact_number', 'Contact number', 'text', $val('owner_edit', 'contact_number', $owner->contact_number)) }}
                                        {{ $input('oe-email', 'email', 'Email', 'email', $val('owner_edit', 'email', $owner->email)) }}
                                        {{ $input('oe-address', 'address', 'Home address', 'text', $val('owner_edit', 'address', $owner->address)) }}
                                        <div class="flex items-end gap-3 sm:col-span-2">
                                            <button type="submit" class="{{ $btnDark }}">Save owner details</button>
                                            <button type="button" data-toggle="owner-edit" class="{{ $btnLine }}">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        @php
                            $miniLink = 'text-xs font-semibold underline underline-offset-4 hover:text-slate-600';
                            $miniDanger = 'text-xs font-semibold text-red-700 underline underline-offset-4 hover:text-red-900';
                        @endphp

                        {{-- Visit history (4 per page; its page links refresh only this card) --}}
                        <div id="pt-visits" class="mt-6 border border-slate-200 p-6 transition-opacity sm:p-8">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xl font-bold">Visit history</h3>
                                <a href="{{ route('staff.patients', ['view' => 'log', 'tab' => 'visit', 'patient' => $patient->pet_id]) }}" class="{{ $linkClass }}">Log new visit</a>
                            </div>

                            <div id="visit-list" class="mt-6 divide-y divide-slate-200">
                                @forelse ($visits as $c)
                                    @php
                                        $vBag = 'visit_edit_' . $c->consultation_id;
                                        $vEditing = $errors->hasBag($vBag);
                                    @endphp
                                    <div class="py-5 first:pt-0">
                                        <div class="grid gap-1 sm:grid-cols-[8rem_1fr] sm:gap-6">
                                            <p class="text-sm font-semibold text-slate-600">{{ $c->visit_date->format('M j, Y') }}</p>
                                            <div class="min-w-0">
                                                <div class="flex items-start justify-between gap-4">
                                                    <p class="font-semibold">{{ $c->diagnosis }}</p>
                                                    <div class="flex shrink-0 items-center gap-4">
                                                        <button type="button" data-toggle="visit-edit-{{ $c->consultation_id }}" class="{{ $miniLink }}">Edit</button>
                                                        <form method="POST" action="{{ route('staff.patients.visits.destroy', $c) }}" class="inline">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" data-confirm="Delete the {{ $c->visit_date->format('M j, Y') }} visit record for {{ $patient->pet_name }}? This cannot be undone." class="{{ $miniDanger }}">Delete</button>
                                                        </form>
                                                    </div>
                                                </div>
                                                @if ($c->treatment)
                                                    <p class="mt-1.5 text-sm text-slate-500"><span class="font-semibold text-slate-900">Treatment:</span> {{ $c->treatment }}</p>
                                                @endif
                                                @if ($c->notes)
                                                    <p class="mt-1 text-sm text-slate-500"><span class="font-semibold text-slate-900">Notes:</span> {{ $c->notes }}</p>
                                                @endif
                                                @if ($c->staff)
                                                    <p class="mt-1.5 text-xs text-slate-400">Logged by {{ $c->staff->full_name }}</p>
                                                @endif
                                            </div>
                                        </div>

                                        <div id="visit-edit-{{ $c->consultation_id }}" @class(['mt-4 border border-slate-200 bg-slate-50 p-5', 'hidden' => ! $vEditing])>
                                            {{ $errorList($vBag) }}
                                            <form method="POST" action="{{ route('staff.patients.visits.update', $c) }}" class="space-y-4">
                                                @csrf
                                                @method('PUT')
                                                <div class="grid gap-4 sm:grid-cols-2">
                                                    {{ $input('ve' . $c->consultation_id . '-date', 'visit_date', 'Visit date', 'date', $val($vBag, 'visit_date', $c->visit_date->format('Y-m-d')), 'max="' . $today . '"') }}
                                                    {{ $input('ve' . $c->consultation_id . '-dx', 'diagnosis', 'Diagnosis', 'text', $val($vBag, 'diagnosis', $c->diagnosis), 'maxlength="255"') }}
                                                </div>
                                                <div>
                                                    <label for="ve{{ $c->consultation_id }}-tx" class="{{ $labelClass }}">Treatment / administered medications</label>
                                                    <textarea id="ve{{ $c->consultation_id }}-tx" name="treatment" rows="3" maxlength="2000" class="{{ $inputClass }}">{{ $val($vBag, 'treatment', $c->treatment) }}</textarea>
                                                </div>
                                                <div>
                                                    <label for="ve{{ $c->consultation_id }}-notes" class="{{ $labelClass }}">Staff notes &amp; remarks</label>
                                                    <textarea id="ve{{ $c->consultation_id }}-notes" name="notes" rows="3" maxlength="2000" class="{{ $inputClass }}">{{ $val($vBag, 'notes', $c->notes) }}</textarea>
                                                </div>
                                                <div class="flex gap-3">
                                                    <button type="submit" class="{{ $btnDark }}">Save changes</button>
                                                    <button type="button" data-toggle="visit-edit-{{ $c->consultation_id }}" class="{{ $btnLine }}">Cancel</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @empty
                                    <p class="border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500">No visits logged yet. Use "Log new visit" after {{ $patient->pet_name }}'s next consultation.</p>
                                @endforelse
                            </div>

                            @if ($visits->hasPages())
                                <div class="mt-4 border-t border-slate-200 pt-4">
                                    {{ $pager($visits, 'pt-visits') }}
                                </div>
                            @endif
                        </div>

                        {{-- Vaccination record (4 per page; its page links refresh only this card) --}}
                        <div id="pt-vax" class="mt-6 border border-slate-200 p-6 transition-opacity sm:p-8">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xl font-bold">Vaccination record</h3>
                                <a href="{{ route('staff.patients', ['view' => 'log', 'tab' => 'vaccine', 'patient' => $patient->pet_id]) }}" class="{{ $linkClass }}">Log vaccination</a>
                            </div>

                            @if ($vaccinations->total() === 0)
                                <p class="mt-6 border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500">No vaccinations on file yet.</p>
                            @else
                                <datalist id="vaccine-list">
                                    @foreach ($vaccineSuggestions as $name => $months)
                                        <option value="{{ $name }}"></option>
                                    @endforeach
                                </datalist>

                                <div class="mt-6 overflow-x-auto border border-slate-200">
                                    <table class="w-full min-w-[44rem] text-left text-sm">
                                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th class="px-5 py-4">Vaccine / brand</th>
                                                <th class="px-3 py-4">Date administered</th>
                                                <th class="px-3 py-4">Next due date</th>
                                                <th class="px-3 py-4">Status</th>
                                                <th class="px-5 py-4 text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 border-t border-slate-200">
                                            @foreach ($vaccinations as $v)
                                                @php
                                                    $isCurrent = in_array($v->vaccination_id, $currentIds);
                                                    $xBag = 'vax_edit_' . $v->vaccination_id;
                                                    $xEditing = $errors->hasBag($xBag);
                                                    $xId = $v->vaccination_id;
                                                @endphp
                                                <tr @class(['text-slate-400' => ! $isCurrent])>
                                                    <td class="px-5 py-4">
                                                        {{ $v->display_name }}
                                                        @if ($v->lot_number)
                                                            <span class="block text-xs text-slate-400">Lot {{ $v->lot_number }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-4 whitespace-nowrap">{{ $v->date_administered->format('M j, Y') }}</td>
                                                    <td class="px-3 py-4 whitespace-nowrap">{{ $v->next_due_date?->format('M j, Y') ?? '—' }}</td>
                                                    <td class="px-3 py-4">
                                                        @if ($isCurrent)
                                                            <span class="inline-block whitespace-nowrap rounded-sm px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge($v->due_status) }}">{{ $v->status_label }}</span>
                                                        @else
                                                            <span class="inline-block whitespace-nowrap rounded-sm border border-dashed border-slate-300 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400" title="A newer dose of this vaccine is on file">Earlier dose</span>
                                                        @endif
                                                    </td>
                                                    <td class="whitespace-nowrap px-5 py-4 text-right text-slate-900">
                                                        <button type="button" data-toggle="vax-edit-{{ $xId }}" class="{{ $miniLink }}">Edit</button>
                                                        <form method="POST" action="{{ route('staff.patients.vaccinations.destroy', $v) }}" class="ml-3 inline">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" data-confirm="Delete the {{ $v->vaccine_name }} record from {{ $v->date_administered->format('M j, Y') }}? This cannot be undone." class="{{ $miniDanger }}">Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                                <tr id="vax-edit-{{ $xId }}" @class(['bg-slate-50 text-slate-900', 'hidden' => ! $xEditing])>
                                                    <td colspan="5" class="px-5 py-5">
                                                        {{ $errorList($xBag) }}
                                                        <form method="POST" action="{{ route('staff.patients.vaccinations.update', $v) }}" class="grid gap-4 sm:grid-cols-2">
                                                            @csrf
                                                            @method('PUT')
                                                            {{ $input('xe' . $xId . '-name', 'vaccine_name', 'Vaccine', 'text', $val($xBag, 'vaccine_name', $v->vaccine_name), 'list="vaccine-list" maxlength="120"') }}
                                                            {{ $input('xe' . $xId . '-brand', 'brand', 'Brand / product', 'text', $val($xBag, 'brand', $v->brand ?? ''), 'maxlength="120"') }}
                                                            {{ $input('xe' . $xId . '-maker', 'manufacturer', 'Manufacturer', 'text', $val($xBag, 'manufacturer', $v->manufacturer ?? ''), 'maxlength="120"') }}
                                                            {{ $input('xe' . $xId . '-lot', 'lot_number', 'Lot number', 'text', $val($xBag, 'lot_number', $v->lot_number ?? ''), 'maxlength="60"') }}
                                                            {{ $input('xe' . $xId . '-lotexp', 'lot_expiry', 'Lot expiry', 'date', $val($xBag, 'lot_expiry', $v->lot_expiry?->format('Y-m-d') ?? '')) }}
                                                            {{ $input('xe' . $xId . '-weight', 'weight', 'Weight at vaccination (kg)', 'number', $val($xBag, 'weight', $v->weight ?? ''), 'step="0.1" min="0"') }}
                                                            {{ $input('xe' . $xId . '-date', 'date_administered', 'Date administered', 'date', $val($xBag, 'date_administered', $v->date_administered->format('Y-m-d')), 'max="' . $today . '"') }}
                                                            {{ $input('xe' . $xId . '-next', 'next_due_date', 'Next due date', 'date', $val($xBag, 'next_due_date', $v->next_due_date?->format('Y-m-d') ?? '')) }}
                                                            <div class="sm:col-span-2">
                                                                <label for="xe{{ $xId }}-notes" class="{{ $labelClass }}">Notes</label>
                                                                <textarea id="xe{{ $xId }}-notes" name="notes" rows="2" maxlength="500" class="{{ $inputClass }}">{{ $val($xBag, 'notes', $v->notes ?? '') }}</textarea>
                                                            </div>
                                                            <div class="flex gap-3 sm:col-span-2">
                                                                <button type="submit" class="{{ $btnDark }}">Save changes</button>
                                                                <button type="button" data-toggle="vax-edit-{{ $xId }}" class="{{ $btnLine }}">Cancel</button>
                                                            </div>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @if ($vaccinations->hasPages())
                                    <div class="mt-4">
                                        {{ $pager($vaccinations, 'pt-vax') }}
                                    </div>
                                @endif
                                <p class="mt-3 text-xs text-slate-500">Status is worked out from the newest dose of each vaccine. "Due" starts {{ \App\Models\Vaccination::DUE_WINDOW_DAYS }} days before the next due date. Editing or deleting a dose recalculates it.</p>
                            @endif
                        </div>

                    @elseif ($view === 'flags')
                        {{-- ============ OVERDUE FLAGS ============ --}}
                        @php
                            $flagPets = $flags['pets'];
                            $flagFilter = $flags['flag'];
                            $emphasis = $flagFilter ?: 'overdue';
                            $counts = $flags['counts'];
                            $flagUrl = fn (string $f) => route('staff.patients', ['view' => 'flags'] + ($flagFilter === $f ? [] : ['flag' => $f]));
                            $cardBase = 'block p-6 sm:p-7';
                            $cardLabel = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500';
                        @endphp

                        <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <span class="inline-block size-2 border border-slate-500"></span>Automated overdue flagging
                        </p>
                        <h2 class="mt-3 text-4xl font-extrabold tracking-tight">Vaccination follow-up</h2>
                        <p class="mt-2 max-w-xl text-slate-500">Pets are flagged automatically as their next due date approaches or passes. Statuses recalculate whenever a new vaccination is logged.</p>

                        <div class="mt-8 grid gap-4 sm:grid-cols-3">
                            <a href="{{ $flagUrl('overdue') }}" @if ($flagFilter === 'overdue') aria-current="true" @endif
                                @class([$cardBase, 'border-2 border-slate-900' => $emphasis === 'overdue', 'border border-slate-200 hover:border-slate-400' => $emphasis !== 'overdue'])>
                                <p class="{{ $cardLabel }}"><svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['shield'] !!}</svg>Overdue</p>
                                <p class="mt-5 text-5xl font-extrabold tracking-tight">{{ $counts['overdue'] }}</p>
                                <p class="mt-3 text-sm text-slate-500">Past their next due date</p>
                            </a>
                            <a href="{{ $flagUrl('due') }}" @if ($flagFilter === 'due') aria-current="true" @endif
                                @class([$cardBase, 'border-2 border-slate-900' => $emphasis === 'due', 'border border-slate-200 hover:border-slate-400' => $emphasis !== 'due'])>
                                <p class="{{ $cardLabel }}">Due within {{ \App\Models\Vaccination::DUE_WINDOW_DAYS }} days</p>
                                <p class="mt-5 text-5xl font-extrabold tracking-tight">{{ $counts['due'] }}</p>
                                <p class="mt-3 text-sm text-slate-500">Approaching next due date</p>
                            </a>
                            <div class="{{ $cardBase }} border border-slate-200">
                                <p class="{{ $cardLabel }}">Up to date</p>
                                <p class="mt-5 text-5xl font-extrabold tracking-tight">{{ $counts['up_to_date'] }}</p>
                                <p class="mt-3 text-sm text-slate-500">No action needed</p>
                            </div>
                        </div>
                        @if ($counts['none'] > 0)
                            <p class="mt-3 text-xs text-slate-500">{{ $counts['none'] }} {{ \Illuminate\Support\Str::plural('patient', $counts['none']) }} with no vaccination on file {{ $counts['none'] === 1 ? 'is' : 'are' }} not flagged.</p>
                        @endif

                        <div id="pt-results" class="mt-6 border border-slate-200 bg-white transition-opacity">
                            @if ($flagPets->isEmpty())
                                <div class="px-6 py-14 text-center">
                                    <p class="font-bold">Nothing to follow up</p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        No pets are {{ $flagFilter === 'overdue' ? 'overdue' : ($flagFilter === 'due' ? 'due within ' . \App\Models\Vaccination::DUE_WINDOW_DAYS . ' days' : 'overdue or due within ' . \App\Models\Vaccination::DUE_WINDOW_DAYS . ' days') }} right now.
                                    </p>
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[46rem] text-left text-sm">
                                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th class="px-5 py-4">Pet</th>
                                                <th class="px-3 py-4">Owner</th>
                                                <th class="px-3 py-4">Vaccine</th>
                                                <th class="px-3 py-4">Next due date</th>
                                                <th class="px-3 py-4">Status</th>
                                                <th class="px-5 py-4 text-right">Outreach</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 border-t border-slate-200">
                                            @foreach ($flagPets as $fp)
                                                @php
                                                    $flaggedVx = $fp->currentVaccinations()
                                                        ->filter(fn ($v) => $v->due_status !== 'up_to_date')
                                                        ->sortBy(fn ($v) => $v->next_due_date->timestamp)
                                                        ->values();
                                                    $main = $flaggedVx->first();
                                                    $more = $flaggedVx->count() - 1;
                                                @endphp
                                                @continue(! $main)
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-5 py-4">
                                                        <div class="flex items-center gap-3">
                                                            {{ $avatar($fp, 'size-11 text-sm') }}
                                                            <a href="{{ route('staff.patients', ['patient' => $fp->pet_id]) }}" class="font-semibold hover:underline">{{ $fp->pet_name }}</a>
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-4">
                                                        <p class="font-medium">{{ $fp->owner->full_name }}</p>
                                                        <p class="text-xs text-slate-500">{{ $fp->owner->contact_number }}</p>
                                                    </td>
                                                    <td class="px-3 py-4">
                                                        <p>{{ $main->display_name }}</p>
                                                        @if ($more > 0)
                                                            <p class="text-xs text-slate-500">+{{ $more }} more {{ $more === 1 ? 'vaccine' : 'vaccines' }} flagged</p>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-4">
                                                        <p class="whitespace-nowrap">{{ $main->next_due_date->format('M j, Y') }}</p>
                                                        <p class="text-xs text-slate-500">{{ $main->status_label }}</p>
                                                    </td>
                                                    <td class="px-3 py-4">
                                                        <span class="inline-block whitespace-nowrap rounded-sm px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badge($main->due_status) }}">{{ $badgeText[$main->due_status] }}</span>
                                                    </td>
                                                    <td class="px-5 py-4 text-right">
                                                        @php $lastNotified = $flaggedVx->pluck('owner_notified_at')->filter()->max(); @endphp
                                                        <form method="POST" action="{{ route('staff.patients.notify', $fp) }}" class="inline-block">
                                                            @csrf
                                                            <button type="submit"
                                                                @if ($lastNotified) data-confirm="{{ $fp->owner->full_name }} was already reminded {{ $lastNotified->diffForHumans() }}. Send another reminder?" @endif
                                                                class="rounded-sm border border-slate-900 px-4 py-2 text-xs font-bold uppercase tracking-wider hover:bg-slate-100">{{ $lastNotified ? 'Notify again' : 'Notify owner' }}</button>
                                                        </form>
                                                        @if ($lastNotified)
                                                            <p class="mt-1 text-xs text-slate-500">Notified {{ $lastNotified->diffForHumans() }}</p>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 text-sm text-slate-500">
                                <p>
                                    @if ($flagPets->total())
                                        Showing {{ $flagPets->firstItem() }}–{{ $flagPets->lastItem() }} of {{ $flagPets->total() }} flagged {{ \Illuminate\Support\Str::plural('patient', $flagPets->total()) }}
                                    @else
                                        Showing 0 flagged patients
                                    @endif
                                </p>
                                @if ($flagPets->hasPages())
                                    <div class="flex items-center gap-5 text-xs font-bold uppercase tracking-wider text-slate-900">
                                        @if ($flagPets->previousPageUrl())
                                            <a data-results href="{{ $flagPets->previousPageUrl() }}" class="underline underline-offset-4">Previous</a>
                                        @endif
                                        <span class="font-medium normal-case tracking-normal text-slate-500">Page {{ $flagPets->currentPage() }} of {{ $flagPets->lastPage() }}</span>
                                        @if ($flagPets->nextPageUrl())
                                            <a data-results href="{{ $flagPets->nextPageUrl() }}" class="underline underline-offset-4">Next</a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                    @else
                        {{-- ============ LOG A VISIT / VACCINATION ============ --}}
                        <div id="log-root" data-pets="{{ json_encode($logPets) }}" data-intervals="{{ json_encode($vaccineSuggestions) }}">
                            <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <span class="inline-block size-2 border border-slate-500"></span>Medical record logger
                            </p>
                            <h2 class="mt-3 text-4xl font-extrabold tracking-tight">Log a visit or vaccination</h2>
                            <p class="mt-2 max-w-xl text-slate-500">Enter the details of a completed consultation or a newly administered vaccine. Use the switch below to jump between the two forms.</p>

                            <div class="mt-8 inline-flex border border-slate-300 p-1" role="tablist">
                                <a href="{{ $logUrl('visit') }}" data-keep-patient role="tab" aria-selected="{{ $tab === 'visit' ? 'true' : 'false' }}"
                                    @class(['px-6 py-2.5 text-sm font-semibold', 'bg-white text-slate-900 shadow-[inset_0_0_0_2px_#0f172a]' => $tab === 'visit', 'bg-slate-100 text-slate-500 hover:text-slate-900' => $tab !== 'visit'])>Log a visit</a>
                                <a href="{{ $logUrl('vaccine') }}" data-keep-patient role="tab" aria-selected="{{ $tab === 'vaccine' ? 'true' : 'false' }}"
                                    @class(['px-6 py-2.5 text-sm font-semibold', 'bg-white text-slate-900 shadow-[inset_0_0_0_2px_#0f172a]' => $tab === 'vaccine', 'bg-slate-100 text-slate-500 hover:text-slate-900' => $tab !== 'vaccine'])>Log a vaccination</a>
                            </div>

                            @if (count($logPets) === 0)
                                <p class="mt-8 border border-dashed border-slate-300 px-5 py-12 text-center text-sm text-slate-500">There are no patients yet. Use "Create patient record" first, then log their visits and vaccinations here.</p>
                            @else
                                @php
                                    $bag = $tab === 'visit' ? 'visit' : 'vaccine';
                                    $cancelUrl = $selectedId ? route('staff.patients', ['patient' => $selectedId]) : route('staff.patients');
                                @endphp

                                <div class="mt-8 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                                    <div class="border border-slate-200 p-6 sm:p-8">
                                        <h3 class="text-xl font-bold">{{ $tab === 'visit' ? 'Visit details' : 'Vaccination details' }}</h3>
                                        <div class="mt-5">{{ $errorList($bag) }}</div>

                                        <form method="POST" action="{{ $tab === 'visit' ? route('staff.patients.visits.store') : route('staff.patients.vaccinations.store') }}" class="space-y-5">
                                            @csrf

                                            <div>
                                                <label for="log-pet" class="{{ $labelClass }}">Pet</label>
                                                <select id="log-pet" name="pet_id" class="{{ $inputClass }}">
                                                    <option value="">Select a patient</option>
                                                    @foreach ($logPets as $lp)
                                                        <option value="{{ $lp['id'] }}" @selected((string) $val($bag, 'pet_id', $selectedId) === (string) $lp['id'])>{{ $lp['label'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            @if ($tab === 'visit')
                                                {{ $input('lv-date', 'visit_date', 'Visit date', 'date', $val('visit', 'visit_date', $today), 'max="' . $today . '"') }}
                                                {{ $input('lv-diagnosis', 'diagnosis', 'Diagnosis', 'text', $val('visit', 'diagnosis'), 'maxlength="255" placeholder="e.g. Mild dermatitis, left hind leg"') }}
                                                <div>
                                                    <label for="lv-treatment" class="{{ $labelClass }}">Treatment / administered medications</label>
                                                    <textarea id="lv-treatment" name="treatment" rows="4" maxlength="2000" placeholder="List medications, dosages, and any procedures performed" class="{{ $inputClass }}">{{ $val('visit', 'treatment') }}</textarea>
                                                </div>
                                                <div>
                                                    <label for="lv-notes" class="{{ $labelClass }}">Staff notes &amp; remarks</label>
                                                    <textarea id="lv-notes" name="notes" rows="4" maxlength="2000" placeholder="Additional observations, owner instructions, or follow-up reminders" class="{{ $inputClass }}">{{ $val('visit', 'notes') }}</textarea>
                                                </div>
                                            @else
                                                <div>
                                                    <label for="vx-name" class="{{ $labelClass }}">Vaccine</label>
                                                    <input id="vx-name" type="text" name="vaccine_name" value="{{ $val('vaccine', 'vaccine_name') }}" list="vaccine-list" maxlength="120" autocomplete="off" placeholder="e.g. Rabies" class="{{ $inputClass }}">
                                                    <datalist id="vaccine-list">
                                                        @foreach ($vaccineSuggestions as $name => $months)
                                                            <option value="{{ $name }}"></option>
                                                        @endforeach
                                                    </datalist>
                                                </div>
                                                <div class="grid gap-5 sm:grid-cols-2">
                                                    {{ $input('vx-brand', 'brand', 'Brand / product (optional)', 'text', $val('vaccine', 'brand'), 'maxlength="120" placeholder="e.g. Defensor 3"') }}
                                                    {{ $input('vx-maker', 'manufacturer', 'Manufacturer (optional)', 'text', $val('vaccine', 'manufacturer'), 'maxlength="120" placeholder="e.g. Zoetis"') }}
                                                    {{ $input('vx-lot', 'lot_number', 'Lot number (optional)', 'text', $val('vaccine', 'lot_number'), 'maxlength="60"') }}
                                                    {{ $input('vx-lot-exp', 'lot_expiry', 'Lot expiry (optional)', 'date', $val('vaccine', 'lot_expiry')) }}
                                                    {{ $input('vx-date', 'date_administered', 'Date administered', 'date', $val('vaccine', 'date_administered', $today), 'max="' . $today . '"') }}
                                                    {{ $input('vx-next', 'next_due_date', 'Next due date', 'date', $val('vaccine', 'next_due_date')) }}
                                                    {{ $input('vx-weight', 'weight', 'Weight at vaccination (kg, optional)', 'number', $val('vaccine', 'weight'), 'step="0.1" min="0"') }}
                                                </div>
                                                <p class="-mt-2 text-xs text-slate-500">The next due date is suggested for common vaccines. Change it if the vet says otherwise, or clear it for a one-time vaccine.</p>
                                                <div>
                                                    <label for="vx-notes" class="{{ $labelClass }}">Notes (optional)</label>
                                                    <textarea id="vx-notes" name="notes" rows="3" maxlength="500" placeholder="Reactions, observation time, owner reminders" class="{{ $inputClass }}">{{ $val('vaccine', 'notes') }}</textarea>
                                                </div>
                                            @endif

                                            <div class="flex flex-wrap gap-3 border-t border-slate-200 pt-6">
                                                <button type="submit" class="{{ $btnDark }}">{{ $tab === 'visit' ? 'Save visit record' : 'Save vaccination' }}</button>
                                                <a href="{{ $cancelUrl }}" class="{{ $btnLine }}">Cancel</a>
                                            </div>
                                        </form>
                                    </div>

                                    <div class="space-y-6">
                                        <div class="border border-slate-200 bg-slate-50 p-6">
                                            <p class="{{ $labelClass }}">Selected patient</p>
                                            <p id="side-empty" class="mt-4 text-sm text-slate-500">Choose a patient to see their details here.</p>
                                            <dl id="side-body" class="mt-4 hidden space-y-3 text-sm">
                                                @foreach (['pet' => 'Pet', 'owner' => 'Owner', 'age' => 'Age', 'weight' => 'Weight', 'last' => 'Last visit'] as $key => $label)
                                                    <div class="grid grid-cols-[5rem_1fr] gap-2">
                                                        <dt class="text-slate-500">{{ $label }}</dt>
                                                        <dd class="font-medium" data-side="{{ $key }}"></dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        </div>
                                        <div class="border border-slate-200 bg-slate-50 p-6">
                                            <p class="{{ $labelClass }}">Reminder</p>
                                            <p class="mt-4 text-sm leading-relaxed text-slate-600">This record becomes part of the patient's permanent medical history and is visible to any staff member who pulls up this profile.</p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </section>

    <div id="pt-toast" class="pointer-events-none fixed bottom-6 right-6 z-50 w-80 max-w-[calc(100vw-3rem)] space-y-2" aria-live="polite"></div>

    <script>
        (function () {
            var PATH = @json($path);
            var loads = {};
            var busy = false;
            var controller = null;
            var typingTimer = null;

            // ---------- Show / hide panels (create record, edit pet, edit owner) ----------
            function syncToggles() {
                document.querySelectorAll('[data-toggle]').forEach(function (btn) {
                    var panel = document.getElementById(btn.dataset.toggle);
                    if (panel && btn.getAttribute('aria-expanded') !== null) btn.setAttribute('aria-expanded', String(!panel.classList.contains('hidden')));
                });
            }

            document.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-toggle]');
                if (!btn) return;
                var panel = document.getElementById(btn.dataset.toggle);
                if (!panel) return;
                panel.classList.toggle('hidden');
                syncToggles();
                if (!panel.classList.contains('hidden')) {
                    var first = panel.querySelector('input:not([type=hidden]), select, textarea');
                    if (first && first.offsetParent !== null) first.focus({ preventScroll: true });
                }
            });

            // ---------- Messages ----------
            function toast(text, kind) {
                var box = document.getElementById('pt-toast');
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
            function go(url, options, ids, mode) {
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
                        if (!doc.getElementById('pt-main')) throw new Error('Unexpected response');

                        // Flash messages become a toast, so they are seen wherever you are on the page.
                        document.getElementById('pt-flash').innerHTML = '';
                        doc.querySelectorAll('#pt-flash [role]').forEach(function (n) {
                            toast(n.textContent.trim(), n.getAttribute('role'));
                        });

                        swap(doc, ids);
                        initAll();
                        syncToggles();

                        if (mode === 'push' && result.url !== window.location.href) history.pushState(null, '', result.url);
                        if (mode === 'replace' && result.url !== window.location.href) history.replaceState(null, '', result.url);

                        if (mode && target === 'pt-main') {
                            var err = document.querySelector('#pt-main ul.border-red-200');
                            var main = document.getElementById('pt-main');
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

            // Links: Directory / Log, View, Back, Log new visit, the log switch, pagination
            document.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

                var link = e.target.closest('a[href]');
                if (!link || !link.closest('#pt-main')) return;
                if (link.target && link.target !== '_self') return;

                var target = new URL(link.href, window.location.href);
                if (target.origin !== window.location.origin || target.pathname !== PATH) return;

                // Switching between the visit and vaccination forms keeps the patient already chosen
                if (link.hasAttribute('data-keep-patient')) {
                    var pet = document.getElementById('log-pet');
                    if (pet && pet.value) target.searchParams.set('patient', pet.value);
                }

                e.preventDefault();
                // data-region = refresh just that card (profile page links); data-results = the directory table
                var region = link.dataset.region ? [link.dataset.region] : (link.hasAttribute('data-results') ? ['pt-results'] : ['pt-main']);
                go(target.href, null, region, 'push');
            });

            // Search and filters: only the results table is replaced, so typing never loses focus
            function runFilters(mode) {
                var form = document.getElementById('pt-filters');
                if (!form) return;
                var params = new URLSearchParams();
                new FormData(form).forEach(function (v, k) {
                    v = String(v).trim();
                    if (v !== '') params.set(k, v);
                });
                var qs = params.toString();
                go(PATH + (qs ? '?' + qs : ''), null, ['pt-results'], mode);
            }

            document.addEventListener('input', function (e) {
                if (!e.target.matches('#pt-filters input[name=q]')) return;
                clearTimeout(typingTimer);
                typingTimer = setTimeout(function () { runFilters('replace'); }, 300);
            });
            document.addEventListener('change', function (e) {
                if (e.target.matches('#pt-filters select')) runFilters('push');
            });

            // Forms: create record, edit pet / owner, log visit, log vaccination. They post to Laravel as usual.
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.closest('#pt-main')) return;

                var message = e.submitter && e.submitter.dataset.confirm;
                if (message && !window.confirm(message)) {
                    e.preventDefault();
                    return;
                }

                e.preventDefault();

                if (form.id === 'pt-filters') {
                    clearTimeout(typingTimer);
                    runFilters('push');
                    return;
                }

                go(form.action, { method: 'POST', body: new FormData(form) }, ['pt-main'], 'push');
            });

            // Browser back / forward
            window.addEventListener('popstate', function () {
                go(window.location.href, null, ['pt-main'], false);
            });

            // ---------- Things that need wiring up again after a swap ----------
            function addMonths(iso, months) {
                var p = iso.split('-');
                var d = new Date(+p[0], +p[1] - 1, +p[2]);
                var day = d.getDate();
                d.setMonth(d.getMonth() + months);
                if (d.getDate() !== day) d.setDate(0); // Jan 31 + 1 month -> end of February
                return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            }

            // Create record: new owner fields only when "New owner" is chosen
            function initCreate() {
                var select = document.getElementById('cp-owner');
                if (!select || select.dataset.bound) return;
                select.dataset.bound = '1';
                var box = document.getElementById('cp-new-owner');
                var sync = function () { box.classList.toggle('hidden', select.value !== 'new'); };
                select.addEventListener('change', sync);
                sync();
            }

            // Log forms: Selected patient card, and the suggested next due date
            function initLog() {
                var root = document.getElementById('log-root');
                var select = document.getElementById('log-pet');
                if (!root || !select || root.dataset.bound) return;
                root.dataset.bound = '1';

                var pets = JSON.parse(root.dataset.pets || '[]');
                var empty = document.getElementById('side-empty');
                var body = document.getElementById('side-body');

                var current = function () { return pets.find(function (p) { return String(p.id) === select.value; }); };
                var fill = function () {
                    var pet = current();
                    empty.classList.toggle('hidden', !!pet);
                    body.classList.toggle('hidden', !pet);
                    if (!pet) return;
                    root.querySelectorAll('[data-side]').forEach(function (el) { el.textContent = pet[el.dataset.side]; });
                };
                select.addEventListener('change', fill);
                fill();

                // Weight at vaccination: start from the pet's weight on file, unless staff typed another
                var weight = document.getElementById('vx-weight');
                if (weight) {
                    var weightTouched = weight.value !== '';
                    weight.addEventListener('input', function () { weightTouched = true; });
                    var fillWeight = function () {
                        if (weightTouched) return;
                        var pet = current();
                        weight.value = pet ? pet.weight_raw : '';
                    };
                    select.addEventListener('change', fillWeight);
                    fillWeight();
                }

                var name = document.getElementById('vx-name');
                var given = document.getElementById('vx-date');
                var next = document.getElementById('vx-next');
                if (name && given && next) {
                    var intervals = JSON.parse(root.dataset.intervals || '{}');
                    var touched = next.value !== '';
                    next.addEventListener('input', function () { touched = next.value !== ''; });

                    var suggest = function () {
                        if (touched || !given.value) return;
                        var months = intervals[name.value.trim()];
                        if (months) next.value = addMonths(given.value, months);
                    };
                    name.addEventListener('input', suggest);
                    given.addEventListener('input', suggest);
                }
            }

            function initAll() {
                initCreate();
                initLog();
            }

            initAll();
        })();
    </script>
</x-layouts.staff>
