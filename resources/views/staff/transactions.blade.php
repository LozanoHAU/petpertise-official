@php
    $inputClass = 'mt-1.5 w-full rounded-sm border border-slate-300 bg-white px-3 py-2.5 text-sm placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400';
    $filterBase = 'rounded-sm border border-slate-300 bg-white py-3 text-sm placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500';
    $icon = 'size-5 fill-none stroke-current stroke-[1.75]';
    $btnDark = 'rounded-sm bg-slate-900 px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800';
    $btnLine = 'rounded-sm border border-slate-900 px-6 py-3.5 text-xs font-bold uppercase tracking-wider hover:bg-slate-50';
    $path = parse_url(route('staff.transactions'), PHP_URL_PATH);
    $today = today()->toDateString();
    $money = fn ($n) => '₱' . number_format((float) $n, 2);

    $view = $transaction ? 'detail' : 'list';
    $mode = $edit ? 'edit' : ($view === 'list' ? 'create' : null); // which form (if any) is on the page
    $bag = $mode === 'edit' ? 'tx_edit' : 'tx_create';
    $filtersActive = $q !== '' || $staffFilter !== '' || $from !== '' || $to !== '';

    $openForm = $mode === 'edit'
        || ($mode === 'create' && ($errors->hasBag('tx_create') || request()->boolean('record') || $preselect !== null));

    $val = fn (string $field, $default = '') => $errors->hasBag($bag) ? old($field, $default) : $default;

    $errorList = function () use ($errors, $bag) {
        if (! $errors->hasBag($bag)) {
            return '';
        }
        $items = collect($errors->getBag($bag)->all())->unique()->map(fn ($m) => '<li>' . e($m) . '</li>')->implode('');

        return new \Illuminate\Support\HtmlString('<ul class="mb-5 space-y-1 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">' . $items . '</ul>');
    };

    // ----- Service lines for the form: listed services (tick + price) and "other" lines -----
    $priceList = collect($priceList)->values();
    $source = [];
    if ($mode !== null) {
        $source = $errors->hasBag($bag)
            ? (array) old('items', [])
            : ($mode === 'edit' ? $transaction->items->map(fn ($i) => ['name' => $i->service_name, 'price' => (string) $i->service_price])->all() : []);
    }
    $picked = [];
    $custom = [];
    foreach ($source as $row) {
        $name = trim((string) ($row['name'] ?? ''));
        $price = (string) ($row['price'] ?? '');
        if ($priceList->contains('name', $name)) {
            $picked[$name] = $price;
        } else {
            $custom[] = ['name' => $name, 'price' => $price];
        }
    }

    // One "other service" row. $idx is "__IDX__" in the template that JavaScript copies.
    $customRow = fn (string $idx, string $name, string $price) => new \Illuminate\Support\HtmlString(
        '<div data-row data-custom class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-3">'
        . '<input type="text" name="items[x' . $idx . '][name]" value="' . e($name) . '" maxlength="120" required placeholder="Service name" aria-label="Other service name" data-name class="' . $filterBase . ' min-w-0 flex-1 px-3 py-2">'
        . '<div class="relative w-36"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">₱</span>'
        . '<input type="number" name="items[x' . $idx . '][price]" value="' . e($price) . '" step="0.01" min="0" max="999999.99" required placeholder="0.00" aria-label="Price" data-price class="' . $filterBase . ' w-full py-2 pl-7 pr-3 text-right"></div>'
        . '<button type="button" data-remove class="text-xs font-bold uppercase tracking-wider text-slate-500 underline underline-offset-4 hover:text-slate-900">Remove</button>'
        . '</div>'
    );

    // Pending appointments (create form)
    $pendingById = collect($pending)->keyBy('id');
    $selectedId = $mode === 'create' ? (string) $val('appointment_id', $preselect ?? '') : '';
    $selectedAppt = $pendingById->get((int) $selectedId);

    if ($mode === 'edit') {
        $visitDate = $transaction->appointment->appointment_date->format('Y-m-d');
        $dateValue = $val('transaction_date', $transaction->transaction_date->format('Y-m-d'));
    } else {
        $visitDate = $selectedAppt['date'] ?? '';
        $dateValue = $val('transaction_date', $selectedAppt['date'] ?? $today);
    }

    $icons = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
    ];
@endphp

<x-layouts.staff title="Service Transactions">

    <section class="mx-auto max-w-6xl px-6 pb-12 pt-14">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <span class="inline-block size-2 border border-slate-500"></span>Financial records
                </p>
                <h1 class="mt-5 text-5xl font-extrabold tracking-tight">Service Transactions</h1>
                <p class="mt-2 max-w-2xl text-slate-500">Record the services rendered after a visit and the total to be paid at the clinic counter. Payments are not taken in this system.</p>
            </div>

            <a href="{{ route('staff.transactions', ['record' => 1]) }}" data-spa
                class="flex items-center gap-2 rounded-sm bg-slate-900 px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
                <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['plus'] !!}</svg>
                Record transaction
            </a>
        </div>

        <div id="tx-flash">
            @if (session('status'))
                <div class="mt-6 border border-slate-300 bg-slate-50 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
            @endif
            @if (session('warning'))
                <div class="mt-4 border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ session('warning') }}</div>
            @endif
        </div>

        {{-- Everything below is replaced in place when you search, open a transaction or save. --}}
        <div id="tx-main" class="transition-opacity">

            {{-- ============ Record / edit form (one form for both) ============ --}}
            @if ($mode)
                <div id="tx-form" @class(['mt-8 border border-slate-300 p-6 sm:p-8', 'hidden' => ! $openForm])>
                    <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <span class="inline-block size-2 border border-slate-500"></span>{{ $mode === 'edit' ? 'Edit transaction ' . $transaction->code : 'Record transaction' }}
                    </p>

                    @if ($mode === 'create' && $pendingCount === 0)
                        <div class="mt-6 border border-dashed border-slate-300 px-6 py-10 text-center">
                            <p class="font-bold">No completed appointments are waiting</p>
                            <p class="mt-1 text-sm text-slate-500">A transaction can only be recorded for an appointment marked Completed. Mark the visit as Completed on the Appointments page first.</p>
                            <a href="{{ route('staff.appointments') }}" class="mt-5 inline-block {{ $btnLine }}">Go to Appointments</a>
                        </div>
                    @else
                        <p class="mt-2 text-sm text-slate-500">
                            {{ $mode === 'edit' ? 'Change the services, prices or date. The total is worked out again when you save.' : 'Choose the completed appointment, tick the services rendered and set each price. The total updates as you go.' }}
                        </p>

                        <form data-tx-form method="POST" class="mt-6 space-y-8"
                            action="{{ $mode === 'edit' ? route('staff.transactions.update', $transaction) : route('staff.transactions.store') }}">
                            @csrf
                            @if ($mode === 'edit') @method('PUT') @endif

                            {{ $errorList() }}

                            <div class="grid gap-4 sm:grid-cols-[1fr_12rem]">
                                <div>
                                    @if ($mode === 'edit')
                                        @php $appt = $transaction->appointment; @endphp
                                        <p class="{{ $labelClass }}">Appointment</p>
                                        <p class="mt-1.5 rounded-sm border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                                            {{ $appt->appointment_date->format('M j, Y') }} · {{ $appt->time_label }} · {{ $appt->pet->pet_name }} · {{ $appt->pet->owner->full_name }}
                                        </p>
                                    @else
                                        <label for="tx-appointment" class="{{ $labelClass }}">Completed appointment <span class="font-medium normal-case tracking-normal text-slate-400">({{ $pendingCount }} waiting)</span></label>
                                        <select id="tx-appointment" name="appointment_id" required class="{{ $inputClass }}">
                                            <option value="">Choose an appointment…</option>
                                            @foreach ($pending as $a)
                                                <option value="{{ $a['id'] }}" data-date="{{ $a['date'] }}" data-purpose="{{ $a['purpose'] }}" @selected((string) $selectedId === (string) $a['id'])>{{ $a['label'] }}</option>
                                            @endforeach
                                        </select>
                                        @if ($pendingCount > $pending->count())
                                            <p class="mt-1.5 text-xs text-slate-500">Showing the newest {{ $pending->count() }} of {{ $pendingCount }}.</p>
                                        @endif
                                    @endif
                                    <p id="tx-purpose" @class(['mt-1.5 text-xs text-slate-500', 'hidden' => $mode === 'edit' || ! $selectedAppt])>
                                        Booked as: <span class="font-semibold" data-purpose-text>{{ $selectedAppt['purpose'] ?? '' }}</span>
                                    </p>
                                </div>
                                <div>
                                    <label for="tx-date" class="{{ $labelClass }}">Transaction date</label>
                                    <input id="tx-date" type="date" name="transaction_date" value="{{ $dateValue }}" min="{{ $visitDate }}" required class="{{ $inputClass }}">
                                </div>
                            </div>

                            <div>
                                <p class="{{ $labelClass }}">Services rendered</p>
                                <p class="mt-1 text-xs text-slate-500">Tick each service and check its price. The price you save stays on this record even if the clinic's prices change later.</p>

                                <div class="mt-3 border border-slate-200">
                                    @forelse ($priceList as $i => $service)
                                        @php
                                            $on = array_key_exists($service['name'], $picked);
                                            $shown = $on ? $picked[$service['name']] : '';
                                            $default = isset($service['price']) && $service['price'] !== null ? number_format((float) $service['price'], 2, '.', '') : '';
                                        @endphp
                                        <div data-row class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-3 last:border-b-0">
                                            <label class="flex min-w-0 flex-1 items-center gap-3 text-sm font-medium">
                                                <input type="checkbox" data-pick @checked($on) class="size-4 accent-slate-900">
                                                <span>{{ $service['name'] }}</span>
                                            </label>
                                            <input type="hidden" name="items[c{{ $i }}][name]" value="{{ $service['name'] }}" data-name @disabled(! $on)>
                                            <div class="relative w-36">
                                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">₱</span>
                                                <input type="number" name="items[c{{ $i }}][price]" value="{{ $shown }}" data-default="{{ $default }}"
                                                    step="0.01" min="0" max="999999.99" required placeholder="0.00" aria-label="Price for {{ $service['name'] }}" data-price @disabled(! $on)
                                                    class="{{ $filterBase }} w-full py-2 pl-7 pr-3 text-right disabled:bg-slate-100 disabled:text-slate-400">
                                            </div>
                                        </div>
                                    @empty
                                        <p class="px-4 py-4 text-sm text-slate-500">No services are listed in config/clinic.php yet. Use "Add other service" below.</p>
                                    @endforelse

                                    <div id="tx-custom">
                                        @foreach ($custom as $n => $row)
                                            {{ $customRow((string) $n, $row['name'], $row['price']) }}
                                        @endforeach
                                    </div>
                                </div>

                                <template id="tx-custom-tpl">{{ $customRow('__IDX__', '', '') }}</template>

                                <button type="button" data-add-custom class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold underline underline-offset-4 hover:text-slate-600">
                                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['plus'] !!}</svg>Add other service
                                </button>

                                <p id="tx-items-error" class="mt-3 hidden border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">Select at least one service.</p>
                            </div>

                            <div class="flex flex-wrap items-end justify-between gap-6 border-t border-slate-200 pt-6">
                                <div>
                                    <p class="{{ $labelClass }}">Total to pay at the counter</p>
                                    <p class="mt-1 text-4xl font-extrabold tracking-tight" id="tx-total" aria-live="polite">₱0.00</p>
                                    <p class="mt-1 text-xs text-slate-500"><span id="tx-count">0</span> services selected</p>
                                </div>
                                <div class="flex gap-3">
                                    <button type="submit" class="{{ $btnDark }}">{{ $mode === 'edit' ? 'Save changes' : 'Save transaction' }}</button>
                                    @if ($mode === 'edit')
                                        <a href="{{ route('staff.transactions', ['transaction' => $transaction->transaction_id]) }}" class="{{ $btnLine }}">Cancel</a>
                                    @else
                                        <button type="button" data-toggle="tx-form" class="{{ $btnLine }}">Cancel</button>
                                    @endif
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            @endif

            @if ($view === 'list')
                {{-- ============ LIST ============ --}}
                @if ($pendingCount > 0 && ! $openForm)
                    <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border border-slate-300 bg-slate-50 px-5 py-4 text-sm">
                        <p><span class="font-bold">{{ $pendingCount }}</span> completed {{ \Illuminate\Support\Str::plural('appointment', $pendingCount) }} still {{ $pendingCount === 1 ? 'has' : 'have' }} no transaction.</p>
                        <button type="button" data-toggle="tx-form" class="text-xs font-bold uppercase tracking-wider underline underline-offset-4 hover:text-slate-600">Record one now</button>
                    </div>
                @endif

                <form id="tx-filters" method="GET" action="{{ route('staff.transactions') }}" role="search" class="mt-8 grid gap-3 lg:grid-cols-[1fr_11rem_10rem_10rem]">
                    <div class="relative">
                        <svg viewBox="0 0 24 24" class="{{ $icon }} pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true">{!! $icons['search'] !!}</svg>
                        <input type="search" name="q" value="{{ $q }}" autocomplete="off" aria-label="Search by owner or pet"
                            placeholder="Search by owner or pet name…" class="{{ $filterBase }} w-full pl-10 pr-3">
                    </div>
                    <select name="staff" aria-label="Recorded by" class="{{ $filterBase }} px-3">
                        <option value="">All staff</option>
                        @foreach ($staffList as $s)
                            <option value="{{ $s->staff_id }}" @selected($staffFilter === (string) $s->staff_id)>{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="from" value="{{ $from }}" aria-label="From date" title="From date" class="{{ $filterBase }} px-3">
                    <input type="date" name="to" value="{{ $to }}" aria-label="To date" title="To date" class="{{ $filterBase }} px-3">
                </form>

                <div id="tx-results" class="mt-6 border border-slate-200 bg-white transition-opacity">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm text-slate-500">
                            {{ $transactions->total() }} {{ \Illuminate\Support\Str::plural('transaction', $transactions->total()) }}{{ $filtersActive ? ' match your filters' : ' recorded' }}
                        </p>
                        <p class="flex items-baseline gap-3">
                            <span class="{{ $labelClass }}">{{ $filtersActive ? 'Total for this selection' : 'Total recorded' }}</span>
                            <span class="text-2xl font-extrabold tracking-tight">{{ $money($sum) }}</span>
                        </p>
                    </div>

                    @if ($transactions->isEmpty())
                        <div class="px-6 py-14 text-center">
                            <p class="font-bold">{{ $filtersActive ? 'No transactions match your filters' : 'No transactions yet' }}</p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $filtersActive ? 'Try a different name or date range, or clear the filters.' : 'Use "Record transaction" after an appointment is marked Completed.' }}
                            </p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[52rem] text-left text-sm">
                                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-5 py-4">Date</th>
                                        <th class="px-3 py-4">Owner</th>
                                        <th class="px-3 py-4">Pet</th>
                                        <th class="px-3 py-4">Services</th>
                                        <th class="px-3 py-4 text-right">Total</th>
                                        <th class="px-3 py-4">Recorded by</th>
                                        <th class="px-5 py-4 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 border-t border-slate-200">
                                    @foreach ($transactions as $t)
                                        @php $pet = $t->appointment->pet; @endphp
                                        <tr class="hover:bg-slate-50">
                                            <td class="whitespace-nowrap px-5 py-4">
                                                <p class="font-medium">{{ $t->transaction_date->format('M j, Y') }}</p>
                                                <p class="text-xs text-slate-500">{{ $t->code }}</p>
                                            </td>
                                            <td class="px-3 py-4 font-medium">{{ $pet->owner->full_name }}</td>
                                            <td class="px-3 py-4">
                                                <p>{{ $pet->pet_name }}</p>
                                                <p class="text-xs text-slate-500">{{ $pet->breed ?: $pet->species }}</p>
                                            </td>
                                            <td class="max-w-xs px-3 py-4 text-slate-600">{{ $t->services_label }}</td>
                                            <td class="whitespace-nowrap px-3 py-4 text-right font-bold">{{ $money($t->total_amount) }}</td>
                                            <td class="px-3 py-4">{{ $t->staff?->full_name ?? 'Removed staff' }}</td>
                                            <td class="px-5 py-4 text-right">
                                                <a href="{{ route('staff.transactions', ['transaction' => $t->transaction_id]) }}" class="inline-block rounded-sm border border-slate-900 px-4 py-2 text-xs font-bold uppercase tracking-wider hover:bg-slate-100">View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 text-sm text-slate-500">
                        <p>
                            @if ($transactions->total())
                                Showing {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} of {{ $transactions->total() }}
                            @else
                                Showing 0 transactions
                            @endif
                        </p>
                        @if ($transactions->hasPages())
                            <div class="flex items-center gap-5 text-xs font-bold uppercase tracking-wider text-slate-900">
                                @if ($transactions->previousPageUrl())
                                    <a data-results href="{{ $transactions->previousPageUrl() }}" class="underline underline-offset-4">Previous</a>
                                @endif
                                <span class="font-medium normal-case tracking-normal text-slate-500">Page {{ $transactions->currentPage() }} of {{ $transactions->lastPage() }}</span>
                                @if ($transactions->nextPageUrl())
                                    <a data-results href="{{ $transactions->nextPageUrl() }}" class="underline underline-offset-4">Next</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @else
                {{-- ============ DETAIL ============ --}}
                @php
                    $appt = $transaction->appointment;
                    $pet = $appt->pet;
                @endphp

                <div class="mt-8">
                    <a href="{{ route('staff.transactions') }}" class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-slate-900">
                        <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['chevron-left'] !!}</svg>Back to transactions
                    </a>

                    <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <span class="inline-block size-2 border border-slate-500"></span>Transaction {{ $transaction->code }}
                            </p>
                            <h2 class="mt-3 text-4xl font-extrabold tracking-tight">{{ $pet->pet_name }} · {{ $money($transaction->total_amount) }}</h2>
                            <p class="mt-2 text-slate-500">To be paid in person at the clinic counter.</p>
                        </div>

                        @if ($canChange && ! $edit)
                            <div class="flex gap-3">
                                <a href="{{ route('staff.transactions', ['transaction' => $transaction->transaction_id, 'edit' => 1]) }}" class="{{ $btnLine }}">Edit</a>
                                <form method="POST" action="{{ route('staff.transactions.destroy', $transaction) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" data-confirm="Delete transaction {{ $transaction->code }}? This cannot be undone." class="rounded-sm border border-red-300 px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-red-700 hover:bg-red-50">Delete</button>
                                </form>
                            </div>
                        @endif
                    </div>

                    @unless ($canChange)
                        <p class="mt-4 border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">Only the veterinarian or the staff member who recorded this transaction can edit or delete it.</p>
                    @endunless

                    <div class="mt-8 grid items-start gap-6 xl:grid-cols-2">
                        <div class="border border-slate-200 p-6 sm:p-7">
                            <h3 class="text-xl font-bold">Visit</h3>
                            <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-5">
                                <div>
                                    <dt class="{{ $labelClass }}">Transaction date</dt>
                                    <dd class="mt-1 text-sm font-semibold">{{ $transaction->transaction_date->format('M j, Y') }}</dd>
                                </div>
                                <div>
                                    <dt class="{{ $labelClass }}">Appointment</dt>
                                    <dd class="mt-1 text-sm font-semibold">{{ $appt->appointment_date->format('M j, Y') }} · {{ $appt->time_label }}</dd>
                                </div>
                                <div>
                                    <dt class="{{ $labelClass }}">Booked as</dt>
                                    <dd class="mt-1 text-sm font-semibold">{{ $appt->purpose }}</dd>
                                </div>
                                <div>
                                    <dt class="{{ $labelClass }}">Pet</dt>
                                    <dd class="mt-1 text-sm font-semibold">
                                        <a href="{{ route('staff.patients', ['patient' => $pet->pet_id]) }}" class="underline underline-offset-4 hover:text-slate-600">{{ $pet->pet_name }}</a>
                                        <span class="font-normal text-slate-500">({{ $pet->breed ?: $pet->species }})</span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="{{ $labelClass }}">Owner</dt>
                                    <dd class="mt-1 text-sm font-semibold">{{ $pet->owner->full_name }}</dd>
                                    <dd class="text-xs text-slate-500">{{ $pet->owner->contact_number }}</dd>
                                </div>
                                <div>
                                    <dt class="{{ $labelClass }}">Recorded by</dt>
                                    <dd class="mt-1 text-sm font-semibold">{{ $transaction->staff?->full_name ?? 'Removed staff' }}</dd>
                                    <dd class="text-xs text-slate-500">{{ $transaction->created_at->format('M j, Y g:i A') }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="border border-slate-200 p-6 sm:p-7">
                            <h3 class="text-xl font-bold">Services rendered</h3>
                            <table class="mt-6 w-full text-left text-sm">
                                <thead class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="pb-3">Service</th>
                                        <th class="pb-3 text-right">Price</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 border-t border-slate-200">
                                    @foreach ($transaction->items as $item)
                                        <tr>
                                            <td class="py-3">{{ $item->service_name }}</td>
                                            <td class="py-3 text-right">{{ $money($item->service_price) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t-2 border-slate-900">
                                    <tr>
                                        <th class="pt-4 text-sm font-bold uppercase tracking-wider">Total</th>
                                        <td class="pt-4 text-right text-xl font-extrabold">{{ $money($transaction->total_amount) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <div id="tx-toast" class="pointer-events-none fixed bottom-6 right-6 z-50 w-80 max-w-[calc(100vw-3rem)] space-y-2" aria-live="polite"></div>

    <script>
        (function () {
            var PATH = @json($path);
            var loads = {};
            var busy = false;
            var controller = null;
            var typingTimer = null;
            var customCounter = 100;

            // ---------- Show / hide the record form ----------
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
                    var first = panel.querySelector('select, input:not([type=hidden])');
                    if (first && first.offsetParent !== null) first.focus({ preventScroll: true });
                    panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                }
            });

            // ---------- Messages ----------
            function toast(text, kind) {
                var box = document.getElementById('tx-toast');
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
                        if (res.status === 403) throw new Error('forbidden');
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.text().then(function (html) { return { html: html, url: res.url }; });
                    })
                    .then(function (result) {
                        if (!result) return;

                        var doc = new DOMParser().parseFromString(result.html, 'text/html');
                        if (!doc.getElementById('tx-main')) throw new Error('Unexpected response');

                        // Flash messages become a toast, so they are seen wherever you are on the page.
                        document.getElementById('tx-flash').innerHTML = '';
                        doc.querySelectorAll('#tx-flash [role]').forEach(function (n) {
                            toast(n.textContent.trim(), n.getAttribute('role'));
                        });

                        swap(doc, ids);
                        initAll();
                        syncToggles();

                        if (mode === 'push' && result.url !== window.location.href) history.pushState(null, '', result.url);
                        if (mode === 'replace' && result.url !== window.location.href) history.replaceState(null, '', result.url);

                        if (mode && target === 'tx-main') {
                            var err = document.querySelector('#tx-main ul.border-red-200');
                            var main = document.getElementById('tx-main');
                            if (err) err.scrollIntoView({ block: 'center', behavior: 'smooth' });
                            else if (main && main.getBoundingClientRect().top < 0) main.scrollIntoView({ block: 'start', behavior: 'smooth' });
                        }
                    })
                    .catch(function (err) {
                        if (err.name === 'AbortError') return;
                        if (err.message === 'forbidden') { toast('You are not allowed to do that.', 'alert'); return; }
                        if (isGet) { window.location.href = url; return; } // fall back to a normal page load
                        toast('Something went wrong. Reload the page and try again.', 'alert');
                    })
                    .finally(function () {
                        setLoading(target, false);
                        if (!isGet) busy = false;
                    });
            }

            // Links: Record transaction, View, Back, Edit, pagination
            document.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

                var link = e.target.closest('a[href]');
                if (!link || (!link.closest('#tx-main') && !link.hasAttribute('data-spa'))) return;
                if (link.target && link.target !== '_self') return;

                var target = new URL(link.href, window.location.href);
                if (target.origin !== window.location.origin || target.pathname !== PATH) return;

                e.preventDefault();
                go(target.href, null, link.hasAttribute('data-results') ? ['tx-results'] : ['tx-main'], 'push');
            });

            // Search and filters: only the results card is replaced, so typing never loses focus
            function runFilters(mode) {
                var form = document.getElementById('tx-filters');
                if (!form) return;
                var params = new URLSearchParams();
                new FormData(form).forEach(function (v, k) {
                    v = String(v).trim();
                    if (v !== '') params.set(k, v);
                });
                var qs = params.toString();
                go(PATH + (qs ? '?' + qs : ''), null, ['tx-results'], mode);
            }

            document.addEventListener('input', function (e) {
                if (!e.target.matches('#tx-filters input[name=q]')) return;
                clearTimeout(typingTimer);
                typingTimer = setTimeout(function () { runFilters('replace'); }, 300);
            });
            document.addEventListener('change', function (e) {
                if (e.target.matches('#tx-filters select, #tx-filters input[type=date]')) runFilters('push');
            });

            // Forms: record, edit, delete. They post to Laravel as usual.
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.closest('#tx-main')) return;

                var message = e.submitter && e.submitter.dataset.confirm;
                if (message && !window.confirm(message)) {
                    e.preventDefault();
                    return;
                }

                e.preventDefault();

                if (form.id === 'tx-filters') {
                    clearTimeout(typingTimer);
                    runFilters('push');
                    return;
                }

                if (form.hasAttribute('data-tx-form') && !hasServices(form)) {
                    document.getElementById('tx-items-error').classList.remove('hidden');
                    return;
                }

                go(form.action, { method: 'POST', body: new FormData(form) }, ['tx-main'], 'push');
            });

            // Browser back / forward
            window.addEventListener('popstate', function () {
                go(window.location.href, null, ['tx-main'], false);
            });

            // ---------- The record / edit form ----------
            function hasServices(form) {
                return Array.prototype.some.call(form.querySelectorAll('[data-row]'), function (row) {
                    var pick = row.querySelector('[data-pick]');
                    return pick ? pick.checked : true;
                });
            }

            function initForm() {
                var form = document.querySelector('[data-tx-form]');
                if (!form || form.dataset.bound) return;
                form.dataset.bound = '1';

                var totalEl = document.getElementById('tx-total');
                var countEl = document.getElementById('tx-count');
                var errorEl = document.getElementById('tx-items-error');

                // The total shown here is only a preview; the server works it out again when saving.
                function recalc() {
                    var cents = 0;
                    var count = 0;
                    form.querySelectorAll('[data-row]').forEach(function (row) {
                        var pick = row.querySelector('[data-pick]');
                        if (pick && !pick.checked) return;
                        count++;
                        var v = parseFloat(row.querySelector('[data-price]').value);
                        if (isFinite(v) && v > 0) cents += Math.round(v * 100);
                    });
                    totalEl.textContent = '₱' + (cents / 100).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    countEl.textContent = count;
                    if (count > 0) errorEl.classList.add('hidden');
                }

                form.addEventListener('change', function (e) {
                    if (e.target.matches('[data-pick]')) {
                        var row = e.target.closest('[data-row]');
                        var on = e.target.checked;
                        row.querySelectorAll('[data-name], [data-price]').forEach(function (el) { el.disabled = !on; });
                        var price = row.querySelector('[data-price]');
                        if (on) {
                            if (price.value === '' && price.dataset.default) price.value = price.dataset.default;
                            price.focus();
                        }
                    }
                    recalc();
                });
                form.addEventListener('input', recalc);

                // "Add other service" rows
                form.addEventListener('click', function (e) {
                    if (e.target.closest('[data-add-custom]')) {
                        var tpl = document.getElementById('tx-custom-tpl');
                        var wrap = document.createElement('div');
                        wrap.innerHTML = tpl.innerHTML.replace(/__IDX__/g, String(customCounter++));
                        var row = wrap.firstElementChild;
                        document.getElementById('tx-custom').appendChild(row);
                        row.querySelector('[data-name]').focus();
                        recalc();
                    }
                    var remove = e.target.closest('[data-remove]');
                    if (remove) {
                        remove.closest('[data-row]').remove();
                        recalc();
                    }
                });

                // Choosing an appointment: show what was booked, and start the date at the visit date
                var select = document.getElementById('tx-appointment');
                var date = document.getElementById('tx-date');
                if (select && date) {
                    var purpose = document.getElementById('tx-purpose');
                    var dateTouched = false;
                    date.addEventListener('input', function () { dateTouched = true; });
                    select.addEventListener('change', function () {
                        var opt = select.options[select.selectedIndex];
                        var visit = opt && opt.dataset.date ? opt.dataset.date : '';
                        purpose.classList.toggle('hidden', !visit);
                        purpose.querySelector('[data-purpose-text]').textContent = opt && opt.dataset.purpose ? opt.dataset.purpose : '';
                        date.min = visit;
                        if (visit && (!dateTouched || date.value < visit)) date.value = visit;
                    });
                }

                recalc();
            }

            function initAll() {
                initForm();
            }

            initAll();
        })();
    </script>
</x-layouts.staff>
