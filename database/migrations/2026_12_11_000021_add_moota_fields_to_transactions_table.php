<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedSmallInteger('unique_code')->default(0)->after('net_amount');
            $table->unsignedBigInteger('transfer_amount')->nullable()->index()->after('unique_code');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['transfer_amount']);
            $table->dropColumn(['unique_code', 'transfer_amount']);
        });
    }
};
