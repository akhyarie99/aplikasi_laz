<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->enum('schedule_mode', ['none', 'now', 'once', 'recurring'])
                ->default('none')
                ->after('is_published');
            $table->timestamp('scheduled_at')->nullable()->index()->after('schedule_mode');
            $table->enum('recurrence_type', ['daily', 'weekly', 'monthly'])->nullable()->after('scheduled_at');
            $table->unsignedTinyInteger('recurrence_day')->nullable()->after('recurrence_type');
            $table->string('recurrence_time', 5)->nullable()->after('recurrence_day');
            $table->json('broadcast_channels')->nullable()->after('recurrence_time');
            $table->string('broadcast_target_group', 20)->default('all')->after('broadcast_channels');
            $table->boolean('is_schedule_active')->default(true)->index()->after('broadcast_target_group');
            $table->timestamp('last_scheduled_run_at')->nullable()->after('last_pushed_at');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn([
                'schedule_mode',
                'scheduled_at',
                'recurrence_type',
                'recurrence_day',
                'recurrence_time',
                'broadcast_channels',
                'broadcast_target_group',
                'is_schedule_active',
                'last_scheduled_run_at',
            ]);
        });
    }
};
