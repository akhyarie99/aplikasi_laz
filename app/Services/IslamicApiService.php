<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class IslamicApiService
{
    public const DEFAULT_CITY_ID = '1407'; // Kab. Cilacap

    public function getCities(): array
    {
        return Cache::remember('islamic_cities_list', now()->addDays(30), function () {
            try {
                $response = Http::timeout(8)->get('https://api.myquran.com/v2/sholat/kota/semua');
                if ($response->successful() && is_array($response->json('data'))) {
                    return $response->json('data');
                }
            } catch (\Throwable $e) {
                // Fall back to static list below
            }

            return $this->fallbackCities();
        });
    }

    public function getPrayerSchedule(string $cityId = self::DEFAULT_CITY_ID, ?string $date = null): array
    {
        $targetDate = $date ?: now('Asia/Jakarta')->format('Y-m-d');
        $cacheKey = "prayer_schedule_{$cityId}_{$targetDate}";

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($cityId, $targetDate) {
            try {
                $response = Http::timeout(8)->get("https://api.myquran.com/v2/sholat/jadwal/{$cityId}/{$targetDate}");
                if ($response->successful() && is_array($response->json('data.jadwal'))) {
                    $data = $response->json('data');
                    $daerah = $data['daerah'] ?? 'JAWA TENGAH';
                    $tz = $this->timezoneForProvince($daerah);

                    return [
                        'source' => 'kemenag_api',
                        'city_id' => $data['id'] ?? $cityId,
                        'lokasi' => $data['lokasi'] ?? 'KAB. CILACAP',
                        'daerah' => $daerah,
                        'timezone' => $tz['tz'],
                        'timezone_label' => $tz['label'],
                        'date' => $targetDate,
                        'jadwal' => $data['jadwal'],
                    ];
                }
            } catch (\Throwable $e) {
                // Fall back cleanly if offline/unreachable
            }

            $cityName = collect($this->fallbackCities())->firstWhere('id', $cityId)['lokasi'] ?? 'KAB. CILACAP';

            return [
                'source' => 'fallback_offline',
                'city_id' => $cityId,
                'lokasi' => $cityName,
                'daerah' => 'JAWA TENGAH',
                'timezone' => 'Asia/Jakarta',
                'timezone_label' => 'WIB',
                'date' => $targetDate,
                'jadwal' => [
                    'tanggal' => now('Asia/Jakarta')->translatedFormat('l, d/m/Y'),
                    'imsak' => '04:08',
                    'subuh' => '04:18',
                    'terbit' => '05:34',
                    'dhuha' => '06:02',
                    'dzuhur' => '11:46',
                    'ashar' => '15:08',
                    'maghrib' => '17:54',
                    'isya' => '19:07',
                ],
            ];
        });
    }

    public function getSurahList(): array
    {
        return Cache::remember('quran_surah_list_v2', now()->addDays(30), function () {
            try {
                $response = Http::timeout(10)->get('https://equran.id/api/v2/surat');
                if ($response->successful() && is_array($response->json('data'))) {
                    return $response->json('data');
                }
            } catch (\Throwable $e) {
                // Return empty if offline
            }

            return [];
        });
    }

    public function getSurahDetail(int $nomor): ?array
    {
        if ($nomor < 1 || $nomor > 114) {
            return null;
        }

        return Cache::remember("quran_surah_detail_v2_{$nomor}", now()->addDays(30), function () use ($nomor) {
            try {
                $response = Http::timeout(10)->get("https://equran.id/api/v2/surat/{$nomor}");
                if ($response->successful() && is_array($response->json('data'))) {
                    return $response->json('data');
                }
            } catch (\Throwable $e) {
                // Return null if offline
            }

            return null;
        });
    }

    public function getSurahTafsir(int $nomor): ?array
    {
        if ($nomor < 1 || $nomor > 114) {
            return null;
        }

        return Cache::remember("quran_surah_tafsir_v2_{$nomor}", now()->addDays(30), function () use ($nomor) {
            try {
                $response = Http::timeout(10)->get("https://equran.id/api/v2/tafsir/{$nomor}");
                if ($response->successful() && is_array($response->json('data'))) {
                    return $response->json('data');
                }
            } catch (\Throwable $e) {
                // Return null if offline
            }

            return null;
        });
    }

    public function detectCityFromCoordinates(float $lat, float $lng): ?array
    {
        $latKey = number_format($lat, 2, '.', '');
        $lngKey = number_format($lng, 2, '.', '');

        return Cache::remember("geo_city_{$latKey}_{$lngKey}", now()->addHours(24), function () use ($lat, $lng) {
            try {
                $response = Http::timeout(8)
                    ->withHeaders(['User-Agent' => 'LAZAlAzharCilacapPWA/1.0'])
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format' => 'jsonv2',
                        'lat' => $lat,
                        'lon' => $lng,
                        'zoom' => 10,
                        'addressdetails' => 1,
                        'accept-language' => 'id',
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $address = $response->json('address', []);
                $candidates = array_filter([
                    $address['city'] ?? null,
                    $address['regency'] ?? null,
                    $address['county'] ?? null,
                    $address['municipality'] ?? null,
                    $address['town'] ?? null,
                    $address['state_district'] ?? null,
                    $address['state'] ?? null,
                ]);

                foreach ($candidates as $rawName) {
                    $matched = $this->matchCityByName((string) $rawName);
                    if ($matched) {
                        return $matched;
                    }
                }
            } catch (\Throwable $e) {
                return null;
            }

            return null;
        });
    }

    public function matchCityByName(string $rawName): ?array
    {
        $clean = strtoupper(trim($rawName));
        if ($clean === '') {
            return null;
        }

        // Special-case DKI Jakarta districts -> KOTA JAKARTA (id 1301)
        if (str_contains($clean, 'JAKARTA')) {
            $cities = collect($this->getCities());
            $jkt = $cities->firstWhere('lokasi', 'KOTA JAKARTA');
            if ($jkt) {
                return $jkt;
            }
        }

        $cities = collect($this->getCities());

        // Normalized prefixes: KABUPATEN -> KAB., KOTA -> KOTA
        $normalized = preg_replace('/^KABUPATEN\s+/', 'KAB. ', $clean);
        $normalized = preg_replace('/\s+REGENCY$/', '', (string) $normalized);
        $normalized = preg_replace('/\s+CITY$/', '', (string) $normalized);
        $bare = trim((string) preg_replace('/^(KAB\.|KABUPATEN|KOTA)\s+/', '', (string) $normalized));

        // 1. Exact normalized match
        $exact = $cities->first(fn ($c) => strtoupper($c['lokasi'] ?? '') === $normalized);
        if ($exact) {
            return $exact;
        }

        // 2. Match KOTA <name> or KAB. <name>
        $prefixed = $cities->first(function ($c) use ($bare) {
            $loc = strtoupper($c['lokasi'] ?? '');
            return $loc === "KAB. {$bare}" || $loc === "KOTA {$bare}";
        });
        if ($prefixed) {
            return $prefixed;
        }

        // 3. Contains fallback
        return $cities->first(fn ($c) => $bare !== '' && str_contains(strtoupper($c['lokasi'] ?? ''), $bare));
    }

    public function timezoneForProvince(?string $daerah): array
    {
        $prov = strtoupper((string) $daerah);

        if (str_contains($prov, 'PAPUA') || str_contains($prov, 'MALUKU')) {
            return ['tz' => 'Asia/Jayapura', 'label' => 'WIT'];
        }

        $witaKeywords = [
            'BALI', 'NUSA TENGGARA', 'NTB', 'NTT',
            'SULAWESI', 'GORONTALO',
            'KALIMANTAN TIMUR', 'KALIMANTAN SELATAN', 'KALIMANTAN UTARA',
        ];
        foreach ($witaKeywords as $kw) {
            if (str_contains($prov, $kw)) {
                return ['tz' => 'Asia/Makassar', 'label' => 'WITA'];
            }
        }

        return ['tz' => 'Asia/Jakarta', 'label' => 'WIB'];
    }

    protected function fallbackCities(): array
    {
        return [
            ['id' => '1407', 'lokasi' => 'KAB. CILACAP'],
            ['id' => '1402', 'lokasi' => 'KAB. BANYUMAS'],
            ['id' => '1405', 'lokasi' => 'KAB. PURBALINGGA'],
            ['id' => '1403', 'lokasi' => 'KAB. KEBUMEN'],
            ['id' => '1433', 'lokasi' => 'KOTA SEMARANG'],
            ['id' => '1505', 'lokasi' => 'KOTA YOGYAKARTA'],
            ['id' => '1301', 'lokasi' => 'KOTA JAKARTA'],
            ['id' => '1219', 'lokasi' => 'KOTA BANDUNG'],
            ['id' => '1638', 'lokasi' => 'KOTA SURABAYA'],
        ];
    }
}
