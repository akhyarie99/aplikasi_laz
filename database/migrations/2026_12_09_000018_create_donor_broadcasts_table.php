<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_category_id')->nullable()->constrained('donor_categories')->nullOnDelete();
            $table->string('title', 180)->nullable();
            $table->text('message');
            $table->string('target_url', 255)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->json('channels');
            $table->string('push_target_group', 30)->default('all');
            $table->string('schedule_mode', 20)->default('now'); // now | once
            $table->timestamp('scheduled_at')->nullable();
            $table->boolean('safe_mode')->default(true);
            $table->unsignedInteger('min_delay_seconds')->default(15);
            $table->unsignedInteger('max_delay_seconds')->default(35);
            $table->unsignedInteger('batch_size')->default(25);
            $table->unsignedInteger('batch_pause_minutes')->default(5);
            $table->unsignedInteger('daily_limit')->default(200);
            $table->unsignedTinyInteger('active_start_hour')->default(7);
            $table->unsignedTinyInteger('active_end_hour')->default(20);
            $table->string('status', 30)->default('queued'); // scheduled | processing | completed | cancelled
            $table->unsignedInteger('wa_total')->default(0);
            $table->unsignedInteger('wa_sent_count')->default(0);
            $table->unsignedInteger('wa_failed_count')->default(0);
            $table->unsignedInteger('push_sent_count')->default(0);
            $table->timestamp('dispatched_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('donor_broadcast_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_broadcast_id')->constrained('donor_broadcasts')->cascadeOnDelete();
            $table->foreignId('donor_id')->nullable()->constrained('donors')->nullOnDelete();
            $table->string('donor_name', 120)->nullable();
            $table->string('phone_whatsapp', 30);
            $table->text('rendered_message');
            $table->string('status', 20)->default('pending'); // pending | queued | sent | failed | cancelled
            $table->string('error_message', 500)->nullable();
            $table->timestamp('scheduled_for')->nullable()->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['donor_broadcast_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_broadcast_recipients');
        Schema::dropIfExists('donor_broadcasts');
    }
};
