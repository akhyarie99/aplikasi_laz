<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\MidtransService;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_admin_can_update_profile_users_whatsapp_and_payment_settings(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        // 1. Update Profil Lembaga + Logo & Brand
        Storage::fake('public');
        $logoFile = UploadedFile::fake()->create('logo-baru.png', 100, 'image/png');

        $this->actingAs($admin)->post(route('admin.settings.profile.update'), [
            'brand_name' => 'LAZ Cilacap Custom',
            'brand_subtitle' => 'Cabang Kroya',
            'name' => 'LAZ Al Azhar Cilacap Barat',
            'tagline' => 'Amanah Menebar Manfaat',
            'address' => 'Jl. Sudirman No. 10 Cilacap',
            'phone' => '08111222333',
            'email' => 'cilacap@laz.org',
            'hours' => 'Senin - Sabtu 08:00-15:00',
            'leader_name' => 'Ustadz Ahmad',
            'social_facebook' => 'https://facebook.com/lazcilacap',
            'social_instagram' => 'https://instagram.com/lazcilacap',
            'social_youtube' => 'https://youtube.com/@lazcilacap',
            'legal_sk_kemenkumham' => 'SK Kemenkumham: AHU-0001076.AH.01.04',
            'legal_npwp' => 'NPWP: 84.070.338.3-522.000',
            'legal_akta_notaris' => 'Akta Notaris: Nomor 48 tanggal 23 Januari 2018',
            'privacy_policy' => 'Kebijakan privasi resmi LAZ Cilacap.',
            'terms_conditions' => 'Syarat dan ketentuan resmi LAZ Cilacap.',
            'google_maps_url' => 'https://maps.google.com/?q=LAZ+Al+Azhar+Cilacap',
            'google_maps_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126520.0" width="600" height="450"></iframe>',
            'logo' => $logoFile,
        ])->assertRedirect();

        $this->assertSame('LAZ Cilacap Custom', Setting::getValue('brand_name'));
        $this->assertSame('Cabang Kroya', Setting::getValue('brand_subtitle'));
        $this->assertSame('LAZ Al Azhar Cilacap Barat', Setting::getValue('institution_name'));
        $this->assertSame('https://instagram.com/lazcilacap', Setting::getValue('social_instagram'));
        $this->assertSame('NPWP: 84.070.338.3-522.000', Setting::getValue('legal_npwp'));
        $this->assertSame('https://maps.google.com/?q=LAZ+Al+Azhar+Cilacap', Setting::getValue('google_maps_url'));
        $this->assertSame('https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126520.0', Setting::getValue('google_maps_embed'));
        $savedLogoPath = Setting::getValue('institution_logo_path');
        $this->assertNotNull($savedLogoPath);
        Storage::disk('public')->assertExists($savedLogoPath);

        $this->get(route('public.privacy'))->assertOk()->assertInertia(fn ($p) => $p->component('Public/LegalPage')->where('type', 'privacy'));
        $this->get(route('public.terms'))->assertOk()->assertInertia(fn ($p) => $p->component('Public/LegalPage')->where('type', 'terms'));
        $this->get(route('public.contact'))->assertOk()->assertInertia(fn ($p) => $p
            ->component('Public/Contact')
            ->where('institution.google_maps_url', 'https://maps.google.com/?q=LAZ+Al+Azhar+Cilacap')
            ->where('institution.google_maps_embed', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126520.0')
            ->where('institution.legal_sk_kemenkumham', 'SK Kemenkumham: AHU-0001076.AH.01.04')
            ->where('institution.social_instagram', 'https://instagram.com/lazcilacap')
        );

        // 2. Create, Update, Delete Admin User
        $this->actingAs($admin)->post(route('admin.settings.users.store'), [
            'name' => 'Staf Baru',
            'email' => 'staf@lazalazharcilacap.org',
            'role' => 'admin_program',
            'phone' => '6281234567800',
            'password' => 'secret123',
        ])->assertRedirect();

        $newUser = User::where('email', 'staf@lazalazharcilacap.org')->firstOrFail();
        $this->assertSame('admin_program', $newUser->role);

        $this->actingAs($admin)->put(route('admin.settings.users.update', $newUser->id), [
            'name' => 'Staf Updated',
            'email' => 'staf@lazalazharcilacap.org',
            'role' => 'admin_keuangan',
            'phone' => '6281234567800',
        ])->assertRedirect();
        $this->assertSame('admin_keuangan', $newUser->fresh()->role);

        // Self-delete blocked
        $this->actingAs($admin)->delete(route('admin.settings.users.destroy', $admin->id))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Delete created user works
        $this->actingAs($admin)->delete(route('admin.settings.users.destroy', $newUser->id))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);

        // 3. Update WhatsApp Settings
        $this->actingAs($admin)->post(route('admin.settings.whatsapp.update'), [
            'report_group_jid' => '120363111222333@g.us',
            'base_url' => 'https://crm.waresponder.com/api/v1',
            'api_key' => 'wacrm_custom_test_key',
        ])->assertRedirect();
        $this->assertSame('120363111222333@g.us', Setting::getValue('waresponder_report_group_jid'));
        $this->assertSame('wacrm_custom_test_key', Setting::getValue('waresponder_api_key'));

        // 4. Update Payment Settings (Midtrans)
        $this->actingAs($admin)->post(route('admin.settings.payment.update'), [
            'is_production' => true,
            'server_key' => 'Mid-server-live-test',
            'client_key' => 'Mid-client-live-test',
        ])->assertRedirect();

        $midtrans = app(MidtransService::class);
        $this->assertTrue($midtrans->isProduction());
        $this->assertSame('Mid-server-live-test', $midtrans->serverKey());
    }
}
