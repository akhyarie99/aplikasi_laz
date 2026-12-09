<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('badge_text', 60)->default('Program Unggulan');
            $table->string('title', 160);
            $table->string('subtitle', 300)->nullable();
            $table->string('image_path')->nullable();
            $table->string('fallback_image_url')->nullable();
            $table->string('cta_label', 60)->default('Donasi Sekarang');
            $table->string('target_url', 255);
            $table->string('theme_color', 20)->default('blue'); // blue, urgent, emerald, amber
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
