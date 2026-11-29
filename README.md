# GROWTHEDUH — Laravel + MySQL

Professional profile website for GROWTHEDUH (Tri Wisda, S.Psi., M.Psi., Psikolog)
with services, articles, moderated reviews and an admin dashboard.

**Stack:** Laravel 13 · PHP 8.3+ · MySQL/MariaDB · Blade + Tailwind CSS 4 (Vite) ·
Filament 5 admin panel · Lucide icons.

Hosting guide: **[DEPLOY-CPANEL.md](DEPLOY-CPANEL.md)**.

---

## Run on your computer (Laragon)

1. Start **Laragon** → **Start All** (starts MySQL).
2. In a terminal inside this folder:

   ```bash
   composer install
   npm install
   copy .env.example .env          # then set APP_ENV=local, APP_DEBUG=true, APP_URL=http://127.0.0.1:8000,
                                   # DB_HOST=127.0.0.1, DB_DATABASE=growtheduh, DB_USERNAME=root, DB_PASSWORD=
   php artisan key:generate
   php artisan migrate --seed      # tables + GROWTHEDUH content
   php artisan admin:create        # your admin login
   npm run build
   php artisan serve
   ```
3. Open http://127.0.0.1:8000 — admin at http://127.0.0.1:8000/admin.

> If `php artisan serve` crashes with "Failed to extract the request port", your PHP
> prints SNMP warnings. Use the built-in server instead:
> `cd public && php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`

Run the automated tests: `php artisan test`.

## Admin dashboard (`/admin`)

| Menu | What you can do |
|---|---|
| Profil & Tim | Edit Tri Wisda's profile (photo, education, expertise, experience, certification) and add team members |
| Layanan | Add/edit services, order by drag-and-drop, hide/show, optional price/duration/location |
| Artikel | Write articles (Markdown editor), draft / publish / schedule, image, categories, SEO |
| Kategori artikel | Manage article categories |
| FAQ | Questions & answers, drag-and-drop order |
| Moderasi ulasan | Approve / reject / verify / delete reviews (new ones wait as "Menunggu") |
| Pengaturan situs | Brand, WhatsApp number, email, social links, address, hours, homepage text, vision, mission, footer |

Create more admins: `php artisan admin:create someone@example.com`.

## Where things are

```
app/Http/Controllers/   SiteController (pages), ReviewController (review form)
app/Models/             SiteSetting, TeamMember, Service, Article, ArticleCategory, Testimonial, Faq
app/Filament/           Admin panel screens
app/Support/            WhatsApp links, icon registry (Nav), media helpers, brand copy
resources/views/        Blade pages (pages/), components (components/), partials/
resources/css/app.css   Design tokens (colours), animations, components
resources/js/app.js     Scroll animations, mobile menu, carousel, star rating
database/               Migrations + ContentSeeder (approved GROWTHEDUH content)
deploy/                 build-package.ps1, database export, cPanel zip
public/images/          Logo, portrait, social image
public/uploads/         Images uploaded in the admin (not in Git)
```

**Icons:** site icons come from `App\Support\Nav::icon()` and service icons from
`Nav::serviceIcons()` — change them there to use GROWTHEDUH's own icons.

## Security & privacy

- Reviews are always saved as **pending**; visitors cannot approve or verify them.
- Spam protection: hidden honeypot field + max 3 reviews per 10 minutes per visitor.
- Only users with `is_admin = 1` can open `/admin`.
- Article Markdown is rendered without raw HTML (no script injection).
- No booking, payment, diagnosis or counselling records are stored.
