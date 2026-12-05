<?php

namespace App\Console\Commands;

use App\Mail\AppointmentMail;
use App\Models\Appointment;
use App\Support\SmsSender;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Email and text owners a reminder the day before their confirmed appointment';

    public function handle(): int
    {
        $appointments = Appointment::with('pet.owner')
            ->where('status', 'Confirmed')
            ->whereDate('appointment_date', now()->addDay()->toDateString())
            ->whereNull('reminder_sent_at')
            ->get();

        foreach ($appointments as $appointment) {
            $owner = $appointment->pet->owner;

            try {
                Mail::to($owner->email)->send(new AppointmentMail($appointment, 'reminder'));
            } catch (\Throwable $e) {
                Log::error('Reminder email failed: ' . $e->getMessage());
            }

            SmsSender::send($owner->contact_number, sprintf(
                config('clinic.short_name') . ' reminder: %s for %s tomorrow, %s at %s. Changes: call %s at least %d hours before.',
                $appointment->purpose,
                $appointment->pet->pet_name,
                $appointment->starts_at->format('M j'),
                $appointment->time_label,
                config('clinic.phone'),
                config('clinic.cancellation_hours'),
            ));

            $appointment->update(['reminder_sent_at' => now()]);
        }

        $this->info("Sent {$appointments->count()} reminder(s).");

        return self::SUCCESS;
    }
}
