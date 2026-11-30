<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Weekly opening hours, one row per ISO weekday (1 = Monday ... 7 = Sunday).
        Schema::create('clinic_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday')->unique();
            $table->boolean('is_open')->default(true);
            $table->time('opens')->nullable();
            $table->time('closes')->nullable();
            $table->timestamps();
        });

        // Times owners cannot book: a single date, or a weekly repeat (e.g. lunch break).
        // No start/end time means the whole day.
        Schema::create('blocked_slots', function (Blueprint $table) {
            $table->id();
            $table->string('reason', 80);
            $table->date('block_date')->nullable();
            $table->json('repeat_days')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->timestamps();

            $table->index('block_date');
        });

        Schema::create('clinic_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
            $table->timestamps();
        });

        // Start from what config/clinic.php already says, so nothing changes for owners until staff edit it.
        $now = now();
        $openDays = config('clinic.open_days', [1, 2, 3, 4, 5, 6]);

        foreach (range(1, 7) as $weekday) {
            DB::table('clinic_hours')->insert([
                'weekday' => $weekday,
                'is_open' => in_array($weekday, $openDays, true),
                'opens' => config('clinic.opens', '08:00'),
                'closes' => config('clinic.closes', '17:00'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('clinic_settings')->insert([
            'key' => 'slot_minutes',
            'value' => (string) config('clinic.slot_minutes', 30),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (config('clinic.breaks', []) as [$from, $to]) {
            DB::table('blocked_slots')->insert([
                'reason' => 'Lunch break',
                'block_date' => null,
                'repeat_days' => json_encode(array_values($openDays)),
                'start_time' => $from,
                'end_time' => $to,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Dr. Vet is the only veterinarian: give every existing appointment to them, then add the real foreign key.
        $vet = DB::table('staff')->where('role', 'Veterinarian')->value('staff_id');
        if ($vet) {
            DB::table('appointments')->whereNull('staff_id')->update(['staff_id' => $vet]);
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreign('staff_id')->references('staff_id')->on('staff')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['staff_id']);
        });

        Schema::dropIfExists('clinic_settings');
        Schema::dropIfExists('blocked_slots');
        Schema::dropIfExists('clinic_hours');
    }
};
