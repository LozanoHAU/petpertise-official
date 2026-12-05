<?php

namespace App\Support;

use App\Mail\AppointmentMail;
use App\Models\Appointment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emails and texts the owner when STAFF change an appointment.
 * $type: 'confirmation' (walk-in created by staff), 'rescheduled' or 'cancelled'.
 * A mail or SMS failure is logged and never undoes the change.
 */
class AppointmentNotifier
{
    public static function send(Appointment $appointment, string $type, ?string $previous = null): void
    {
        $appointment->loadMissing('pet.owner');
        $owner = $appointment->pet->owner;

        try {
            Mail::to($owner->email)->send(new AppointmentMail($appointment, $type, $previous));
        } catch (\Throwable $e) {
            Log::error("Appointment {$type} email failed: " . $e->getMessage());
        }

        SmsSender::send($owner->contact_number, self::sms($appointment, $type, $previous));
    }

    private static function sms(Appointment $appointment, string $type, ?string $previous): string
    {
        $pet = $appointment->pet->pet_name;
        $when = $appointment->starts_at->format('M j') . ' at ' . $appointment->time_label;
        $phone = config('clinic.phone');

        return match ($type) {
            'rescheduled' => sprintf(
                config('clinic.short_name') . ': your %s for %s was moved to %s%s. Questions? Call %s.',
                $appointment->purpose, $pet, $when, $previous ? " (was {$previous})" : '', $phone,
            ),
            'cancelled' => sprintf(
                config('clinic.short_name') . ': your %s for %s on %s was cancelled by the clinic. To rebook, book online or call %s.',
                $appointment->purpose, $pet, $when, $phone,
            ),
            default => sprintf(
                config('clinic.short_name') . ': %s for %s is booked on %s. Changes: call %s at least %d hours before.',
                $appointment->purpose, $pet, $when, $phone, config('clinic.cancellation_hours'),
            ),
        };
    }
}
