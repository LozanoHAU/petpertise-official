@php
    $label = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';
    $pet = $appointment->pet;
@endphp

<x-layouts.app title="Appointment Confirmed">
    <section class="bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto max-w-2xl px-6 py-16">
            <p class="{{ $label }}">Appointment confirmed</p>
            <h1 class="text-brand-dark mt-2 text-4xl font-extrabold tracking-tight">You're all set, {{ \Illuminate\Support\Str::of($owner->full_name)->explode(' ')->first() }}!</h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                Your booking is confirmed. We've sent the details to {{ $owner->email }} and to {{ $owner->contact_number }}, and we'll send a reminder before your visit.
            </p>

            <div class="mt-8 border border-slate-300 bg-white p-6">
                <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                    <div class="sm:col-span-2"><dt class="{{ $label }}">Service</dt><dd class="mt-1 text-sm font-semibold">{{ $appointment->purpose }}</dd></div>
                    <div><dt class="{{ $label }}">Date</dt><dd class="mt-1 text-sm font-semibold">{{ $appointment->date_label }}</dd></div>
                    <div><dt class="{{ $label }}">Time</dt><dd class="mt-1 text-sm font-semibold">{{ $appointment->time_label }}</dd></div>
                    <div><dt class="{{ $label }}">Pet</dt><dd class="mt-1 text-sm font-semibold">{{ $pet->pet_name }} · {{ $pet->species }}</dd></div>
                    <div><dt class="{{ $label }}">Status</dt><dd class="mt-1"><span class="rounded-full border border-brand bg-brand px-3 py-0.5 text-[11px] font-bold text-white">{{ $appointment->status }}</span></dd></div>
                    <div class="sm:col-span-2"><dt class="{{ $label }}">Location</dt><dd class="mt-1 text-sm">{{ config('clinic.name') }}, {{ config('clinic.address') }}</dd></div>
                    @if (! empty($appointment->symptoms) || $appointment->symptom_notes)
                        <div class="sm:col-span-2">
                            <dt class="{{ $label }}">Symptoms you reported</dt>
                            <dd class="mt-1 text-sm">{{ ! empty($appointment->symptoms) ? implode(', ', $appointment->symptoms) : '—' }}</dd>
                            @if ($appointment->symptom_notes)
                                <dd class="mt-1 text-sm text-slate-600">Notes: {{ $appointment->symptom_notes }}</dd>
                            @endif
                        </div>
                    @endif
                </dl>
            </div>

            <div class="mt-6 border border-slate-300 bg-white p-5 text-sm leading-relaxed text-slate-600">
                <strong class="text-slate-900">Changes &amp; cancellations.</strong>
                Please call the clinic at least {{ config('clinic.cancellation_hours') }} hours before your appointment on
                <a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold text-slate-900">{{ config('clinic.phone') }}</a>.
                Our staff will update your booking for you. Please arrive 10 minutes early.
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('pets.index', ['pet' => $pet->pet_id]) }}" class="rounded-md bg-brand px-8 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark">Go to My Pets</a>
                <a href="{{ route('services') }}" class="rounded-md border border-brand px-8 py-4 text-xs font-bold uppercase tracking-wider hover:bg-white">Back to Services</a>
            </div>
        </div>
    </section>
</x-layouts.app>
