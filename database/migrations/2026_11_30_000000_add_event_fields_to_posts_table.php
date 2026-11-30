<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Community events live in the same table as advisories (type = "Community Event").
        // Every column is nullable: advisories leave them empty, and a draft event may be unfinished.
        Schema::table('posts', function (Blueprint $table) {
            $table->date('event_date')->nullable()->after('published_at');
            $table->time('start_time')->nullable()->after('event_date');
            $table->time('end_time')->nullable()->after('start_time');
            $table->string('location', 150)->nullable()->after('end_time');
            $table->unsignedSmallInteger('capacity')->nullable()->after('location'); // counted in pets; NULL = unlimited
            $table->timestamp('cancelled_at')->nullable()->after('capacity');

            $table->index(['type', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['type', 'event_date']);
            $table->dropColumn(['event_date', 'start_time', 'end_time', 'location', 'capacity', 'cancelled_at']);
        });
    }
};
