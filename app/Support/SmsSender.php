<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Placeholder SMS sender: writes the message to storage/logs/laravel.log.
 * When you pick a provider (Semaphore, Twilio...), replace the body of send() and nothing else changes.
 */
class SmsSender
{
    public static function send(?string $number, string $message): void
    {
        if (! $number) {
            return;
        }

        Log::info("[SMS to {$number}] {$message}");
    }
}
