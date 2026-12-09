<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->text('prayer_text_template')->nullable()->after('description');
            $table->string('prayer_voice_path')->nullable()->after('prayer_text_template');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn(['prayer_text_template', 'prayer_voice_path']);
        });
    }
};
