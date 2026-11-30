<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PET OWNER table (from the ER diagram).
     * OwnerID -> owner_id, FullName -> full_name, ContactNumber -> contact_number
     */
    public function up(): void
    {
        Schema::create('pet_owners', function (Blueprint $table) {
            $table->id('owner_id');                 // PK
            $table->string('full_name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('contact_number', 20);
            $table->string('address');
            $table->rememberToken();                // powers "Remember me"
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_owners');
    }
};
