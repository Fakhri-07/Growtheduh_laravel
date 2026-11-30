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
| Moderasi ulasan | Approve / reject / verify / delete reviews (new ones wait as "Menunggu"); shows the psychologist and patient account, filter by psychologist |
| Pengaturan situs | Brand, WhatsApp number, email, social links, address, hours, homepage text, vision, mission, footer |
| Pengguna | Patients, psychologists and admins: create, edit, change role, activate/deactivate, approve or reject psychologists |

Create more admins: `php artisan admin:create someone@example.com`.

## Accounts & roles

One `users` table, three roles, and **one login page for everyone: `/login`**. The form has only
email + password; the role is read from the database (`is_admin` first, then `users.role`) and decides
where the user lands:

| Role | Lands on | How the account is made |
|---|---|---|
| Admin (`is_admin = 1`) | `/admin` | `php artisan admin:create` or Admin → Pengguna |
| Psychologist (`doctor`) | `/dokter/dashboard` | Admin → Pengguna → New, role *Psikolog* (no public sign-up) |
| Patient | `/pasien/dashboard` | Public sign-up at `/register` (always role *patient*) |

- Login checks happen **before** a session is created: wrong password, deactivated account,
  psychologist not (yet) verified, or an account without a valid role are refused with a message.
- A psychologist can sign in only when **active** and **verified** (Admin → Pengguna → *Setujui*).
  Revoking approval or deactivating an account signs the user out on their next page load.
- Admin panel: `/login` uses the same `web` guard as Filament, so admins arrive in `/admin` signed in.
  Guests opening `/admin` are sent to `/login`; signing out of the panel returns to `/login`.
  Filament's own `/admin/login` still works as a fallback. `/dokter/login` redirects to `/login`.
- `users.is_admin` still controls the Filament panel and is kept in sync with `role`.
- Profiles: `patient_profiles` (phone, birth date, city) and `doctor_profiles` (phone, specialization,
  STR/SIP, photo, verification, optional link to a public *Tim* profile). No health data.
- Forgot password: `/lupa-kata-sandi`. Emails need working `MAIL_*` settings in `.env`; with
  `MAIL_MAILER=log` (local) the reset link is written to `storage/logs/laravel.log`.

## Membership, counseling booking & SIMULATED payments

> **Development phase: every payment is a simulation.** "Bayar Sekarang" marks the transaction paid
> through `SimulatedPaymentGateway` — no money moves, no card/bank/OTP data is ever asked. Every
> transaction is stored with `is_simulated = true` and labelled "SIMULASI" on every screen and report.

**Premium membership (one-time purchase).** `/pasien/membership` → *Langganan* → payment summary →
*Bayar Sekarang* → Premium is active immediately (no admin approval). Default plan: *Premium Bulanan*,
Rp367.000 **including** 11% PPN (tax is extracted from the price, never added twice), 30 days — all
editable in Admin → Membership → *Paket membership*. Renewing before expiry starts after the current
period; after expiry it starts now. Expired Premium stops immediately (checked live), history is kept.
Admins can still grant (recorded as grants, never purchases), change the end date, or revoke — all logged.

**Counseling booking.** `/pasien/konseling` → service → psychologist (active + verified, assigned to the
service or all when none are assigned) → date & slot (`config/counseling.php`) → payment → booking
*confirmed*. The price per session (default Rp225.000) is set per service in Admin → Layanan; the price,
any Premium discount and the psychologist are frozen on the booking. An unpaid booking holds its slot for
30 minutes (Admin → Pengaturan situs), then expires (`counseling:expire-unpaid`, every 5 minutes).
After payment the patient gets a **WhatsApp button** to the official number from Admin → Pengaturan situs,
pre-filled with the booking code, psychologist, service and time (no personal data). Admins — or the
booking's psychologist from their dashboard — can add a Zoom / Google Meet link manually (no API).

**Revenue sharing (accounting only, no payouts).** Admin → Konseling & Keuangan → *Aturan bagi hasil*:
psychologist % + GROWTHEDUH % must equal 100; precedence psychologist+service → psychologist → service →
global. Each paid counseling transaction gets a frozen `doctor_earnings` snapshot; later rule changes never
alter it. Membership revenue is reported separately and never split. Reports: *Pendapatan psikolog*,
dashboard widget, *Transaksi (simulasi)* with CSV export, *Log keuangan* (all admin price/tax/rule/contact
changes).

**Starting data:** `php artisan db:seed --class=MembershipPlanSeeder` and
`php artisan db:seed --class=CounselingSeeder` (both only fill missing values). `DummyUserSeeder`
(local only) also adds an example 70/30 global rule — set the real split in the admin.

**Future real payments:** implement `App\Services\Payments\PaymentGateway` for the provider, bind it in
`AppServiceProvider`, and mark transactions paid from the provider's webhook via `PaymentService`
(bookings, memberships, snapshots and revenue sharing stay unchanged). Real payouts need a settlement
module on top of `doctor_earnings`.

### Test accounts (local development only)

`php artisan db:seed --class=DummyUserSeeder` (also runs with `migrate --seed` when `APP_ENV=local`;
refuses to run in production):

| Role | Email | Password | Dashboard |
|---|---|---|---|
| Admin | admin@growtheduh.test | Admin123! | /admin |
| Psychologist | doctor@growtheduh.test | Doctor123! | /dokter/dashboard |
| Patient | patient@growtheduh.test | Patient123! | /pasien/dashboard |

**Never create these accounts on the live website.**

## Where things are

```
app/Http/Controllers/   SiteController (pages), ReviewController (review form), Auth/ (login, register,
                        password reset), Patient/ + Doctor/ (dashboards), Account/ (change password)
app/Http/Middleware/    EnsureUserHasRole (role:…), EnsureDoctorIsVerified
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

- Reviews are written by signed-in **patients** at `/pasien/ulasan` about an active, verified psychologist,
  saved as **pending** and linked to the patient (`testimonials.user_id`) and psychologist (`doctor_id`).
  The patient sees all their own reviews with status there; public pages (home, `/ulasan`, the
  psychologist's `/tim/...` profile) show approved reviews only. Patients cannot approve or verify reviews.
- Spam protection: hidden honeypot field, duplicate-submit check, max 5 reviews per 10 minutes per patient.
- Only active users with `is_admin = 1` can open `/admin`.
- Sign-up always creates a patient; `role`, `is_admin`, `is_active` and doctor verification are not
  mass assignable, so they cannot be set through any public form.
- Login: 5 failed attempts per email + IP locks for 60 s; session is regenerated on login and
  invalidated on logout.
- Article Markdown is rendered without raw HTML (no script injection).
- No booking, payment, diagnosis or counselling records are stored.
