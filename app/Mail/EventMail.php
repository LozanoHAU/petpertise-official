<?php

namespace App\Mail;

use App\Models\Post;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email about a community event. $type: signed_up | owner_cancelled | removed | changed | cancelled.
 * $pets are pet names; $changes (type "changed" only) is a list of ['label', 'was', 'now'].
 */
class EventMail extends Mailable
{
    public function __construct(
        public Post $event,
        public string $type,
        public string $ownerName,
        public array $pets,
        public array $changes = [],
    ) {
    }

    public function envelope(): Envelope
    {
        $title = $this->event->title;

        return new Envelope(subject: match ($this->type) {
            'signed_up' => "You're signed up: {$title}",
            'owner_cancelled' => "Sign-up cancelled: {$title}",
            'removed' => "Removed from event: {$title}",
            'changed' => "Event updated: {$title}",
            'cancelled' => "Event cancelled: {$title}",
            default => $title,
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.event');
    }
}
