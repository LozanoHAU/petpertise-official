<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;line-height:1.5;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;padding:28px;">
        <p style="margin:0 0 4px;font-size:11px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#64748b;">{{ config('clinic.name') }}</p>

        <p style="margin:16px 0 0;">Hello {{ $ownerName }},</p>

        <p style="margin:12px 0 0;">
            @switch ($type)
                @case ('signed_up')
                    {{ implode(', ', $pets) }} {{ count($pets) === 1 ? 'is' : 'are' }} signed up for the event below. Your place is confirmed.
                    @break
                @case ('owner_cancelled')
                    Your sign-up for {{ implode(', ', $pets) }} was cancelled and the {{ count($pets) === 1 ? 'place was' : 'places were' }} released.
                    @break
                @case ('removed')
                    The clinic removed {{ implode(', ', $pets) }} from the event below. If you have questions, please call us.
                    @break
                @case ('changed')
                    The details of an event you signed up for ({{ implode(', ', $pets) }}) have changed. Please check the new details below. If they no longer suit you, you can cancel your sign-up on the event page or call us.
                    @break
                @case ('cancelled')
                    The event below was cancelled by the clinic, so your sign-up for {{ implode(', ', $pets) }} is closed. We are sorry for the inconvenience.
                    @break
            @endswitch
        </p>

        <table style="margin-top:20px;width:100%;border-collapse:collapse;font-size:14px;">
            <tr>
                <td style="padding:8px 0;border-top:1px solid #e2e8f0;color:#64748b;width:90px;">Event</td>
                <td style="padding:8px 0;border-top:1px solid #e2e8f0;font-weight:bold;">{{ $event->title }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;border-top:1px solid #e2e8f0;color:#64748b;">Date</td>
                <td style="padding:8px 0;border-top:1px solid #e2e8f0;">{{ $event->date_label }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;border-top:1px solid #e2e8f0;color:#64748b;">Time</td>
                <td style="padding:8px 0;border-top:1px solid #e2e8f0;">{{ $event->time_label }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;color:#64748b;">Location</td>
                <td style="padding:8px 0;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;">{{ $event->location }}</td>
            </tr>
        </table>

        @if ($type === 'changed' && count($changes) > 0)
            <p style="margin:20px 0 6px;font-weight:bold;">What changed</p>
            <ul style="margin:0;padding-left:20px;font-size:14px;">
                @foreach ($changes as $change)
                    <li>{{ $change['label'] }}: {{ $change['was'] }} &rarr; <strong>{{ $change['now'] }}</strong></li>
                @endforeach
            </ul>
        @endif

        <p style="margin:24px 0 0;font-size:14px;">Questions? Call {{ config('clinic.phone') }}.</p>
    </div>
</body>
</html>
