<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per pet per event. The owner is never stored: it is always read from the pet.
        // Signing up again after cancelling reuses the same row (unique post_id + pet_id).
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id('registration_id');
            $table->foreignId('post_id')->constrained('posts', 'post_id')->cascadeOnDelete();
            $table->foreignId('pet_id')->constrained('pets', 'pet_id')->cascadeOnDelete();
            $table->string('status', 20)->default('Registered');   // Registered, Cancelled
            $table->timestamp('registered_at')->useCurrent();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['post_id', 'pet_id']);
            $table->index(['post_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
    }
};
