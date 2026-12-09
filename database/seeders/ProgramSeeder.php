<?php

namespace Database\Seeders;

use App\Models\FundCategory;
use App\Models\Program;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        $categories = FundCategory::pluck('id', 'code');

        $programs = [
            [
                'code' => 'PRG-YTM',
                'category_code' => 'ZKT',
                'title' => 'Santunan Anak Yatim',
                'description' => "Program pemenuhan kebutuhan pendidikan, gizi, dan biaya hidup bulanan bagi anak-anak yatim dan dhuafa di wilayah Kabupaten Cilacap.\n\nSetiap donasi Anda disalurkan secara transparan dan akuntabel sesuai prinsip syariah PSAK 109 untuk mencetak generasi yatim yang berdaya dan berakhlak mulia.",
                'prayer_text_template' => "Assalamu'alaikum Bapak/Ibu {nama}, jazakumullahu khairan katsiran atas santunan sebesar {nominal} untuk program {program}.\n\nSemoga Allah melapangkan rezeki Bapak/Ibu {nama}, melindungi keluarga, dan menjadikan kepedulian ini sebagai sebab dekatnya kita bersama Rasulullah SAW di surga. Aamiin.",
                'target_amount' => 100000000,
                'is_featured' => true,
                'status' => 'active',
            ],
            [
                'code' => 'PRG-AIR',
                'category_code' => 'WKF',
                'title' => 'Air Bersih',
                'description' => "Pembangunan sumur bor, instalasi pipa, dan fasilitas sanitasi air bersih bagi desa-desa rawan kekeringan di Cilacap Barat dan sekitarnya.\n\nAir bersih menjadi wakaf jariyah yang terus mengalirkan pahala bagi para muwakif dan membawa kesehatan bagi ratusan kepala keluarga.",
                'prayer_text_template' => "Assalamu'alaikum Bapak/Ibu {nama}, terima kasih atas wakaf sebesar {nominal} untuk program {program}.\n\nSebagaimana mengalirnya air bersih bagi warga yang membutuhkan, semoga Allah mengalirkan pahala jariyah tanpa henti untuk Bapak/Ibu {nama} beserta keluarga. Aamiin.",
                'target_amount' => 150000000,
                'is_featured' => true,
                'status' => 'active',
            ],
            [
                'code' => 'PRG-BDH',
                'category_code' => 'INF',
                'title' => 'Bedah Rumah',
                'description' => "Renovasi rumah tidak layak huni (RTLH) milik keluarga dhuafa, lansia sebatang kara, dan pekerja rentan di Kabupaten Cilacap agar lebih aman, sehat, dan bermartabat.",
                'prayer_text_template' => "Assalamu'alaikum Bapak/Ibu {nama}, jazakumullahu khairan atas infak terbaik sebesar {nominal} untuk program {program}.\n\nSemoga Allah membangunkan rumah yang penuh keberkahan di dunia dan istana di surga bagi Bapak/Ibu {nama}. Aamiin.",
                'target_amount' => 75000000,
                'is_featured' => false,
                'status' => 'active',
            ],
            [
                'code' => 'PRG-JMT',
                'category_code' => 'INF',
                'title' => 'Jumat Berkah',
                'description' => "Gerakan berbagi paket nasi sehat dan bergizi setiap hari Jumat bagi jamaah masjid, pekerja harian lepas, tukang becak, pemulung, serta pasien dan penunggu rumah sakit di Cilacap.",
                'prayer_text_template' => "Assalamu'alaikum Bapak/Ibu {nama}, jazakumullahu khairan atas sedekah sebesar {nominal} untuk program {program}.\n\nSemoga setiap butir makanan yang dinikmati menjadi saksi kebaikan, kesehatan, dan keberkahan bagi Bapak/Ibu {nama} sekeluarga. Aamiin.",
                'target_amount' => 30000000,
                'is_featured' => false,
                'status' => 'active',
            ],
            [
                'code' => 'PRG-TKJ',
                'category_code' => 'INF',
                'title' => 'Takjil Ramadan',
                'description' => "Penyediaan hidangan berbuka puasa sehat bagi santri penghafal Al-Qur'an, musafir, dan masyarakat prasejahtera di pelosok Cilacap.",
                'prayer_text_template' => "Assalamu'alaikum Bapak/Ibu {nama}, terima kasih atas donasi sebesar {nominal} untuk program {program}.\n\nSemoga Allah menganugerahkan pahala seperti orang yang berpuasa tanpa mengurangi pahala mereka sedikit pun kepada Bapak/Ibu {nama}. Aamiin.",
                'target_amount' => 40000000,
                'is_featured' => false,
                'status' => 'active',
            ],
            [
                'code' => 'PRG-BNC',
                'category_code' => 'DSKL',
                'title' => 'Tanggap Bencana Alam',
                'description' => "Aksi cepat tanggap darurat kemanusiaan untuk bencana banjir, tanah longsor, dan kekeringan di Cilacap dan Indonesia berupa paket logistik pangan, selimut, obat-obatan, dan evakuasi.",
                'prayer_text_template' => "Assalamu'alaikum Bapak/Ibu {nama}, jazakumullahu khairan atas kepedulian sebesar {nominal} untuk program {program}.\n\nSemoga Allah membalas dengan perlindungan dari segala musibah dan mengaruniakan keselamatan bagi Bapak/Ibu {nama} beserta keluarga. Aamiin.",
                'target_amount' => 120000000,
                'is_featured' => true,
                'status' => 'active',
            ],
        ];

        foreach ($programs as $item) {
            $categoryId = $categories[$item['category_code']] ?? $categories->first();

            Program::updateOrCreate(
                ['code' => $item['code']],
                [
                    'category_id' => $categoryId,
                    'title' => $item['title'],
                    'slug' => Str::slug($item['title']),
                    'description' => $item['description'],
                    'prayer_text_template' => $item['prayer_text_template'],
                    'target_amount' => $item['target_amount'],
                    'start_date' => now('Asia/Jakarta')->startOfYear()->toDateString(),
                    'end_date' => now('Asia/Jakarta')->endOfYear()->toDateString(),
                    'is_featured' => $item['is_featured'],
                    'status' => $item['status'],
                ]
            );
        }
    }
}
