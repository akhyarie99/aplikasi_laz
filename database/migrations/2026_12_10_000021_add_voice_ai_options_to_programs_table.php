<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->string('prayer_voice_mode', 24)->default('hybrid')->after('prayer_voice_path');
            $table->string('prayer_voice_language', 12)->default('id')->after('prayer_voice_mode');
            $table->string('prayer_voice_gender', 12)->default('male')->after('prayer_voice_language');
            $table->text('prayer_voice_script')->nullable()->after('prayer_voice_gender');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn([
                'prayer_voice_mode',
                'prayer_voice_language',
                'prayer_voice_gender',
                'prayer_voice_script',
            ]);
        });
    }
};
