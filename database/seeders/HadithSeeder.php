<?php

namespace Database\Seeders;

use App\Models\Hadith;
use Illuminate\Database\Seeder;

class HadithSeeder extends Seeder
{
    public function run(): void
    {
        $hadiths = [
            [
                'title' => 'Sedekah Tidak Mengurangi Harta',
                'narrator' => 'HR. Muslim No. 2588',
                'category' => 'Sedekah & Infak',
                'arabic_text' => 'مَا نَقَصَتْ صَدَقَةٌ مِنْ مَالٍ',
                'latin_text' => 'Mā naqaṣat ṣadaqatun min māl.',
                'translation' => 'Sedekah itu tidak akan mengurangi harta sedikit pun.',
            ],
            [
                'title' => 'Keutamaan Niat',
                'narrator' => 'HR. Bukhari & Muslim',
                'category' => 'Hadits Arba\'in',
                'arabic_text' => 'إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ، وَإِنَّمَا لِكُلِّ امْرِئٍ مَا نَوَى',
                'latin_text' => 'Innamal-a‘mālu bin-niyyāt, wa innamā likullimri’in mā nawā.',
                'translation' => 'Sesungguhnya setiap amal perbuatan tergantung pada niatnya, dan setiap orang hanya mendapatkan sesuai dengan apa yang ia niatkan.',
            ],
            [
                'title' => 'Sebaik-baik Manusia yang Bermanfaat',
                'narrator' => 'HR. Ahmad & Thabrani',
                'category' => 'Akhlak & Sosial',
                'arabic_text' => 'خَيْرُ النَّاسِ أَنْفَعُهُمْ لِلنَّاسِ',
                'latin_text' => 'Khairun-nāsi anfa‘uhum lin-nās.',
                'translation' => 'Sebaik-baik manusia adalah yang paling bermanfaat bagi manusia lainnya.',
            ],
            [
                'title' => 'Menyantuni Anak Yatim',
                'narrator' => 'HR. Bukhari No. 5304',
                'category' => 'Sedekah & Infak',
                'arabic_text' => 'أَنَا وَكَافِلُ الْيَتِيمِ فِي الْجَنَّةِ هَكَذَا',
                'latin_text' => 'Anā wa kāfilul-yatīmi fil-jannati hākażā.',
                'translation' => 'Aku dan orang yang menanggung anak yatim kedudukannya di surga seperti ini (beliau mengisyaratkan jari telunjuk dan jari tengah).',
            ],
            [
                'title' => 'Senyum adalah Sedekah',
                'narrator' => 'HR. Tirmidzi No. 1956',
                'category' => 'Akhlak & Sosial',
                'arabic_text' => 'تَبَسُّمُكَ فِي وَجْهِ أَخِيكَ لَكَ صَدَقَةٌ',
                'latin_text' => 'Tabassumuka fī wajhi akhīka laka ṣadaqah.',
                'translation' => 'Senyummu di hadapan saudaramu adalah sedekah bagimu.',
            ],
            [
                'title' => 'Sebaik-baik Kalian yang Belajar Al-Qur\'an',
                'narrator' => 'HR. Bukhari No. 5027',
                'category' => 'Al-Qur\'an & Ilmu',
                'arabic_text' => 'خَيْرُكُمْ مَنْ تَعَلَّمَ الْقُرْآنَ وَعَلَّمَهُ',
                'latin_text' => 'Khairukum man ta‘allamal-Qur’āna wa ‘allamah.',
                'translation' => 'Sebaik-baik kalian adalah orang yang mempelajari Al-Qur\'an dan mengajarkannya.',
            ],
            [
                'title' => 'Tangan di Atas Lebih Baik',
                'narrator' => 'HR. Bukhari & Muslim',
                'category' => 'Sedekah & Infak',
                'arabic_text' => 'الْيَدُ الْعُلْيَا خَيْرٌ مِنَ الْيَدِ السُّفْلَى',
                'latin_text' => 'Al-yadul-‘ulyā khairun minal-yadis-suflā.',
                'translation' => 'Tangan yang di atas (yang memberi) lebih baik daripada tangan yang di bawah (yang meminta).',
            ],
            [
                'title' => 'Meringankan Kesulitan Sesama',
                'narrator' => 'HR. Muslim No. 2699',
                'category' => 'Akhlak & Sosial',
                'arabic_text' => 'مَنْ نَفَّسَ عَنْ مُؤْمِنٍ كُرْبَةً مِنْ كُرَبِ الدُّنْيَا نَفَّسَ اللَّهُ عَنْهُ كُرْبَةً مِنْ كُرَبِ يَوْمِ الْقِيَامَةِ',
                'latin_text' => 'Man naffasa ‘an mu’minin kurbatan min kurabid-dunyā naffasallāhu ‘anhu kurbatan min kurabi yaumil-qiyāmah.',
                'translation' => 'Barangsiapa melapangkan satu kesusahan seorang mukmin di dunia, niscaya Allah akan melapangkan darinya satu kesusahan di hari kiamat.',
            ],
            [
                'title' => 'Kesucian Bagian dari Iman',
                'narrator' => 'HR. Muslim No. 223',
                'category' => 'Hadits Arba\'in',
                'arabic_text' => 'الطُّهُورُ شَطْرُ الإِيمَانِ',
                'latin_text' => 'Aṭ-ṭuhūru syaṭrul-īmān.',
                'translation' => 'Kesucian (kebersihan) adalah sebagian dari iman.',
            ],
            [
                'title' => 'Amal yang Paling Dicintai Allah',
                'narrator' => 'HR. Bukhari & Muslim',
                'category' => 'Ibadah & Istiqamah',
                'arabic_text' => 'أَحَبُّ الأَعْمَالِ إِلَى اللَّهِ أَدْوَمُهَا وَإِنْ قَلَّ',
                'latin_text' => 'Aḥabbul-a‘māli ilallāhi adwamuhā wa in qall.',
                'translation' => 'Amalan yang paling dicintai Allah adalah amalan yang paling rutin (istiqamah) dilakukan meskipun sedikit.',
            ],
            [
                'title' => 'Penyayang akan Disayangi Allah',
                'narrator' => 'HR. Abu Dawud & Tirmidzi',
                'category' => 'Akhlak & Sosial',
                'arabic_text' => 'الرَّاحِمُونَ يَرْحَمُهُمُ الرَّحْمَنُ',
                'latin_text' => 'Ar-rāḥimūna yarḥamuhumur-Raḥmān.',
                'translation' => 'Orang-orang yang penyayang akan disayangi oleh Allah Yang Maha Penyayang.',
            ],
            [
                'title' => 'Menjaga Lisan atau Berkata Baik',
                'narrator' => 'HR. Bukhari & Muslim',
                'category' => 'Hadits Arba\'in',
                'arabic_text' => 'مَنْ كَانَ يُؤْمِنُ بِاللَّهِ وَالْيَوْمِ الآخِرِ فَلْيَقُلْ خَيْرًا أَوْ لِيَصْمُتْ',
                'latin_text' => 'Man kāna yu’minu billāhi wal-yaumil-ākhiri falyaqul khairan au liyaṣmut.',
                'translation' => 'Barangsiapa beriman kepada Allah dan hari akhir, hendaklah ia berkata yang baik atau diam.',
            ],
        ];

        foreach ($hadiths as $item) {
            Hadith::updateOrCreate(
                ['title' => $item['title']],
                [
                    ...$item,
                    'is_memorization_target' => true,
                ]
            );
        }
    }
}
