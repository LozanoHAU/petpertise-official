<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** When staff last sent the owner a reminder about this vaccination (Overdue flags > Notify owner). */
    public function up(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->timestamp('owner_notified_at')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropColumn('owner_notified_at');
        });
    }
};
