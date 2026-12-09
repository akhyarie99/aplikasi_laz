<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'super_admin')->first() ?? User::first();
        if (! $admin) {
            return;
        }

        Announcement::updateOrCreate(
            ['slug' => 'jumat-berkah-baca-al-kahfi-yasin-dan-sedekah'],
            [
                'title' => 'Jumat Berkah: Baca Surat Al-Kahfi, Yasin & Sedekah Terbaik',
                'category' => 'Kajian',
                'excerpt' => "Assalamu'alaikum Sahabat Dermawan, mari hidupkan hari Jumat dengan membaca Surat Al-Kahfi, Yasin, memperbanyak shalawat, dan bersedekah.",
                'content' => "Hari Jumat adalah sayyidul ayyam (penghulu segala hari). Mari maksimalkan keberkahan hari ini dengan amalan sunnah:\n\n1. Membaca Surat Al-Kahfi agar diterangi cahaya kebaikan di antara dua Jumat.\n2. Membaca Surat Yasin & memperbanyak dzikir serta shalawat kepada Rasulullah SAW.\n3. Menyisihkan sedekah terbaik untuk membantu sesama melalui program Jumat Berkah LAZ Al Azhar Cilacap.\n\nSemoga Allah melapangkan rezeki, mengabulkan doa-doa kita, dan memberkahi keluarga kita semua. Aamiin.",
                'cta_label' => 'Sedekah Jumat Berkah',
                'cta_url' => '/program/jumat-berkah',
                'is_published' => true,
                'schedule_mode' => 'recurring',
                'recurrence_type' => 'weekly',
                'recurrence_day' => 5, // Jumat (0=Ahad .. 5=Jumat)
                'recurrence_time' => '06:30',
                'broadcast_channels' => ['push', 'whatsapp'],
                'broadcast_target_group' => 'all',
                'is_schedule_active' => true,
                'published_at' => now('Asia/Jakarta'),
                'created_by' => $admin->id,
            ]
        );
    }
}
