{{-- NOTE for GROWTHEDUH: have these terms reviewed by a legal adviser. --}}
@php $brand = $settings->brand_name; @endphp
<x-layouts.site title="Syarat Layanan" description="Syarat penggunaan website GROWTHEDUH.">
    <x-page-header eyebrow="Informasi" title="Syarat Layanan" :description="'Dengan mengakses website '.$brand.', Anda menyetujui syarat penggunaan berikut.'" />
    <section class="py-12 sm:py-16">
        <div class="container-page max-w-3xl">
            <p class="text-sm text-muted">Terakhir diperbarui: 26 November 2026</p>
            <div class="prose-growth prose-base mt-6 sm:prose-lg">
                <h2>1. Sifat informasi</h2>
                <p>Seluruh konten di website ini, termasuk artikel, bersifat <strong>edukatif dan informatif</strong>. Konten tersebut tidak menggantikan konsultasi, asesmen, diagnosis, maupun penanganan oleh tenaga profesional.</p>

                <h2>2. Bukan layanan darurat</h2>
                <p>Website dan kanal komunikasi {{ $brand }} bukan layanan krisis. Jika Anda atau orang di sekitar Anda berada dalam kondisi darurat, segera hubungi <strong>112</strong>, datangi IGD rumah sakit terdekat, atau hubungi layanan kesehatan jiwa resmi di wilayah Anda.</p>

                <h2>3. Hasil layanan</h2>
                <p>Setiap proses konseling dan pendampingan bersifat individual. {{ $brand }} tidak menjanjikan atau menjamin hasil tertentu dari layanan yang diberikan.</p>

                <h2>4. Informasi layanan</h2>
                <p>Informasi mengenai jenis layanan, biaya, jadwal, dan lokasi dapat berubah. Informasi terbaru dapat diperoleh langsung melalui admin {{ $brand }}.</p>

                <h2>5. Ulasan pengguna</h2>
                <ul>
                    <li>Ulasan harus berdasarkan pengalaman pribadi yang jujur dan tidak memuat informasi pribadi pihak lain.</li>
                    <li>Ulasan tidak boleh mengandung ujaran kebencian, fitnah, promosi, atau konten yang melanggar hukum.</li>
                    <li>{{ $brand }} berhak meninjau, menolak, atau menghapus ulasan yang tidak sesuai ketentuan.</li>
                    <li>Label “klien terverifikasi” hanya diberikan setelah verifikasi oleh admin.</li>
                </ul>

                <h2>6. Hak kekayaan intelektual</h2>
                <p>Logo, nama, dan konten website ini merupakan milik {{ $brand }}. Konten artikel boleh dibagikan dengan mencantumkan tautan ke sumber aslinya.</p>

                <h2>7. Tautan pihak ketiga</h2>
                <p>Website ini memuat tautan ke platform pihak ketiga seperti WhatsApp, Instagram, dan TikTok. Penggunaan platform tersebut tunduk pada ketentuan masing-masing.</p>

                <h2>8. Perubahan</h2>
                <p>Syarat ini dapat diperbarui sewaktu-waktu. Tanggal pembaruan terakhir tercantum di bagian atas halaman.</p>
            </div>
        </div>
    </section>
</x-layouts.site>
