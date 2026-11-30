<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The My Pets vaccine card shows weight, manufacturer and lot expiry, so staff can record them too. */
    public function up(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->string('manufacturer', 120)->nullable()->after('brand');
            $table->date('lot_expiry')->nullable()->after('lot_number');
            $table->decimal('weight', 5, 1)->nullable()->after('date_administered');
        });
    }

    public function down(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropColumn(['manufacturer', 'lot_expiry', 'weight']);
        });
    }
};
