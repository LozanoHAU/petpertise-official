@php
    $owner = $pet->owner;
    $count = $vaccinations->count();
@endphp
<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;padding:28px;">
        <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#64748b;">Petpertise &middot; {{ config('clinic.name') }}</p>

        <h1 style="margin:12px 0 4px;font-size:22px;">{{ $pet->pet_name }}'s vaccination needs attention</h1>
        <p style="margin:0 0 20px;font-size:14px;color:#475569;">
            Hi {{ $owner->full_name }}, {{ $pet->pet_name }} has {{ $count }} {{ $count === 1 ? 'vaccine that is' : 'vaccines that are' }} overdue or coming due soon.
        </p>

        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #cbd5e1;color:#64748b;font-size:12px;text-transform:uppercase;">Vaccine</td>
                <td style="padding:8px 0;border-bottom:1px solid #cbd5e1;color:#64748b;font-size:12px;text-transform:uppercase;">Next due</td>
                <td style="padding:8px 0;border-bottom:1px solid #cbd5e1;color:#64748b;font-size:12px;text-transform:uppercase;">Status</td>
            </tr>
            @foreach ($vaccinations as $v)
                <tr>
                    <td style="padding:10px 0;font-weight:bold;">{{ $v->vaccine_name }}</td>
                    <td style="padding:10px 0;">{{ $v->next_due_date->format('M j, Y') }}</td>
                    <td style="padding:10px 0;{{ $v->due_status === 'overdue' ? 'font-weight:bold;' : '' }}">{{ $v->status_label }}</td>
                </tr>
            @endforeach
        </table>

        <div style="margin-top:20px;padding:14px;background:#f8fafc;border:1px solid #cbd5e1;font-size:13px;line-height:1.5;">
            <strong>Book {{ $pet->pet_name }}'s vaccination</strong><br>
            Book online at <a href="{{ route('services') }}" style="color:#0f172a;">{{ route('services') }}</a>
            or call us at <strong>{{ config('clinic.phone') }}</strong>.
        </div>

        <p style="margin:20px 0 0;font-size:12px;color:#64748b;">{{ config('clinic.address') }}. {{ config('clinic.hours_label') }}.</p>
    </div>
</body>
</html>
