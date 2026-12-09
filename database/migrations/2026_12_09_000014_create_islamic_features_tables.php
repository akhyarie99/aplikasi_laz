<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('islamic_contents', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['ebook', 'video'])->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('speaker_or_author')->nullable();
            $table->string('category', 60)->default('Umum');
            $table->text('description');
            $table->string('cover_path')->nullable();
            $table->string('file_path')->nullable();
            $table->string('video_url')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('hadiths', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('narrator');
            $table->text('arabic_text');
            $table->text('latin_text')->nullable();
            $table->text('translation');
            $table->string('category', 60)->default('Akhlak & Sedekah');
            $table->boolean('is_memorization_target')->default(true);
            $table->timestamps();
        });

        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->boolean('notify_dzikir_daily')->default(true)->after('role_group');
            $table->boolean('notify_prayer_times')->default(false)->after('notify_dzikir_daily');
            $table->string('city_id', 20)->default('1404')->after('notify_prayer_times');
        });
    }

    public function down(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['notify_dzikir_daily', 'notify_prayer_times', 'city_id']);
        });
        Schema::dropIfExists('hadiths');
        Schema::dropIfExists('islamic_contents');
    }
};
