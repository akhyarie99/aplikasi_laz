<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $brandName = Setting::getValue('brand_name', 'LAZ Al Azhar');
        $brandSubtitle = Setting::getValue('brand_subtitle', 'Cilacap');
        $fullName = Setting::getValue('institution_name', 'LAZ Al Azhar Perwakilan Cilacap');
        $tagline = Setting::getValue('institution_tagline', 'Berbagi Kebaikan Menebar Manfaat');

        return response()->json([
            'id' => '/',
            'name' => $fullName,
            'short_name' => trim("{$brandName} {$brandSubtitle}"),
            'description' => "{$tagline} — Platform Donasi ZISWAF & Pelaporan Otomatis",
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#f0f9ff',
            'theme_color' => '#1d4ed8',
            'lang' => 'id',
            'icons' => [
                [
                    'src' => '/icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'Program Kebaikan',
                    'short_name' => 'Program',
                    'url' => '/program',
                    'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Laporan Transparansi',
                    'short_name' => 'Laporan',
                    'url' => '/laporan',
                    'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    public function offline(): Response
    {
        return response()->view('offline');
    }
}
