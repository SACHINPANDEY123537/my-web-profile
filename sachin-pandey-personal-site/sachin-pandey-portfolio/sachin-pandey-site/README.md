# Sachin Pandey — Dynamic Personal Portfolio

A complete, database-driven personal portfolio with a secure admin dashboard.
PHP 8 + MySQL, built to run on XAMPP locally and on any standard PHP host.

**Technology Meets Creativity — Building Ideas Into Reality.**

---

## 1. What this is

| Layer | Stack |
|---|---|
| Frontend | PHP-rendered HTML, hand-written CSS, vanilla JavaScript (no framework, no build step) |
| Backend | PHP 8.0+ (PDO, prepared statements) |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Local dev | XAMPP (Apache + MySQL + phpMyAdmin) |
| Admin | `/admin/` — session auth, CSRF, rate limiting, full CRUD |

Every piece of public content — profile, biography, education, skills, interests,
projects, gallery, experience, social links, CV, footer text — is stored in MySQL
and editable from the dashboard. No HTML editing required to update the site.

---

## 2. File structure

```
sachin-pandey-site/
├── index.php               Public homepage (all sections)
├── cv.php                  Generated CV page (print / save as PDF)
├── contact.php             Contact form handler (JSON + plain POST)
├── blog.php, post.php      Writing / notes section
├── styles.css              Public site styles (dark + light theme)
├── script.js               Public site behaviour
├── favicon.svg, robots.txt, sitemap.xml, _headers
│
├── assets/
│   ├── gallery.css         Creative gallery styles
│   ├── gallery.js          Gallery filter + lightbox
│   └── *.svg               Profile + project placeholder artwork
│
├── admin/
│   ├── login.php           Secure login (rate limited)
│   ├── logout.php
│   ├── setup.php           One-time first-admin creation, self-disables
│   ├── index.php           Dashboard + visitor analytics
│   ├── profile.php         Profile, bio, photo, CV PDF, password
│   ├── education.php       Education CRUD
│   ├── skills.php          Technical / creative / business skills + interests
│   ├── projects.php        Projects CRUD, category, featured, search
│   ├── gallery.php         Creative gallery CRUD (image + video upload)
│   ├── experience.php      Experience & teamwork CRUD
│   ├── posts.php           Writing CRUD
│   ├── messages.php        Contact messages: read, search, delete
│   ├── social.php          Social links CRUD
│   ├── settings.php        Site settings (key/value)
│   ├── partials/           Admin layout (sidebar, topbar, footer)
│   └── assets/             admin.css + admin-extra.css (light theme)
│
├── config/
│   ├── config.php          Your live credentials (blocked from web, gitignored)
│   ├── config.example.php  Template to copy
│   └── .htaccess           Deny all
│
├── includes/
│   ├── db.php              PDO singleton
│   ├── functions.php       Escaping, CSRF, flash, settings, uploads
│   ├── auth.php            Login, sessions, throttling, require_login()
│   └── visits.php          Visitor statistics (hashed IPs)
│
├── uploads/                Uploaded images, video and CV PDFs
│   └── .htaccess           Blocks script execution inside uploads
│
├── database.sql            Full schema + seed data (fresh install)
└── database-update-gallery.sql   Patch for an existing install
```

---

## 3. Local setup (XAMPP)

1. **Install XAMPP** — https://www.apachefriends.org/ (PHP 8.0 or newer).
2. **Start Apache** and **MySQL** from the XAMPP Control Panel.
3. **Copy the project** into the web root so the path is
   `C:\xampp\htdocs\sachin-pandey-site\`.
4. **Create the database** — open http://localhost/phpmyadmin
   → *Import* → choose `database.sql` → **Go**.
   This creates `sachin_portfolio`, all 12 tables and the seed content.
   *(No database needs to be created manually — the script does it.)*
5. **Configure credentials** — `config/config.php` already ships with XAMPP
   defaults (`root`, empty password). If your MySQL root has a password, edit
   `DB_PASS`. Also confirm `BASE_URL` matches your folder name.
6. **Create your admin account** — open
   http://localhost/sachin-pandey-site/admin/setup.php
   Choose a username, email and a strong password (12+ characters).
   The page permanently disables itself once one admin exists.
   **No default password is shipped anywhere in this project.**
7. **Open the site** — http://localhost/sachin-pandey-site/
8. **Open the dashboard** — http://localhost/sachin-pandey-site/admin/

### Already imported the database before this upgrade?

Run **`database-update-gallery.sql`** once in phpMyAdmin (SQL tab). It adds the
`gallery` table and the `projects.category` / `projects.is_featured` columns.
The site and dashboard keep working without it — you just won't have a gallery.

---

## 4. Security model

| Concern | Implementation |
|---|---|
| Password storage | `password_hash()` / `password_verify()`, automatic re-hash on cost change |
| SQL injection | 100% prepared statements, `ATTR_EMULATE_PREPARES = false` |
| XSS | Every output passes through `e()` (`htmlspecialchars`, `ENT_QUOTES`) |
| CSRF | Per-session token, `hash_equals()` comparison, verified on every POST |
| Sessions | `HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS, ID regenerated on login, 2-hour idle expiry |
| Brute force | 5 failed logins per 10 minutes, then throttled |
| File uploads | Real MIME sniffing via `finfo`, extension allow-list, size caps, random filenames, `uploads/.htaccess` blocks PHP execution |
| Config exposure | `config/.htaccess` denies all; `config.php` is gitignored |
| Errors | `APP_DEBUG = false` in production — no stack traces or credentials leak |
| Admin access | `require_login()` on every dashboard page; `noindex, nofollow` |

**Before going live:** set `APP_DEBUG` to `false`, change `DB_PASS`, and delete
`admin/setup.php` (it is inert once an admin exists, but removing it is cleaner).

---

## 5. Contact form

- Server-side validation on name, email, subject and message length.
- CSRF token + hidden honeypot field (`_gotcha`) + 3-messages-per-10-minutes throttle.
- Messages are stored in MySQL and appear in **Admin → Messages** (read / unread,
  search, delete).
- **Email notifications are not sent.** PHP's `mail()` is unreliable and is not
  configured here. To enable SMTP, install PHPMailer via Composer and send from
  `contact.php` after the `INSERT` succeeds. Until then the dashboard is the
  delivery mechanism — this is stated plainly rather than faked.

---

## 6. Deployment to real hosting (.com.np)

Cloudflare Pages **cannot** run PHP or host MySQL. Use PHP shared hosting
(hostinger, cPanel providers, DigitalOcean + LEMP, etc.).

1. **Get hosting** with PHP 8+ and one MySQL database.
2. **Create the database** in cPanel → MySQL Databases. Note the host, name,
   user and password (often prefixed, e.g. `user_portfolio`).
3. **Import** `database.sql` via phpMyAdmin on the host.
4. **Upload** the project — `public_html/` if the domain should point at the
   site root, or a subfolder if not.
5. **Edit `config/config.php`** for production:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'cpaneluser_sachin_portfolio');
   define('DB_USER', 'cpaneluser_sachin');
   define('DB_PASS', 'your-strong-password');
   define('BASE_URL', 'https://yourdomain.com.np');
   define('APP_DEBUG', false);
   ```
6. **DNS** — point the domain at the host:
   - `A` record `@` → host IPv4
   - `A`/`CNAME` `www` → host (or the `@` record)
   - If the host gives you nameservers, set those at your registrar instead.
   - Keep Cloudflare in front only for DNS/CDN/WAF — the origin must still be
     your PHP host. Set the Cloudflare SSL mode to **Full (strict)**.
7. **SSL** — enable free Let's Encrypt / AutoSSL in cPanel, then force HTTPS
   (`.htaccess` redirect or the host's toggle). `Secure` cookies switch on
   automatically once `$_SERVER['HTTPS']` is set.
8. **Permissions** — `uploads/` must be writable (`755` for directories,
   `644` for files). Never `777`.
9. **Create the admin** at `https://yourdomain.com.np/admin/setup.php`, then
   delete that file.
10. **Backups** — schedule a nightly `mysqldump` plus a copy of `uploads/`:
    ```bash
    mysqldump -u USER -p DBNAME > backup-$(date +%F).sql
    tar czf uploads-$(date +%F).tar.gz uploads/
    ```
    Most cPanel hosts offer this in *Backup Wizard* — use it and download
    periodically.

---

## 7. What changed in this upgrade

- **Creative gallery** — new `gallery` table, `/admin/gallery.php` (image *and*
  video upload, thumbnails, external links, categories, search, visibility) and a
  public gallery section with category filters and an accessible lightbox.
- **Experience management** — `/admin/experience.php`, previously only editable
  in the database.
- **Projects** — added `category` and `is_featured`, a featured badge on the
  homepage, plus search and category filtering in the dashboard.
- **Admin light/dark theme** — toggle in the topbar, remembered per browser.
- **`config/config.example.php`** — safe template to copy for a new environment.
- **`database-update-gallery.sql`** — non-destructive patch for existing installs.
- Admin sidebar now exposes Gallery and Experience directly.

---

## 8. Honest limitations

- **No email delivery** from the contact form without SMTP configuration (§5).
- **Video uploads are capped at 50 MB** by the app; PHP's `upload_max_filesize`
  and `post_max_size` must be raised in `php.ini` to match.
- **Visitor analytics are first-party and cookie-free** — page views with hashed
  IPs. No third-party tracking, no cross-site profiling.
- **No invented content.** Every seeded value comes from the information supplied
  by the site owner. Placeholders are clearly marked as placeholders.
