<?php

namespace App\Http\Middleware;

use App\Models\Donor;
use App\Models\Setting;
use App\Services\DonorNotificationInboxService;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Throwable;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                ] : null,
                'donor' => function () use ($request) {
                    $donorId = $request->session()->get('donor_id');
                    if (! $donorId) {
                        return null;
                    }
                    $donor = Donor::find($donorId);

                    return $donor ? [
                        'id' => $donor->id,
                        'name' => $donor->name,
                        'phone_whatsapp' => $donor->phone_whatsapp,
                        'email' => $donor->email,
                    ] : null;
                },
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'needs_registration' => fn () => (bool) $request->session()->get('needs_registration', false),
            ],
            'institution' => function () {
                try {
                    $logoPath = Setting::getValue('institution_logo_path');

                    return [
                        'brand_name' => Setting::getValue('brand_name', 'LAZ Al Azhar'),
                        'brand_subtitle' => Setting::getValue('brand_subtitle', 'Perwakilan Cilacap'),
                        'name' => Setting::getValue('institution_name', 'LAZ Al Azhar Perwakilan Cilacap'),
                        'tagline' => Setting::getValue('institution_tagline', 'Berbagi Kebaikan Menebar Manfaat'),
                        'address' => Setting::getValue('institution_address', 'Kabupaten Cilacap, Provinsi Jawa Tengah'),
                        'phone' => Setting::getValue('institution_phone', '0812-3456-7890'),
                        'email' => Setting::getValue('institution_email', 'info@lazalazharcilacap.org'),
                        'hours' => Setting::getValue('institution_hours', 'Senin - Jumat: 08.00 - 16.30 WIB'),
                        'logo_url' => $logoPath ? asset('storage/' . $logoPath) : null,
                        'social_facebook' => Setting::getValue('social_facebook', 'https://facebook.com'),
                        'social_instagram' => Setting::getValue('social_instagram', 'https://instagram.com'),
                        'social_youtube' => Setting::getValue('social_youtube', 'https://youtube.com'),
                        'social_tiktok' => Setting::getValue('social_tiktok', ''),
                        'legal_sk_kemenkumham' => Setting::getValue('legal_sk_kemenkumham', 'SK Kemenkumham: AHU-0001076.AH.01.04'),
                        'legal_sk_baznas' => Setting::getValue('legal_sk_baznas', 'Izin Operasional LAZNAS Kementerian Agama RI'),
                        'legal_npwp' => Setting::getValue('legal_npwp', 'NPWP: 84.070.338.3-522.000'),
                        'legal_akta_notaris' => Setting::getValue('legal_akta_notaris', 'Akta Notaris: Nomor 48 tanggal 23 Januari 2018'),
                        'google_maps_url' => Setting::getValue('google_maps_url', ''),
                        'google_maps_embed' => Setting::getValue('google_maps_embed', ''),
                    ];
                } catch (Throwable) {
                    return [
                        'brand_name' => 'LAZ Al Azhar',
                        'brand_subtitle' => 'Perwakilan Cilacap',
                        'name' => 'LAZ Al Azhar Perwakilan Cilacap',
                        'tagline' => 'Berbagi Kebaikan Menebar Manfaat',
                        'address' => 'Kabupaten Cilacap, Provinsi Jawa Tengah',
                        'phone' => '0812-3456-7890',
                        'email' => 'info@lazalazharcilacap.org',
                        'hours' => 'Senin - Jumat: 08.00 - 16.30 WIB',
                        'logo_url' => null,
                        'social_facebook' => 'https://facebook.com',
                        'social_instagram' => 'https://instagram.com',
                        'social_youtube' => 'https://youtube.com',
                        'social_tiktok' => '',
                        'legal_sk_kemenkumham' => 'SK Kemenkumham: AHU-0001076.AH.01.04',
                        'legal_sk_baznas' => 'Izin Operasional LAZNAS Kementerian Agama RI',
                        'legal_npwp' => 'NPWP: 84.070.338.3-522.000',
                        'legal_akta_notaris' => 'Akta Notaris: Nomor 48 tanggal 23 Januari 2018',
                    ];
                }
            },
            'webpush' => fn () => [
                'public_key' => config('services.webpush.public_key'),
                'enabled' => filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key')),
            ],
            'notifications_meta' => function () use ($request) {
                try {
                    $donorId = $request->session()->get('donor_id');
                    $donor = $donorId ? Donor::find($donorId) : null;

                    return [
                        'latest_at' => app(DonorNotificationInboxService::class)->latestNotificationTimestamp($donor),
                    ];
                } catch (Throwable) {
                    return ['latest_at' => null];
                }
            },
        ];
    }
}
