<?php

namespace App\Support;

/** Fixed brand copy from the GROWTHEDUH brief. */
class Content
{
    /** "Why choose GROWTHEDUH" points (icon = Lucide name). */
    public static function approach(): array
    {
        return [
            ['icon' => 'shield-check', 'title' => 'Layanan Profesional', 'text' => 'Layanan psikologi yang dijalankan secara profesional dan bertanggung jawab.'],
            ['icon' => 'heart-handshake', 'title' => 'Pendekatan Empatik', 'text' => 'Kami mendengarkan dengan hangat dan tanpa menghakimi, sehingga Anda merasa aman untuk bercerita.'],
            ['icon' => 'lock', 'title' => 'Kerahasiaan Terjaga', 'text' => 'Cerita dan informasi pribadi Anda diperlakukan dengan penuh kerahasiaan.'],
            ['icon' => 'monitor-smartphone', 'title' => 'Online & Offline', 'text' => 'Fleksibel memilih sesi daring maupun tatap muka sesuai kebutuhan dan kenyamanan Anda.'],
            ['icon' => 'book-open', 'title' => 'Edukasi Berbasis Ilmu', 'text' => 'Konten edukasi disusun dengan merujuk pada ilmu psikologi dan ditinjau oleh tim GROWTHEDUH.'],
        ];
    }
}
