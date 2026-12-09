<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pwa_installs', function (Blueprint $table) {
            $table->id();
            $table->string('device_uuid', 64)->unique();
            $table->string('platform', 32)->index();
            $table->string('browser', 40)->default('Lainnya');
            $table->string('install_source', 32)->default('standalone');
            $table->string('user_agent')->nullable();
            $table->timestamp('installed_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('push_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->unique();
            $table->foreignId('announcement_id')->nullable()->constrained('announcements')->nullOnDelete();
            $table->string('title');
            $table->string('body', 300);
            $table->string('target_url', 255)->default('/');
            $table->string('target_group', 20)->default('all');
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('expired_count')->default(0);
            $table->unsignedInteger('delivered_count')->default(0);
            $table->unsignedInteger('clicked_count')->default(0);
            $table->unsignedInteger('wa_clicks_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->useCurrent()->index();
            $table->timestamps();
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->unsignedInteger('views_count')->default(0)->after('last_scheduled_run_at');
            $table->unsignedInteger('wa_clicks_count')->default(0)->after('views_count');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['views_count', 'wa_clicks_count']);
        });
        Schema::dropIfExists('push_campaigns');
        Schema::dropIfExists('pwa_installs');
    }
};
