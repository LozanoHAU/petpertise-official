<?php

namespace App\Support;

use App\Mail\VaccinationReminderMail;
use App\Models\Pet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emails and texts the owner when STAFF send a vaccination reminder (Overdue flags > Notify owner).
 * $vaccinations are the pet's overdue or due-soon vaccines.
 * A mail or SMS failure is logged and never undoes anything (same rule as AppointmentNotifier).
 */
class VaccinationNotifier
{
    public static function send(Pet $pet, Collection $vaccinations): void
    {
        $pet->loadMissing('owner');
        $owner = $pet->owner;

        try {
            Mail::to($owner->email)->send(new VaccinationReminderMail($pet, $vaccinations));
        } catch (\Throwable $e) {
            Log::error('Vaccination reminder email failed: ' . $e->getMessage());
        }

        SmsSender::send($owner->contact_number, self::sms($pet, $vaccinations));
    }

    private static function sms(Pet $pet, Collection $vaccinations): string
    {
        $phone = config('clinic.phone');

        if ($vaccinations->count() === 1) {
            $v = $vaccinations->first();
            $when = $v->next_due_date->format('M j, Y');

            return sprintf(
                config('clinic.short_name') . ": %s's %s vaccine %s %s. Book online or call %s.",
                $pet->pet_name,
                $v->vaccine_name,
                $v->due_status === 'overdue' ? 'was due on' : 'is due on',
                $when,
                $phone,
            );
        }

        $names = $vaccinations->pluck('vaccine_name')->take(3)->implode(', ');
        $extra = $vaccinations->count() > 3 ? ' and more' : '';

        return sprintf(
            config('clinic.short_name') . ': %s has %d vaccines due or overdue (%s%s). Book online or call %s.',
            $pet->pet_name,
            $vaccinations->count(),
            $names,
            $extra,
            $phone,
        );
    }
}
