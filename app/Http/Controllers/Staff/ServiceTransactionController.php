<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ServiceTransaction;
use App\Models\Staff;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Staff > Service Transactions. The clinic does not take payments here: this only records the services
 * rendered and the total that is paid in person at the counter.
 */
class ServiceTransactionController extends Controller
{
    private const PER_PAGE = 10;

    /** At most this many "waiting to be recorded" appointments are listed in the picker (newest first). */
    private const PENDING_LIMIT = 200;

    /**
     * The one Service Transactions page:
     *   list (default): ?q= &staff= &from= &to= &page=   (+ ?record=1 or ?appointment=ID opens the record form)
     *   detail:         ?transaction=ID                   (+ &edit=1 shows the edit form)
     */
    public function index(Request $request): View
    {
        $staff = auth('staff')->user();
        $id = ctype_digit((string) $request->query('transaction')) ? (int) $request->query('transaction') : null;

        $transaction = $id
            ? ServiceTransaction::with(['items', 'staff', 'appointment.pet.owner'])->find($id)
            : null;

        $canChange = $transaction?->canBeChangedBy($staff) ?? false;
        $edit = $transaction && $canChange && $request->boolean('edit');

        $transactions = null;
        $sum = '0.00';
        $pending = collect();
        $pendingCount = 0;

        if (! $transaction) {
            $base = $this->filtered($request);
            $sum = (string) (clone $base)->sum('total_amount');

            $transactions = $base
                ->with(['items', 'staff', 'appointment.pet.owner'])
                ->orderByDesc('transaction_date')
                ->orderByDesc('transaction_id')
                ->paginate(self::PER_PAGE)
                ->withQueryString();

            // Completed appointments that still have no transaction.
            $waiting = Appointment::query()
                ->where('status', 'Completed')
                ->whereDoesntHave('transaction');

            $pendingCount = (clone $waiting)->count();

            $pending = $waiting
                ->with('pet.owner')
                ->orderByDesc('appointment_date')
                ->orderByDesc('appointment_time')
                ->limit(self::PENDING_LIMIT)
                ->get()
                ->map(function (Appointment $a) {
                    $pet = $a->pet;

                    return [
                        'id' => $a->appointment_id,
                        'date' => $a->appointment_date->format('Y-m-d'),
                        'purpose' => $a->purpose,
                        'label' => $a->appointment_date->format('M j, Y') . ' · ' . $a->time_label . ' · '
                            . $pet->pet_name . ' (' . ($pet->breed ?: $pet->species) . ') · ' . $pet->owner->full_name,
                    ];
                })
                ->values();
        }

        return view('staff.transactions', [
            'transaction' => $transaction,
            'canChange' => $canChange,
            'edit' => $edit,
            'transactions' => $transactions,
            'sum' => $sum,
            'pending' => $pending,
            'pendingCount' => $pendingCount,
            'preselect' => ctype_digit((string) $request->query('appointment')) ? (int) $request->query('appointment') : null,
            'q' => trim((string) $request->query('q')),
            'staffFilter' => ctype_digit((string) $request->query('staff')) ? (string) $request->query('staff') : '',
            'from' => $this->dateParam($request, 'from'),
            'to' => $this->dateParam($request, 'to'),
            'staffList' => Staff::orderBy('full_name')->get(['staff_id', 'full_name']),
            'priceList' => config('clinic.price_list', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('tx_create', [
            'appointment_id' => [
                'required',
                Rule::exists('appointments', 'appointment_id')->where('status', 'Completed'),
                Rule::unique('service_transactions', 'appointment_id'),
            ],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            ...$this->itemRules(),
        ], $this->messages());

        $appointment = Appointment::findOrFail($data['appointment_id']);
        $this->assertDateAllowed($data['transaction_date'], $appointment, 'tx_create');

        $lines = $this->lines($data['items']);

        // The total is always worked out here from the lines; nothing the browser calculated is trusted.
        $transaction = DB::transaction(function () use ($appointment, $data, $lines) {
            $created = ServiceTransaction::create([
                'appointment_id' => $appointment->appointment_id,
                'staff_id' => auth('staff')->id(),
                'transaction_date' => $data['transaction_date'],
                'total_amount' => $this->totalOf($lines),
            ]);
            $created->items()->createMany($lines);

            return $created;
        });

        return redirect($this->detailUrl($transaction))->with('status', 'Transaction ' . $transaction->code . ' saved. Total ₱' . number_format((float) $transaction->total_amount, 2) . ', to be paid at the counter.');
    }

    public function update(Request $request, ServiceTransaction $transaction): RedirectResponse
    {
        $this->authorizeChange($transaction);

        $data = $request->validateWithBag('tx_edit', [
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            ...$this->itemRules(),
        ], $this->messages());

        $this->assertDateAllowed($data['transaction_date'], $transaction->appointment, 'tx_edit');

        $lines = $this->lines($data['items']);

        DB::transaction(function () use ($transaction, $data, $lines) {
            $transaction->update([
                'transaction_date' => $data['transaction_date'],
                'total_amount' => $this->totalOf($lines),
            ]);
            $transaction->items()->delete();
            $transaction->items()->createMany($lines);
        });

        return redirect($this->detailUrl($transaction))->with('status', 'Transaction ' . $transaction->code . ' updated.');
    }

    public function destroy(ServiceTransaction $transaction): RedirectResponse
    {
        $this->authorizeChange($transaction);

        $code = $transaction->code;
        $transaction->delete(); // items go with it (cascade)

        return redirect()->route('staff.transactions')->with('status', 'Transaction ' . $code . ' deleted. The appointment can be recorded again.');
    }

    // ------------------------------------------------------------------

    private function authorizeChange(ServiceTransaction $transaction): void
    {
        abort_unless($transaction->canBeChangedBy(auth('staff')->user()), 403);
    }

    private function detailUrl(ServiceTransaction $transaction): string
    {
        return route('staff.transactions', ['transaction' => $transaction->transaction_id]);
    }

    /** The transaction date cannot be before the visit, or later than today (unless the visit itself is in the future). */
    private function assertDateAllowed(string $date, Appointment $appointment, string $bag): void
    {
        $visit = $appointment->appointment_date->toDateString();
        $latest = max(today()->toDateString(), $visit);

        if ($date < $visit) {
            throw ValidationException::withMessages([
                'transaction_date' => 'The transaction date cannot be before the appointment date.',
            ])->errorBag($bag);
        }

        if ($date > $latest) {
            throw ValidationException::withMessages([
                'transaction_date' => 'The transaction date cannot be in the future.',
            ])->errorBag($bag);
        }
    }

    private function itemRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.name' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            // Max keeps any 20-line total inside DECIMAL(10,2).
            'items.*.price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
        ];
    }

    private function messages(): array
    {
        return [
            'appointment_id.required' => 'Choose the appointment.',
            'appointment_id.exists' => 'Only an appointment marked Completed can be recorded.',
            'appointment_id.unique' => 'This appointment already has a transaction.',
            'transaction_date.required' => 'Enter the transaction date.',
            'transaction_date.date_format' => 'Enter a valid transaction date.',
            'items.required' => 'Select at least one service.',
            'items.min' => 'Select at least one service.',
            'items.max' => 'A transaction can have at most 20 services.',
            'items.*.name.required' => 'Every service needs a name.',
            'items.*.name.max' => 'A service name can have at most 120 characters.',
            'items.*.name.distinct' => 'The same service is listed twice.',
            'items.*.price.required' => 'Enter a price for every selected service.',
            'items.*.price.numeric' => 'Prices must be numbers.',
            'items.*.price.decimal' => 'Prices can have at most 2 decimal places.',
            'items.*.price.min' => 'A price cannot be negative.',
            'items.*.price.max' => 'A single price cannot be more than ₱999,999.99.',
        ];
    }

    /** Validated form lines -> rows for service_transaction_items. */
    private function lines(array $items): array
    {
        return collect($items)
            ->map(fn (array $item) => [
                'service_name' => trim($item['name']),
                'service_price' => number_format((float) $item['price'], 2, '.', ''),
            ])
            ->values()
            ->all();
    }

    /** Sum in whole centavos, so there is no floating-point drift. */
    private function totalOf(array $lines): string
    {
        $cents = array_sum(array_map(fn (array $l) => (int) round((float) $l['service_price'] * 100), $lines));

        return number_format($cents / 100, 2, '.', '');
    }

    /** Search by owner or pet name, filter by staff and by date range. */
    private function filtered(Request $request): Builder
    {
        $q = trim((string) $request->query('q'));
        $staffId = (string) $request->query('staff');
        $from = $this->dateParam($request, 'from');
        $to = $this->dateParam($request, 'to');

        return ServiceTransaction::query()
            ->when($q !== '', function (Builder $query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';

                $query->whereHas('appointment.pet', function (Builder $pet) use ($like) {
                    $pet->where(function (Builder $w) use ($like) {
                        $w->where('pet_name', 'like', $like)
                            ->orWhereHas('owner', fn (Builder $o) => $o->where('full_name', 'like', $like));
                    });
                });
            })
            ->when(ctype_digit($staffId), fn (Builder $query) => $query->where('staff_id', (int) $staffId))
            ->when($from !== '', fn (Builder $query) => $query->where('transaction_date', '>=', $from))
            ->when($to !== '', fn (Builder $query) => $query->where('transaction_date', '<=', $to));
    }

    /** A Y-m-d query value, or '' if missing or not a real date. */
    private function dateParam(Request $request, string $key): string
    {
        $value = (string) $request->query($key);
        $date = \DateTime::createFromFormat('!Y-m-d', $value);

        return ($date && $date->format('Y-m-d') === $value) ? $value : '';
    }
}
