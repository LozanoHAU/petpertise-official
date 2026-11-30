<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->string('title')->nullable()->after('role');                       // job title shown on the profile ("Lead Veterinarian")
            $table->string('profile_photo_path')->nullable()->after('contact_number');
            $table->boolean('is_active')->default(true)->after('profile_photo_path');  // false = cannot sign in
            $table->json('settings')->nullable()->after('is_active');                  // security + notification preferences
            $table->timestamp('last_login_at')->nullable()->after('settings');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->timestamp('password_changed_at')->nullable()->after('last_login_ip');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn([
                'title', 'profile_photo_path', 'is_active', 'settings',
                'last_login_at', 'last_login_ip', 'password_changed_at',
            ]);
        });
    }
};
