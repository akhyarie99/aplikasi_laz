<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('business_name', 150);
            $table->string('slug', 180)->unique();
            $table->string('owner_name', 120);
            $table->string('phone_whatsapp', 30);
            $table->string('category', 60);
            $table->string('city', 80)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('promo_badge', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('partnership_scheme', 120)->nullable();
            $table->string('image_path')->nullable();
            $table->string('website_url', 255)->nullable();
            $table->string('status', 20)->default('pending'); // pending, active, rejected
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('wa_clicks_count')->default(0);
            $table->foreignId('donor_id')->nullable()->constrained('donors')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->unsignedInteger('aamiin_count')->default(0)->after('prayer_message');
        });

        Schema::table('donors', function (Blueprint $table) {
            $table->unsignedBigInteger('monthly_donation_target')->nullable()->after('email');
            $table->boolean('reminder_sedekah_subuh')->default(false)->after('monthly_donation_target');
            $table->boolean('reminder_sedekah_friday')->default(false)->after('reminder_sedekah_subuh');
        });

        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->boolean('notify_sedekah_subuh')->default(false)->after('city_id');
            $table->boolean('notify_friday_kahfi')->default(false)->after('notify_sedekah_subuh');
            $table->boolean('notify_fasting_sunnah')->default(false)->after('notify_friday_kahfi');
        });
    }

    public function down(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['notify_sedekah_subuh', 'notify_friday_kahfi', 'notify_fasting_sunnah']);
        });

        Schema::table('donors', function (Blueprint $table) {
            $table->dropColumn(['monthly_donation_target', 'reminder_sedekah_subuh', 'reminder_sedekah_friday']);
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn('aamiin_count');
        });

        Schema::dropIfExists('partners');
    }
};
