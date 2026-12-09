<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->string('color', 20)->default('blue');
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('donor_donor_category', function (Blueprint $table) {
            $table->foreignId('donor_id')->constrained('donors')->cascadeOnDelete();
            $table->foreignId('donor_category_id')->constrained('donor_categories')->cascadeOnDelete();
            $table->primary(['donor_id', 'donor_category_id']);
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('broadcast_donor_category_id')
                ->nullable()
                ->after('broadcast_target_group')
                ->constrained('donor_categories')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('broadcast_donor_category_id');
        });
        Schema::dropIfExists('donor_donor_category');
        Schema::dropIfExists('donor_categories');
    }
};
