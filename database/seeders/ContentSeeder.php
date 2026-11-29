<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Faq;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;

/**
 * Approved GROWTHEDUH content (brand booklet + information confirmed by
 * GROWTHEDUH). Safe to re-run: existing rows are not overwritten.
 *
 * Deliberately NOT seeded: testimonials (must come from real clients),
 * published articles, prices, address.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::query()->firstOrCreate(['id' => 1], [
            'brand_name' => 'GROWTHEDUH',
            'tagline' => 'Tempat Bertumbuh, Memahami Diri, dan Menemukan Solusi Bersama.',
            'whatsapp_number' => '089524141255',
            'whatsapp_message' => 'Halo GROWTHEDUH, saya ingin bertanya mengenai layanan konsultasi psikologi. Boleh saya mendapatkan informasi lebih lanjut?',
            'email' => 'growtheduh@gmail.com',
            'instagram_url' => 'https://www.instagram.com/growtheduh',
            'tiktok_url' => 'https://www.tiktok.com/@growtheduh_official',
            'hero_headline' => 'Tempat Bertumbuh, Memahami Diri, dan Menemukan Solusi Bersama.',
            'hero_description' => 'GROWTHEDUH hadir sebagai platform pengembangan diri dan layanan psikologis yang membantu individu bertumbuh, memahami diri, serta menemukan solusi terbaik dalam menghadapi berbagai tantangan kehidupan.',
            'about_intro' => 'GROWTHEDUH hadir sebagai platform pengembangan diri dan layanan psikologis yang membantu individu bertumbuh, memahami diri, serta menemukan solusi terbaik dalam menghadapi berbagai tantangan kehidupan.',
            'vision' => 'Membangun budaya peduli kesehatan mental melalui edukasi dan layanan psikologi yang inklusif dan berbasis ilmu.',
            'mission' => implode("\n", [
                'Menyediakan konten edukasi psikologi melalui media digital yang akurat, mudah dipahami, dan relevan dengan kehidupan sehari-hari, yang bertujuan menjangkau berbagai kalangan masyarakat dan meningkatkan kesadaran tentang pentingnya kesehatan mental.',
                'Mengangkat isu kesehatan mental dan menciptakan ruang diskusi yang aman yang sering dialami masyarakat agar lebih dipahami.',
                'Memberikan layanan profesional psikologi dengan berkolaborasi bersama psikolog, akademisi, organisasi serta komunitas yang responsif, aman, dan berorientasi pada kebutuhan anak, remaja, dewasa serta keluarga, untuk menyebarkan pengetahuan psikologi yang terpercaya.',
                'Mendukung orang tua dalam memahami, menerima, dan mengoptimalkan potensi anak, baik anak dengan perkembangan tipikal maupun anak berkebutuhan khusus (ABK), melalui layanan deteksi dan pemantauan tumbuh kembang secara profesional.',
            ]),
            'footer_description' => 'Platform pengembangan diri dan layanan psikologis untuk membantu Anda bertumbuh, memahami diri, dan menemukan solusi bersama.',
            'emergency_info' => 'Jika Anda atau orang di sekitar Anda berada dalam kondisi darurat atau memiliki pikiran untuk menyakiti diri sendiri, segera hubungi layanan darurat 112, datangi IGD rumah sakit terdekat, atau hubungi layanan kesehatan jiwa resmi di wilayah Anda. Website ini bukan layanan krisis.',
        ]);

        TeamMember::query()->firstOrCreate(['slug' => 'tri-wisda'], [
            'full_name' => 'Tri Wisda, S.Psi., M.Psi.',
            'professional_title' => 'Psikolog (Kekhususan Klinis Anak)',
            'portrait_path' => 'images/tri-wisda.jpg',
            'education' => "S1 Psikologi – UIN Sunan Gunung Djati Bandung\nS2 Profesi Psikologi – Universitas Sumatera Utara",
            'specializations' => "Psikologi klinis anak\nTumbuh kembang anak\nPendampingan anak berkebutuhan khusus\nKonsultasi orang tua dan keluarga",
            'experience' => "Psychologist di Klinik Khalifa Medika\nAssociate Psychologist di Fiqih Pernikahan\nFounder dan Psychologist di GROWTHEDUH",
            'qualifications' => 'SILP: SILP-C6F23C2EEE73',
            'is_featured' => true,
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $services = [
            ['konseling-profesional', 'Konseling Profesional', 'message-circle-heart',
                'Ruang aman untuk bercerita dan memahami diri, mulai dari tumbuh kembang anak hingga tantangan remaja dan dewasa.',
                'Layanan konseling yang mendampingi individu dalam memahami permasalahan yang sedang dihadapi dan menemukan langkah yang sesuai untuk bertumbuh.',
                "Konseling tumbuh kembang anak / ABK\nKonseling remaja dan dewasa\nKonseling pendidikan dan karir\nPendampingan kesehatan mental dan pengembangan diri"],
            ['konseling-pernikahan-dan-keluarga', 'Konseling Pernikahan dan Keluarga', 'users',
                'Pendampingan bagi pasangan dan keluarga untuk membangun komunikasi serta hubungan yang lebih sehat.',
                'Layanan pendampingan yang membantu pasangan dan keluarga memahami dinamika hubungan, memperbaiki komunikasi, dan menata pola pengasuhan.',
                "Pendampingan pasangan dan keluarga\nKomunikasi dan pengasuhan\nMembangun hubungan yang lebih sehat"],
            ['pendampingan-anak-berkebutuhan-khusus', 'Pendampingan Anak Berkebutuhan Khusus', 'sprout',
                'Asesmen dan pendampingan untuk memahami potensi serta kebutuhan perkembangan setiap anak.',
                'Layanan pendampingan bagi anak berkebutuhan khusus (ABK) dan keluarganya untuk memahami potensi serta kebutuhan perkembangan anak.',
                "Asesmen dan pendampingan\nMemahami potensi dan kebutuhan perkembangan\nLayanan shadow teacher (sesuai ketersediaan)"],
            ['layanan-asesmen-psikologi', 'Layanan Asesmen Psikologi', 'clipboard-check',
                'Asesmen untuk mengenali kondisi, minat, bakat, dan kesiapan sebagai dasar langkah selanjutnya.',
                'Layanan asesmen psikologi untuk membantu memperoleh gambaran yang lebih jelas mengenai kondisi, potensi, dan kebutuhan individu.',
                "Asesmen ABK\nSkrining tumbuh kembang anak\nMinat bakat dan pengembangan diri\nTes kesiapan sekolah TK dan SD"],
            ['konseling-online-dan-offline', 'Konseling Online dan Offline', 'monitor-smartphone',
                'Pilihan sesi konseling secara daring maupun tatap muka sesuai kebutuhan dan kenyamanan Anda.',
                'Layanan konseling dapat dilakukan secara online maupun offline. Silakan hubungi admin untuk informasi ketersediaan jadwal dan format sesi.',
                null],
            ['layanan-hrd', 'Layanan HRD', 'briefcase',
                'Dukungan psikologi untuk kebutuhan organisasi dan pengembangan sumber daya manusia.',
                'Layanan psikologi untuk mendukung kebutuhan organisasi terkait sumber daya manusia. Detail cakupan layanan dapat ditanyakan langsung kepada admin.',
                null],
        ];
        foreach ($services as $i => [$slug, $title, $icon, $summary, $description, $items]) {
            Service::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'icon' => $icon,
                'summary' => $summary,
                'description' => $description,
                'items' => $items,
                'whatsapp_message' => "Halo GROWTHEDUH, saya ingin bertanya mengenai layanan {$title}. Boleh saya mendapatkan informasi lebih lanjut?",
                'is_published' => true,
                'sort_order' => $i + 1,
            ]);
        }

        $categories = ['Kesehatan Mental', 'Tumbuh Kembang Anak', 'Parenting', 'Pengembangan Diri', 'Hubungan dan Keluarga', 'Pendidikan dan Karir'];
        foreach ($categories as $i => $name) {
            ArticleCategory::query()->firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name, 'sort_order' => $i + 1]);
        }

        $faqs = [
            ['Bagaimana cara memulai konsultasi dengan GROWTHEDUH?', 'Silakan hubungi admin GROWTHEDUH melalui tombol WhatsApp di website ini. Admin akan membantu menjelaskan layanan yang sesuai dengan kebutuhan Anda serta informasi jadwal yang tersedia.'],
            ['Apakah layanan tersedia secara online dan offline?', 'Ya. GROWTHEDUH menyediakan pilihan konseling secara online maupun offline. Ketersediaan format sesi dapat ditanyakan langsung kepada admin.'],
            ['Apakah cerita dan data saya dijaga kerahasiaannya?', 'GROWTHEDUH menjunjung tinggi kerahasiaan. Informasi yang Anda sampaikan dalam sesi layanan tidak dipublikasikan. Mohon tidak menuliskan informasi pribadi atau kondisi kesehatan secara detail di formulir publik seperti ulasan.'],
            ['Berapa biaya layanan di GROWTHEDUH?', 'Informasi biaya bergantung pada jenis layanan yang dibutuhkan. Silakan hubungi admin melalui WhatsApp untuk mendapatkan informasi terbaru.'],
            ['Apakah artikel di website ini dapat menggantikan konsultasi?', 'Tidak. Artikel di website ini bersifat edukatif dan tidak menggantikan konsultasi dengan tenaga profesional. Untuk kebutuhan yang spesifik, silakan berkonsultasi secara langsung.'],
        ];
        foreach ($faqs as $i => [$question, $answer]) {
            Faq::query()->firstOrCreate(['question' => $question], ['answer' => $answer, 'is_published' => true, 'sort_order' => $i + 1]);
        }

        // A DRAFT formatting guide for admins (never public).
        Article::query()->firstOrCreate(['slug' => 'contoh-panduan-format-artikel'], [
            'title' => '[CONTOH] Panduan Format Artikel',
            'excerpt' => 'Draf contoh untuk admin: cara menulis artikel dengan format Markdown. Jangan dipublikasikan.',
            'content' => "Ini adalah **draf contoh** untuk membantu admin memahami format penulisan. Hapus artikel ini setelah tidak dibutuhkan.\n\n## Subjudul\n\nGunakan `##` untuk subjudul dan `###` untuk sub-subjudul.\n\n- Daftar poin menggunakan tanda minus\n- Teks **tebal** dan *miring*\n\n> Kutipan ditulis dengan tanda lebih besar (>).\n\nSemua artikel edukatif perlu ditinjau oleh tim GROWTHEDUH sebelum dipublikasikan.",
            'status' => 'draft',
            'author_name' => 'Tim GROWTHEDUH',
        ]);
    }
}
