<?php

namespace Tests\Feature;

use App\Models\Hadith;
use App\Models\IslamicContent;
use App\Models\PushCampaign;
use App\Models\PushSubscription;
use App\Models\User;
use Database\Seeders\HadithSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IslamicPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
        $this->seed(HadithSeeder::class);
        Cache::flush();
    }

    public function test_public_ibadah_portal_loads_prayer_schedule_and_hadiths(): void
    {
        Http::fake([
            'api.myquran.com/*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => '1407',
                    'lokasi' => 'KAB. CILACAP',
                    'daerah' => 'JAWA TENGAH',
                    'jadwal' => [
                        'tanggal' => 'Rabu, 09/12/2026',
                        'imsak' => '03:55',
                        'subuh' => '04:05',
                        'terbit' => '05:25',
                        'dhuha' => '05:53',
                        'dzuhur' => '11:42',
                        'ashar' => '15:08',
                        'maghrib' => '17:55',
                        'isya' => '19:10',
                    ],
                ],
            ]),
            'equran.id/api/v2/surat' => Http::response([
                'code' => 200,
                'data' => [
                    ['nomor' => 1, 'nama' => 'الفاتحة', 'namaLatin' => 'Al-Fatihah', 'jumlahAyat' => 7, 'arti' => 'Pembukaan'],
                ],
            ]),
        ]);

        $response = $this->get(route('public.ibadah'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/IslamicPortal')
            ->has('hadiths', 12)
            ->where('prayerSchedule.city_id', '1407')
            ->where('prayerSchedule.jadwal.subuh', '04:05')
            ->has('surahs', 1)
        );
    }

    public function test_quran_detail_api_returns_cached_surah(): void
    {
        Http::fake([
            'equran.id/api/v2/surat/112' => Http::response([
                'code' => 200,
                'data' => [
                    'nomor' => 112,
                    'namaLatin' => 'Al-Ikhlas',
                    'jumlahAyat' => 4,
                    'ayat' => [
                        ['nomorAyat' => 1, 'teksArab' => 'قُلْ هُوَ اللّٰهُ اَحَدٌۚ', 'teksLatin' => 'Qul huwallāhu aḥad', 'teksIndonesia' => 'Katakanlah (Muhammad), "Dialah Allah, Yang Maha Esa.'],
                    ],
                ],
            ]),
        ]);

        $res = $this->getJson(route('api.islamic.quran-surah', 112));

        $res->assertOk()
            ->assertJsonPath('data.namaLatin', 'Al-Ikhlas');

        Http::fake([
            'equran.id/api/v2/tafsir/112' => Http::response([
                'code' => 200,
                'data' => [
                    'nomor' => 112,
                    'tafsir' => [
                        ['ayat' => 1, 'teks' => 'Katakanlah wahai Nabi Muhammad tentang keesaan Allah.'],
                    ],
                ],
            ]),
        ]);

        $this->getJson(route('api.islamic.quran-tafsir', 112))
            ->assertOk()
            ->assertJsonPath('data.tafsir.0.ayat', 1);
    }

    public function test_admin_can_crud_ebook_video_hadith_and_donor_can_download_ebook(): void
    {
        Storage::fake('public');

        $admin = User::where('role', 'admin_program')->firstOrFail();
        $pdfFile = UploadedFile::fake()->create('panduan-zakat.pdf', 250, 'application/pdf');
        $cover = UploadedFile::fake()->create('cover.jpg', 50, 'image/jpeg');

        // Store E-Book
        $this->actingAs($admin)->post(route('admin.islamic-contents.store'), [
            'type' => 'ebook',
            'title' => 'Panduan Zakat Maal & Profesi',
            'speaker_or_author' => 'Dewan Syariah LAZ Al Azhar',
            'category' => 'Panduan Zakat',
            'description' => 'Buku saku lengkap perhitungan zakat harta dan penghasilan.',
            'file' => $pdfFile,
            'cover' => $cover,
            'is_published' => true,
        ])->assertRedirect();

        $ebook = IslamicContent::where('type', 'ebook')->firstOrFail();
        $this->assertEquals('Panduan Zakat Maal & Profesi', $ebook->title);

        // Public download increments counter
        $downloadRes = $this->get(route('public.ibadah.ebook.download', $ebook));
        $downloadRes->assertOk();
        $this->assertEquals(1, $ebook->fresh()->downloads_count);

        // Store Video Tausyiah
        $this->actingAs($admin)->post(route('admin.islamic-contents.store'), [
            'type' => 'video',
            'title' => 'Keutamaan Sedekah Subuh',
            'speaker_or_author' => 'Ustadz Ahmad',
            'category' => 'Kajian Singkat',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_published' => true,
        ])->assertRedirect();

        $video = IslamicContent::where('type', 'video')->firstOrFail();
        $this->assertEquals('https://www.youtube.com/embed/dQw4w9WgXcQ', $video->youtube_embed_url);

        // Store Hadith
        $this->actingAs($admin)->post(route('admin.hadiths.store'), [
            'title' => 'Keutamaan Memberi Nafkah',
            'narrator' => 'HR. Muslim',
            'arabic_text' => 'الْيَدُ الْعُلْيَا خَيْرٌ مِنَ الْيَدِ السُّفْلَى',
            'translation' => 'Tangan yang di atas lebih baik daripada tangan yang di bawah.',
            'category' => 'Sedekah',
        ])->assertRedirect();

        $this->assertDatabaseHas('hadiths', ['title' => 'Keutamaan Memberi Nafkah']);
    }

    public function test_push_preferences_update_and_dzikir_hadith_reminder_command(): void
    {
        Http::fake([
            'api.myquran.com/*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => '1407',
                    'lokasi' => 'KAB. CILACAP',
                    'jadwal' => [
                        'imsak' => '03:55',
                        'subuh' => '04:05',
                        'terbit' => '05:25',
                        'dhuha' => '05:53',
                        'dzuhur' => '11:42',
                        'ashar' => '15:08',
                        'maghrib' => '17:55',
                        'isya' => '19:10',
                    ],
                ],
            ]),
        ]);

        $keys = \Minishlink\WebPush\VAPID::createVapidKeys();
        $subKeys = \Minishlink\WebPush\VAPID::createVapidKeys();
        $authToken = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');

        $sub = PushSubscription::create([
            'endpoint' => 'https://127.0.0.1:1/fcm/send/test-dzikir-1',
            'public_key' => $subKeys['publicKey'],
            'auth_token' => $authToken,
            'role_group' => 'donor',
            'notify_dzikir_daily' => false,
            'notify_prayer_times' => false,
            'city_id' => '1407',
        ]);

        $this->postJson(route('api.push.preferences.update'), [
            'endpoint' => $sub->endpoint,
            'notify_dzikir_daily' => true,
            'notify_prayer_times' => true,
            'city_id' => '1402',
        ])->assertOk()
            ->assertJsonPath('notify_dzikir_daily', true)
            ->assertJsonPath('city_id', '1402');

        $this->assertTrue((bool) $sub->fresh()->notify_dzikir_daily);

        config([
            'services.webpush.public_key' => $keys['publicKey'],
            'services.webpush.private_key' => $keys['privateKey'],
        ]);

        $this->artisan('app:send-dzikir-hadith-reminder', ['period' => 'pagi'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('push_campaigns', [
            'target_group' => 'dzikir_pagi',
            'target_url' => '/ibadah?tab=dzikir',
        ]);

        $this->artisan('app:check-prayer-reminders')
            ->assertExitCode(0);
    }

    public function test_detect_city_api_matches_gps_coordinates_to_kemenag_city(): void
    {
        Http::fake([
            'api.myquran.com/v2/sholat/kota/semua' => Http::response([
                'status' => true,
                'data' => [
                    ['id' => '1407', 'lokasi' => 'KAB. CILACAP'],
                    ['id' => '1402', 'lokasi' => 'KAB. BANYUMAS'],
                ],
            ]),
            'nominatim.openstreetmap.org/*' => Http::response([
                'address' => [
                    'county' => 'Kabupaten Banyumas',
                    'state' => 'Jawa Tengah',
                ],
            ]),
            'api.myquran.com/v2/sholat/jadwal/1402/*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => '1402',
                    'lokasi' => 'KAB. BANYUMAS',
                    'daerah' => 'JAWA TENGAH',
                    'jadwal' => [
                        'imsak' => '03:54',
                        'subuh' => '04:04',
                        'dzuhur' => '11:41',
                        'ashar' => '15:07',
                        'maghrib' => '17:54',
                        'isya' => '19:09',
                    ],
                ],
            ]),
        ]);

        $this->getJson('/api/islamic/detect-city?lat=-7.4244&lng=109.2302')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('city.id', '1402')
            ->assertJsonPath('city.lokasi', 'KAB. BANYUMAS')
            ->assertJsonPath('schedule.timezone_label', 'WIB');
    }
}
