<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donors', function (Blueprint $table) {
            $table->string('gender', 20)->nullable()->after('email');
            $table->string('city', 120)->nullable()->after('gender');
            $table->text('address')->nullable()->after('city');
            $table->string('avatar_path')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('donors', function (Blueprint $table) {
            $table->dropColumn(['gender', 'city', 'address', 'avatar_path']);
        });
    }
};
