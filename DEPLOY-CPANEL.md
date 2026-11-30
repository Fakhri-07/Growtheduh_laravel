# Upload GROWTHEDUH (Laravel + MySQL) to cPanel hosting

This guide puts the website on a normal cPanel shared hosting account
(e.g. Niagahoster, Hostinger, Rumahweb, DomaiNesia). It takes about 30–45 minutes.

**You need:**
- the file `deploy/growtheduh-cpanel.zip` (rebuild it any time with
  `powershell -ExecutionPolicy Bypass -File deploy\build-package.ps1`);
- your cPanel login;
- a hosting plan with **PHP 8.3 or newer**, **MySQL/MariaDB**, and the
  **Terminal** (or SSH) feature. Most Indonesian hosts include Terminal; if yours
  doesn't, ask their support to enable SSH access (usually free).

In the examples below, replace `cpaneluser` with your cPanel username and
`domain-anda.com` with your real domain.

---

## Step 1 — Set the PHP version

1. cPanel → **Select PHP Version** (or **MultiPHP Manager**).
2. Choose **PHP 8.3** (or 8.4).
3. Under **Extensions**, make sure these are ticked:
   `pdo_mysql`, `mbstring`, `intl`, `fileinfo`, `gd`, `zip`, `bcmath`, `openssl`, `ctype`, `xml`, `curl`.

## Step 2 — Create the MySQL database

1. cPanel → **MySQL® Databases** (or **Manage My Databases**).
2. **Create New Database**: name it `growtheduh` → cPanel calls it `cpaneluser_growtheduh`.
3. **Add New User**: e.g. `cpaneluser_growtheduh`, click **Password Generator**, and
   **save the password** somewhere safe.
4. **Add User To Database** → select both → tick **ALL PRIVILEGES** → **Make Changes**.

## Step 3 — Upload and extract the website

1. cPanel → **File Manager** → open your home folder (`/home/cpaneluser`, *not* `public_html`).
2. **+ Folder** → create `growtheduh`. Open it.
3. **Upload** → choose `growtheduh-cpanel.zip` → wait until 100 %.
4. Right-click the zip → **Extract** → into `/home/cpaneluser/growtheduh`. Then delete the zip.

## Step 4 — Connect the domain to the website

Choose **one** method.

### Method A — point the domain to `growtheduh/public` (cleanest)
cPanel → **Domains** → your domain → **Manage** → set **Document Root** to
`growtheduh/public` → **Update**.
(Allowed for addon/sub-domains on most hosts; some hosts don't allow it for the main domain — then use Method B.)

### Method B — use `public_html` (works everywhere)
1. In File Manager open `public_html`. Move anything already there (e.g. a default
   `index.html`) into a backup folder or delete it.
2. Open `growtheduh/public`, **Select All**, **Copy** → to `/public_html`.
   Make sure the hidden `.htaccess` is included (File Manager → **Settings** → tick
   **Show Hidden Files**).

The website's `index.php` detects this layout automatically.

## Step 5 — Create the settings file (.env)

1. In File Manager open `growtheduh`. Turn on **Show Hidden Files** (Settings, top right).
2. Copy `.env.example` → name the copy `.env`. Right-click `.env` → **Edit**.
3. Change these lines:

   ```
   APP_URL=https://www.domain-anda.com
   DB_DATABASE=cpaneluser_growtheduh
   DB_USERNAME=cpaneluser_growtheduh
   DB_PASSWORD=the-password-from-step-2
   ```
   **Method B only** — also remove the `#` in front of `UPLOADS_ROOT` and set your username:
   ```
   UPLOADS_ROOT=/home/cpaneluser/public_html/uploads
   ```
   **Email (for "Lupa kata sandi")** — create a mailbox in cPanel → **Email Accounts**
   (e.g. `noreply@domain-anda.com`), then set:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=mail.domain-anda.com
   MAIL_PORT=465
   MAIL_SCHEME=smtps
   MAIL_USERNAME=noreply@domain-anda.com
   MAIL_PASSWORD=the-mailbox-password
   MAIL_FROM_ADDRESS=noreply@domain-anda.com
   MAIL_FROM_NAME="GROWTHEDUH"
   ```
4. **Save Changes**. Keep `APP_ENV=production` and `APP_DEBUG=false`
   (the development test accounts are never created in production).

## Step 6 — Finish the setup in Terminal

cPanel → **Terminal**, then run these commands one by one:

```bash
cd ~/growtheduh
php -v                                  # must show 8.3 or newer
php artisan key:generate --force        # creates the secret APP_KEY in .env
php artisan migrate --force --seed      # creates the tables + GROWTHEDUH content
php artisan admin:create                # asks for your admin email + password (min. 10 characters)
php artisan optimize                    # speeds up the website
```

> If `php -v` shows an old version, your host may need the full path, e.g.
> `/usr/local/bin/php83` or `ea-php83`. Ask support which command runs PHP 8.3.

**No Terminal at all?** Import `deploy/growtheduh-database.sql` with **phpMyAdmin**
(select the database → **Import** → choose the file → **Go**), then contact me —
the APP_KEY and admin account still need to be created another way.

### Scheduler (membership expiry & reminders)

cPanel → **Cron Jobs** → add, every minute (`* * * * *`):

```bash
cd ~/growtheduh && php artisan schedule:run >> /dev/null 2>&1
```

Premium access is always checked live; the cron only marks ended memberships and sends reminder emails.

## Step 7 — HTTPS and test

1. cPanel → **SSL/TLS Status** → **Run AutoSSL** (free certificate). Wait a few minutes.
2. Open `https://www.domain-anda.com` — the site should appear.
3. Open `https://www.domain-anda.com/admin` → log in with the account from Step 6.
4. Test: send a review on **Ulasan**, then approve it in **Admin → Moderasi ulasan**.

---

## Updating the website later

1. Make the changes on your computer, then rebuild the zip
   (`deploy\build-package.ps1`).
2. Upload & extract it over `~/growtheduh` (your `.env` and uploaded photos are not
   inside the zip, so they are kept).
3. **Method B:** copy `growtheduh/public/build` into `public_html/build` again
   (and `public/css`, `public/js`, `public/fonts` if they changed).
4. Terminal: `cd ~/growtheduh && php artisan migrate --force && php artisan optimize`.

Content (articles, services, profile, FAQ, reviews, settings) is edited in
**/admin** — no upload needed for that.

## Troubleshooting

| Problem | Fix |
|---|---|
| **500 / blank page** | Check `growtheduh/storage/logs/laravel.log`. Usually a wrong DB password in `.env` or PHP < 8.3. |
| **"No application encryption key"** | Run `php artisan key:generate --force`, then `php artisan optimize`. |
| **Page has no styling** | Method B: the `build` folder is missing from `public_html` — copy it again. |
| **Changed `.env` but nothing happens** | Run `php artisan optimize:clear` then `php artisan optimize`. |
| **Uploaded photos don't show (Method B)** | `UPLOADS_ROOT` in `.env` must be `/home/cpaneluser/public_html/uploads`, then `php artisan optimize`. |
| **Permission errors** | `chmod -R 775 storage bootstrap/cache` inside `~/growtheduh`. |
