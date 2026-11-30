<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * One mailable for every appointment email.
 * $type is 'confirmation', 'reminder', 'rescheduled' or 'cancelled'.
 * $previous is the old date/time text, only used by 'rescheduled'.
 */
class AppointmentMail extends Mailable
{
    public function __construct(
        public Appointment $appointment,
        public string $type = 'confirmation',
        public ?string $previous = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->type) {
            'reminder' => 'Reminder: your appointment on ' . $this->appointment->starts_at->format('M j'),
            'rescheduled' => 'Appointment rescheduled: ' . $this->appointment->date_label,
            'cancelled' => 'Appointment cancelled: ' . $this->appointment->date_label,
            default => 'Appointment confirmed: ' . $this->appointment->date_label,
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.appointment');
    }
}
