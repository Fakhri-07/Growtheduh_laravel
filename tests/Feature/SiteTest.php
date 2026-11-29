<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(ContentSeeder::class);
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/tentang-kami', '/layanan', '/layanan/konseling-profesional', '/tim', '/tim/tri-wisda',
            '/artikel', '/artikel?q=anak&kategori=parenting', '/ulasan', '/kontak', '/kebijakan-privasi',
            '/syarat-layanan', '/sitemap.xml', '/robots.txt'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_homepage_uses_configured_whatsapp_number(): void
    {
        $this->get('/')->assertSee('https://wa.me/6289524141255', false)->assertSee('GROWTHEDUH');
    }

    public function test_unknown_and_draft_pages_return_404(): void
    {
        $this->get('/layanan/tidak-ada')->assertNotFound();
        $this->get('/halaman-acak')->assertNotFound();
        // The seeded sample article is a draft and must never be public.
        $this->get('/artikel/contoh-panduan-format-artikel')->assertNotFound();
    }

    public function test_scheduled_article_is_hidden_until_its_date(): void
    {
        Article::query()->create(['slug' => 'nanti', 'title' => 'Artikel Terjadwal', 'content' => str_repeat('isi ', 30),
            'status' => 'published', 'published_at' => now()->addDay()]);
        $this->get('/artikel/nanti')->assertNotFound();

        Article::query()->where('slug', 'nanti')->update(['published_at' => now()->subMinute()]);
        $this->get('/artikel/nanti')->assertOk()->assertSee('Artikel Terjadwal');
    }

    public function test_article_markdown_strips_raw_html(): void
    {
        Article::query()->create(['slug' => 'aman', 'title' => 'Aman', 'status' => 'published', 'published_at' => now()->subHour(),
            'content' => "Halo **dunia**\n\n<script>alert('x')</script>\n\n[klik](javascript:alert(1))"]);
        $this->get('/artikel/aman')->assertOk()
            ->assertSee('<strong>dunia</strong>', false)
            ->assertDontSee("<script>alert('x')</script>", false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_approved_reviews_are_public(): void
    {
        $review = new Testimonial(['display_name' => 'Bapak A.', 'rating' => 4, 'content' => 'Pengalaman yang baik.', 'consent_publication' => true]);
        $review->status = 'approved';
        $review->save();

        $this->get('/ulasan')->assertSee('Pengalaman yang baik.')->assertSee('Bapak A.');
    }

    public function test_admin_panel_requires_admin_flag(): void
    {
        $this->get('/admin')->assertRedirect('/login'); // unified login (was /admin/login)

        $member = User::factory()->create(['is_admin' => false]);
        $this->actingAs($member)->get('/admin')->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/testimonials')->assertOk();
        $this->actingAs($admin)->get('/admin/articles/create')->assertOk();
    }
}
