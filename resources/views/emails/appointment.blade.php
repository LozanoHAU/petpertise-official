@php
    $pet = $appointment->pet;
    $owner = $pet->owner;

    [$heading, $intro] = match ($type) {
        'reminder' => ['Your appointment is coming up', 'this is a reminder of your visit.'],
        'rescheduled' => ['Your appointment was rescheduled', 'the clinic moved your visit to a new time. Your new details are below.'],
        'cancelled' => ['Your appointment was cancelled', 'the clinic had to cancel the visit below.'],
        default => ['Your appointment is confirmed', 'we have booked your visit.'],
    };
@endphp
<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;padding:28px;">
        <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#64748b;">Petpertise &middot; {{ config('clinic.name') }}</p>

        <h1 style="margin:12px 0 4px;font-size:22px;">{{ $heading }}</h1>
        <p style="margin:0 0 20px;font-size:14px;color:#475569;">Hi {{ $owner->full_name }}, {{ $intro }}</p>

        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr><td style="padding:8px 0;color:#64748b;width:110px;">Service</td><td style="padding:8px 0;font-weight:bold;">{{ $appointment->purpose }}</td></tr>
            <tr><td style="padding:8px 0;color:#64748b;">Date</td><td style="padding:8px 0;font-weight:bold;">{{ $appointment->date_label }}</td></tr>
            <tr><td style="padding:8px 0;color:#64748b;">Time</td><td style="padding:8px 0;font-weight:bold;">{{ $appointment->time_label }}</td></tr>
            @if ($type === 'rescheduled' && $previous)
                <tr><td style="padding:8px 0;color:#64748b;">Previously</td><td style="padding:8px 0;color:#64748b;text-decoration:line-through;">{{ $previous }}</td></tr>
            @endif
            <tr><td style="padding:8px 0;color:#64748b;">Pet</td><td style="padding:8px 0;font-weight:bold;">{{ $pet->pet_name }} ({{ $pet->species }})</td></tr>
            @if ($type !== 'cancelled')
                <tr><td style="padding:8px 0;color:#64748b;">Location</td><td style="padding:8px 0;">{{ config('clinic.address') }}</td></tr>
            @endif
        </table>

        <div style="margin-top:20px;padding:14px;background:#f8fafc;border:1px solid #cbd5e1;font-size:13px;line-height:1.5;">
            @if ($type === 'cancelled')
                <strong>Need a new time?</strong><br>
                You can book again online at <a href="{{ route('services') }}" style="color:#0f172a;">{{ route('services') }}</a>
                or call us at <strong>{{ config('clinic.phone') }}</strong>. We are sorry for the inconvenience.
            @else
                <strong>Changes or cancellations</strong><br>
                Please call us at least {{ config('clinic.cancellation_hours') }} hours before your appointment:
                <strong>{{ config('clinic.phone') }}</strong>. Our staff will update your booking for you.
            @endif
        </div>

        @if ($type !== 'cancelled')
            <p style="margin:20px 0 0;font-size:12px;color:#64748b;">Please arrive 10 minutes early. {{ config('clinic.hours_label') }}.</p>
        @endif
    </div>
</body>
</html>
