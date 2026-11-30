<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Separate migration so it works even if you already ran the pets migration.
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->enum('size', ['Miniature', 'Small', 'Medium', 'Large', 'Giant'])->nullable()->after('gender');
            $table->string('photo_path')->nullable()->after('weight'); // stored on the "public" disk
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['size', 'photo_path']);
        });
    }
};
