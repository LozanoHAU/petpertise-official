<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ER "Advisory". One table for every kind of post: `type` is "Advisory" for now and can
        // become "Community Event" later without reworking the table.
        Schema::create('posts', function (Blueprint $table) {
            $table->id('post_id');
            $table->foreignId('staff_id')->nullable()->constrained('staff', 'staff_id')->nullOnDelete();
            $table->string('title', 100);
            $table->string('type', 30)->default('Advisory');
            $table->string('status', 20)->default('Draft');   // Draft, Live, Archived
            $table->json('content')->nullable();               // the blocks (see Post model)
            $table->longText('body_text')->nullable();         // all the text of the blocks, for search and the list preview
            $table->date('date_posted');                       // set automatically (today); reset on first publish
            $table->timestamp('published_at')->nullable();     // first time it went Live
            $table->timestamps();

            $table->index(['status', 'date_posted']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
