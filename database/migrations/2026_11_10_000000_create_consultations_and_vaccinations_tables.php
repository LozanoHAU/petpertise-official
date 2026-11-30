<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ER "MEDICAL RECORD": shown on the site as a visit / consultation.
        Schema::create('consultations', function (Blueprint $table) {
            $table->id('consultation_id');
            $table->foreignId('pet_id')->constrained('pets', 'pet_id')->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff', 'staff_id')->nullOnDelete();
            $table->date('visit_date');
            $table->string('diagnosis');
            $table->text('treatment')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['pet_id', 'visit_date']);
        });

        // ER "VACCINATION RECORD". The ER's Status column is NOT stored: it is worked out from
        // next_due_date every time, so it can never go out of date (same rule the My Pets page states).
        Schema::create('vaccinations', function (Blueprint $table) {
            $table->id('vaccination_id');
            $table->foreignId('pet_id')->constrained('pets', 'pet_id')->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff', 'staff_id')->nullOnDelete();
            $table->string('vaccine_name', 120);
            $table->string('brand', 120)->nullable();
            $table->string('lot_number', 60)->nullable();
            $table->date('date_administered');
            $table->date('next_due_date')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['pet_id', 'vaccine_name']);
            $table->index('next_due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccinations');
        Schema::dropIfExists('consultations');
    }
};
