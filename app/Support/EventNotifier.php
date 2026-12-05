<?php

namespace App\Support;

use App\Mail\EventMail;
use App\Models\EventRegistration;
use App\Models\PetOwner;
use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emails and texts owners about a community event (same pattern as AppointmentNotifier).
 * A mail or SMS failure is logged and never undoes the sign-up, removal, change or cancellation.
 * Messages are grouped per owner, so an owner with 2 pets gets one email and one text.
 */
class EventNotifier
{
    /** The owner signed their pets up. $ticket is their check-in ID for this event. */
    public static function signedUp(Post $event, PetOwner $owner, array $petNames, ?string $ticket = null): void
    {
        self::deliver($event, $owner, 'signed_up', $petNames, [], sprintf(
            config('clinic.short_name') . ': %s %s signed up for %s on %s, %s, %s.%s To cancel, open the event page before it starts or call %s.',
            implode(', ', $petNames), count($petNames) === 1 ? 'is' : 'are', $event->title,
            self::day($event), $event->time_label, $event->location,
            $ticket ? " Your ID: {$ticket}. Show it at the event." : '',
            config('clinic.phone'),
        ));
    }

    /** The owner cancelled some or all of their sign-ups. */
    public static function ownerCancelled(Post $event, PetOwner $owner, array $petNames): void
    {
        self::deliver($event, $owner, 'owner_cancelled', $petNames, [], sprintf(
            config('clinic.short_name') . ': your sign-up for %s (%s, %s) was cancelled and the %s released.',
            implode(', ', $petNames), $event->title, self::day($event), count($petNames) === 1 ? 'place was' : 'places were',
        ));
    }

    /** Staff removed one sign-up. */
    public static function removed(Post $event, EventRegistration $registration): void
    {
        $registration->loadMissing('pet.owner');
        $owner = $registration->pet->owner;

        self::deliver($event, $owner, 'removed', [$registration->pet->pet_name], [], sprintf(
            config('clinic.short_name') . ': the clinic removed %s from %s on %s. Questions? Call %s.',
            $registration->pet->pet_name, $event->title, self::day($event), config('clinic.phone'),
        ));
    }

    /**
     * Date, time or location changed. $before is the old schedule: event_date (Y-m-d), start_time (H:i), end_time (H:i), location.
     * $registrations are the active sign-ups.
     */
    public static function changed(Post $event, array $before, Collection $registrations): void
    {
        $changes = self::changes($event, $before);

        $now = trim($event->date_label . ', ' . $event->time_label . ', ' . $event->location, ', ');

        self::eachOwner($registrations, function (PetOwner $owner, array $pets) use ($event, $changes, $now) {
            self::deliver($event, $owner, 'changed', $pets, $changes, sprintf(
                config('clinic.short_name') . ': %s was updated. It is now %s. If this no longer suits you, cancel your sign-up on the event page or call %s.',
                $event->title, $now, config('clinic.phone'),
            ));
        });
    }

    /** The whole event was cancelled. $registrations are the active sign-ups. */
    public static function cancelled(Post $event, Collection $registrations): void
    {
        self::eachOwner($registrations, function (PetOwner $owner, array $pets) use ($event) {
            self::deliver($event, $owner, 'cancelled', $pets, [], sprintf(
                config('clinic.short_name') . ': %s on %s was cancelled by the clinic. Your sign-up (%s) is closed. Questions? Call %s.',
                $event->title, self::day($event), implode(', ', $pets), config('clinic.phone'),
            ));
        });
    }

    // ------------------------------------------------------------------

    private static function deliver(Post $event, PetOwner $owner, string $type, array $pets, array $changes, string $sms): void
    {
        try {
            Mail::to($owner->email)->send(new EventMail($event, $type, $owner->full_name, $pets, $changes));
        } catch (\Throwable $e) {
            Log::error("Event {$type} email failed: " . $e->getMessage());
        }

        SmsSender::send($owner->contact_number, $sms);
    }

    /** Calls $send(owner, pet names) once for each owner in the registrations. */
    private static function eachOwner(Collection $registrations, callable $send): void
    {
        $registrations->loadMissing('pet.owner');

        $registrations
            ->filter(fn ($r) => $r->pet && $r->pet->owner)
            ->groupBy(fn ($r) => $r->pet->owner_id)
            ->each(function (Collection $rows) use ($send) {
                $send($rows->first()->pet->owner, $rows->map(fn ($r) => $r->pet->pet_name)->values()->all());
            });
    }

    /** "Dec 6" */
    private static function day(Post $event): string
    {
        return $event->starts_at ? $event->starts_at->format('M j') : '';
    }

    /** Before / after pairs for the fields that really changed. */
    private static function changes(Post $event, array $before): array
    {
        $changes = [];

        $was = self::describe($before);
        $now = self::describe([
            'event_date' => $event->event_date?->format('Y-m-d'),
            'start_time' => $event->start_time ? substr((string) $event->start_time, 0, 5) : null,
            'end_time' => $event->end_time ? substr((string) $event->end_time, 0, 5) : null,
            'location' => $event->location,
        ]);

        foreach (['date' => 'Date', 'time' => 'Time', 'location' => 'Location'] as $key => $label) {
            if (($was[$key] ?? '') !== ($now[$key] ?? '')) {
                $changes[] = ['label' => $label, 'was' => $was[$key] ?? 'not set', 'now' => $now[$key] ?? 'not set'];
            }
        }

        return $changes;
    }

    /** Readable date, time and location from a raw schedule. Empty when the schedule is incomplete. */
    private static function describe(array $schedule): array
    {
        try {
            $start = Carbon::createFromFormat('Y-m-d H:i', ($schedule['event_date'] ?? '') . ' ' . ($schedule['start_time'] ?? ''), config('app.timezone'));
            $end = Carbon::createFromFormat('Y-m-d H:i', ($schedule['event_date'] ?? '') . ' ' . ($schedule['end_time'] ?? ''), config('app.timezone'));
        } catch (\Throwable) {
            return ['location' => (string) ($schedule['location'] ?? '')];
        }

        return [
            'date' => $start->format('l, F j, Y'),
            'time' => $start->format('g:i A') . ' – ' . $end->format('g:i A'),
            'location' => (string) ($schedule['location'] ?? ''),
        ];
    }
}
