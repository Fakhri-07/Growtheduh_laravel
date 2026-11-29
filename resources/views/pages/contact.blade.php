<x-layouts.site title="Kontak" description="Hubungi GROWTHEDUH melalui WhatsApp, email, Instagram, atau TikTok untuk informasi layanan psikologi dan konsultasi.">
    <x-page-header eyebrow="Kontak" title="Hubungi GROWTHEDUH" description="Cara tercepat untuk bertanya mengenai layanan adalah melalui WhatsApp admin. Kami akan membantu Anda menemukan layanan yang sesuai.">
        <x-wa-button :href="$settings->whatsappUrl()" size="lg" />
    </x-page-header>
    <section class="py-12 sm:py-16">
        <div class="container-page space-y-10">
            <x-contact-panel />
            <x-emergency-notice />
        </div>
    </section>
    @if ($faqs->isNotEmpty())
        <section id="faq" class="border-t border-line bg-white py-16 sm:py-20" aria-labelledby="judul-faq">
            <div class="container-page grid gap-10 lg:grid-cols-12">
                <div data-reveal class="lg:col-span-4">
                    <p class="eyebrow">FAQ</p>
                    <h2 id="judul-faq" class="heading-display mt-3 text-3xl">Pertanyaan umum</h2>
                    <p class="mt-3 text-muted">Jawaban singkat atas pertanyaan yang sering kami terima.</p>
                    <a href="{{ route('services.index') }}" class="btn-ghost mt-6 -ml-3">Lihat layanan <x-ui-icon name="arrow-right" class="h-4 w-4" /></a>
                </div>
                <div class="lg:col-span-8"><x-faq-list :faqs="$faqs" /></div>
            </div>
        </section>
    @endif
</x-layouts.site>
