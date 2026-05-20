# Free QR Code Generator API Source Code

Self-hosted QR code generator source code with a PHP and MySQL dashboard, dynamic QR redirects, scan analytics, protected QR links, QR verification pages, and JSON API endpoints.

Demo: [qrcode.navneetyadav.me](https://qrcode.navneetyadav.me)

This project is built for developers and small teams looking for a free QR code generator API, dynamic QR code manager, or QR code SaaS starter source code that can run on XAMPP, cPanel, or shared PHP hosting.

## Highlights

- Static QR support for URL, Text, WiFi, vCard, Email, and SMS payloads
- Dynamic QR support with `/r/{token}` redirects, editable destinations, and scan tracking
- Local QR generation with bundled PHP libraries, PNG/SVG/PDF export, and logo embedding
- Secure auth with roles, bcrypt, sessions, CSRF protection, and rate-limited scan logging
- Responsive dashboard with analytics charts, filters, pagination, bulk CSV import, and admin user management
- cPanel-friendly MVC-like structure with no framework dependency and no Docker requirement

## Keywords

Free QR code generator, QR code generator source code, QR code API, free QR code API, PHP QR code generator, MySQL QR code manager, dynamic QR code generator, self-hosted QR code SaaS, QR code analytics, QR code tracking.

## Stack

- PHP 8.2+
- MySQL 5.7+/8.0+
- Composer
- Local Chart.js asset

## Project structure

```text
/config
/controllers
/database
/models
/public
/src
/storage
/views
```

## Local setup with XAMPP

1. Copy or clone the project into `C:\xampp\htdocs\qr-code`
2. Run Composer install if `vendor/` is not present:

   ```bash
   composer install
   ```

3. Copy the environment file:

   ```bash
   copy .env.example .env
   ```

4. Open `.env` and update:
   - `APP_NAME=QR Control Center`
   - `APP_URL=http://localhost/qr-code/public`
   - `DB_NAME=qr_code_manager`
   - `DB_USER=root`
   - `DB_PASS=`
   - set `APP_KEY` to any long random string
5. Create the database and tables by importing [database/schema.sql](database/schema.sql)
6. Make sure Apache `mod_rewrite` is enabled
7. Browse to [http://localhost/qr-code/public](http://localhost/qr-code/public)
8. Register the first account. The first user is promoted to `admin` automatically.

## Shared hosting / cPanel deployment

1. Upload the project and run `composer install --no-dev --optimize-autoloader`, or upload the generated `vendor/` folder if Composer is unavailable on the server
2. Point your domain or subdomain document root to `/public`; if your host points to the project root, keep the root `.htaccess` file in place
3. Create a MySQL database and import [database/schema.sql](database/schema.sql)
4. Create `.env` from `.env.example` with your production values
5. Set:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `SESSION_SECURE=true` when using HTTPS
   - `APP_URL=https://yourdomain.com`
6. Ensure these folders are writable:
   - `/storage/cache`
   - `/storage/logs`
   - `/storage/sessions`
   - `/public/storage/exports`
   - `/public/storage/logos`
   - `/public/storage/qrs`

## Upgrading an existing install

Run [database/upgrade.sql](database/upgrade.sql) on your current database to add verification fields and API key support.

## CSV import columns

Use a CSV header like:

```csv
name,type,qr_type,url,destination_url,text,foreground_color,background_color,size,margin,custom_domain
```

Notes:
- `type` should be `static` or `dynamic`
- `qr_type` should be `url`, `text`, `wifi`, `vcard`, `email`, or `sms`
- dynamic rows should include `destination_url`
- static URL rows should include `url`

## Security notes

- Passwords use bcrypt
- All SQL uses prepared statements through PDO
- CSRF protection is enabled for form submissions
- Scan tracking is rate limited per QR/IP combination
- Password-protected dynamic QR codes use hashed access passwords
- Output in views is escaped with `htmlspecialchars`

## API endpoints

- `POST /api/generate`
- `POST /api/scan/{token}`
- `GET /api/stats/{id}`

These endpoints return JSON responses and are wired through the same application routing.

## Feature notes

- Dynamic QR campaigns are URL-based redirect campaigns by design, because they rely on the `/r/{token}` tracking engine
- Static QR campaigns support the broader payload set: URL, Text, WiFi, vCard, Email, and SMS
- Optional location capture is scaffolded but left nullable to keep deployment simple on shared hosting
- White-label custom domains are supported per QR via the `custom_domain` field

## Suggested production follow-ups

- Add GeoIP database integration if you want country/city enrichment
- Configure SMTP in `.env` to enable scan notification emails
- Add a scheduled cleanup script for old exported PDFs and rate-limit cache files if desired
