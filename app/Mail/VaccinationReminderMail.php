<?php

namespace App\Mail;

use App\Models\Pet;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** Tells an owner which of their pet's vaccines are overdue or coming due. */
class VaccinationReminderMail extends Mailable
{
    public function __construct(
        public Pet $pet,
        public Collection $vaccinations,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Vaccination reminder for ' . $this->pet->pet_name);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.vaccination-reminder');
    }
}
