<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id('appointment_id');
            $table->foreignId('pet_id')->constrained('pets', 'pet_id')->cascadeOnDelete();
            $table->unsignedBigInteger('staff_id')->nullable(); // no staff table yet; set later by staff

            $table->string('purpose');            // service title, saved as a snapshot
            $table->date('appointment_date');
            $table->time('appointment_time');
            $table->string('status')->default('Confirmed');

            $table->json('symptoms')->nullable();
            $table->text('symptom_notes')->nullable();

            // "2026-11-10 09:00" while the slot is held. Unique, so two owners can never hold the same slot.
            // Staff set this to NULL when they cancel or reschedule, which releases the slot.
            $table->string('slot_lock', 16)->nullable()->unique();

            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();

            $table->index(['appointment_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
