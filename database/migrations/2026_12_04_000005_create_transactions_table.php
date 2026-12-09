<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('donor_id')->constrained('donors')->restrictOnDelete();
            $table->boolean('is_anonymous')->default(false);
            $table->unsignedBigInteger('gross_amount');
            $table->unsignedBigInteger('admin_fee')->default(0);
            $table->unsignedBigInteger('net_amount');
            $table->enum('payment_type', ['qris', 'bank_transfer', 'ewallet', 'offline']);
            $table->string('payment_channel');
            $table->string('midtrans_transaction_id')->nullable()->index();
            $table->text('qr_url')->nullable();
            $table->string('va_number')->nullable();
            $table->json('midtrans_payload')->nullable();
            $table->enum('status', ['pending', 'paid', 'expired', 'failed'])->default('pending')->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('wa_receipt_sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
