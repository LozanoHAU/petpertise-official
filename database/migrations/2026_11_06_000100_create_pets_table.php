<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PET table (from the ER diagram). One owner has many pets.
     * PetID -> pet_id, OwnerID -> owner_id (FK), PetName -> pet_name, etc.
     */
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id('pet_id');                                   // PK
            $table->foreignId('owner_id')                           // FK -> pet_owners.owner_id
                ->constrained('pet_owners', 'owner_id')
                ->cascadeOnDelete();
            $table->string('pet_name');
            $table->string('species', 50);
            $table->string('breed')->nullable();
            $table->date('date_of_birth');
            $table->enum('gender', ['Male', 'Female']);
            $table->decimal('weight', 5, 2)->nullable();            // kg
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
