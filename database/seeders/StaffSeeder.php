<?php

namespace Database\Seeders;

use App\Models\Staff;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    /**
     * Creates the first staff account. There is no staff sign-up page, so this is how staff get in.
     * Safe to run again: it updates the same account instead of making a duplicate.
     *
     * Run: php artisan db:seed --class=StaffSeeder
     */
    public function run(): void
    {
        Staff::updateOrCreate(
            ['email' => 'vet@clinic.test'],
            [
                'full_name' => 'Dr. Vet',
                'role' => 'Veterinarian',
                'password' => 'password', // hashed by the model cast
                'contact_number' => '09123456789',
            ],
        );
    }
}
