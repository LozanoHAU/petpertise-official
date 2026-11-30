<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

class Staff extends Authenticatable
{
    protected $table = 'staff';

    protected $primaryKey = 'staff_id';

    protected $fillable = [
        'full_name',
        'title',
        'role',
        'email',
        'password',
        'contact_number',
        'profile_photo_path',
        'is_active',
        'settings',
        'last_login_at',
        'last_login_ip',
        'password_changed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Preference defaults. Stored values in the `settings` column override these. */
    public const DEFAULT_SETTINGS = [
        'two_factor_enabled' => false,
        'two_factor_method' => 'app',
        'digest_enabled' => true,
        'due_soon_days' => 14,
        'overdue_after_days' => 0,
        'notify_overdue' => true,
        'broadcast_email' => '',
        'sms_sender_id' => '',
        'sms_enabled' => false,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // auto-hashes on save
            'is_active' => 'boolean',
            'settings' => 'array',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    /** Veterinarian (the admin role). Uses the same rule as the Advisories page. */
    public function isVeterinarian(): bool
    {
        return Post::canManage($this);
    }

    /** All preferences, with defaults filled in. */
    public function allSettings(): array
    {
        return array_merge(self::DEFAULT_SETTINGS, $this->settings ?? []);
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->profile_photo_path
            ? Storage::disk('public')->url($this->profile_photo_path)
            : null);
    }

    /** "Marisol Reyes, DVM" -> "MR" */
    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $name = trim(explode(',', (string) $this->full_name)[0]);
            $name = trim(preg_replace('/^dr\.?\s+/i', '', $name));
            $words = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            if (! $words) {
                return '?';
            }

            $first = mb_substr($words[0], 0, 1);
            $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

            return mb_strtoupper($first . $last);
        });
    }
}
