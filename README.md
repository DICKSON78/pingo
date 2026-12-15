# Pingo

Pingo is a bulk SMS platform. Customers manage contacts and contact lists, send SMS and WhatsApp campaigns, run OTP and voice call-outs, buy SMS credits, and integrate through a versioned REST API. Admins manage users, credits, SMS packages, sender names and WhatsApp templates.

Built with Laravel 13, Inertia.js and React 19, Tailwind CSS 4 and Vite 8. SMS delivery goes through [Textify](https://portal.textify.africa).

## Requirements

- PHP 8.3 or newer, with the `pdo_mysql`, `mbstring`, `xml`, `curl`, `intl`, `bcmath` and `zip` extensions
- Composer 2
- Node.js 20.19+ or 22.12+, and npm
- MySQL 8 or MariaDB 10.6+

## Local setup

### 1. Install dependencies

```bash
git clone https://github.com/DICKSON78/pingo.git
cd pingo
composer install
npm install
```

### 2. Create the database

Create a `pingo` database and a user that can use it. As a MySQL/MariaDB admin:

```sql
CREATE DATABASE pingo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON pingo.* TO 'your_user'@'localhost';
FLUSH PRIVILEGES;
```

On Fedora and other distributions where MariaDB's `root` uses a password, run this with `mariadb -uroot -p`.

### 3. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

Then edit `.env`:

| Setting | What to set |
| --- | --- |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | The database and user from step 2. |
| `APP_URL` | Leave as `http://localhost:8000` unless you serve the app elsewhere. |
| `SMS_GATEWAY` | `log` (the default) writes messages to `storage/logs/laravel.log` instead of sending them. Use `pingo` to send real SMS (`textify` also works). |
| `TEXTIFY_API_KEY`, `TEXTIFY_WEBHOOK_SECRET` | Needed to send real SMS (`SMS_GATEWAY=pingo`) and for features that call Textify directly: sender names, buying credits, OTP and voice. Without a key those pages still load, but the buy-credit buttons stay disabled and no sender names are offered. |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Only needed for "Continue with Google". See [Google sign-in](#google-sign-in). |

### 4. Create the tables and demo data

```bash
php artisan migrate --seed
```

The seeder creates two accounts, both with the password `password`:

- `admin@pingo.app`: an administrator
- `demo@pingo.app`: a customer with demo contacts, lists, templates and messages

### 5. Run Pingo

```bash
composer dev
```

This starts the web server, queue worker, scheduler, log viewer and Vite dev server together. Open **http://localhost:8000**.

The queue worker sends messages, and the scheduler sends scheduled messages, so keep `composer dev` running while you use the app.

## Google sign-in

1. In the [Google Cloud Console](https://console.cloud.google.com), open **APIs & Services** for your project.
2. Under **OAuth consent screen**, choose **External** and set the app name to `Pingo`. While the app is in **Testing** mode, add every Google account you will sign in with under **Test users**.
3. Under **Credentials**, create an **OAuth client ID** of type **Web application** with:
   - Authorized JavaScript origin: `http://localhost:8000`
   - Authorized redirect URI: `http://localhost:8000/auth/google/callback`
4. Put the client ID and secret in `.env` as `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, then restart `composer dev`.

The redirect URI must match `APP_URL` exactly. For each other environment, add its URL as another redirect URI and set `APP_URL` there to match.

## Running the tests

```bash
php artisan test
```

The tests use an in-memory SQLite database, so they never touch your `pingo` database. Format PHP code with `vendor/bin/pint` before committing.

## Production: caching and CDN

On every deploy, build the assets and cache Laravel's configuration, routes, events and views:

```bash
npm ci && npm run build
php artisan migrate --force
php artisan optimize
```

Run `php artisan optimize:clear` if you change `.env` on the server, then `php artisan optimize` again.

**Browser caching.** Vite fingerprints everything in `public/build/assets` (CSS, JS, fonts and images), so those files can be cached for a year. `public/.htaccess` sets these headers and turns on compression for Apache. On Nginx, add the equivalent:

```nginx
location /build/assets/ {
    add_header Cache-Control "public, max-age=31536000, immutable";
    add_header Access-Control-Allow-Origin "*";
}
gzip on;
gzip_types text/css text/javascript application/javascript application/json image/svg+xml;
```

**CDN.** Point a CDN (for example Cloudflare, CloudFront or Bunny) at your Pingo domain, set `ASSET_URL` to the CDN address in `.env`, then run `npm run build` and `php artisan optimize`. All assets are then served from the CDN; pages and the API still come from Pingo. Let the CDN pass the `Access-Control-Allow-Origin` header through, or fonts will not load from it.

## Troubleshooting

- **Changes to `.env` don't take effect.** Stop `composer dev` and start it again; the server's automatic restart can keep the old values. If you have cached config, also run `php artisan config:clear`.
- **"Google sign-in failed".** The cause is written to `storage/logs/laravel.log`. Most often the client secret is wrong or the redirect URI doesn't match.
- **Google sign-in returns to a different address.** Use `http://localhost:8000`, the address in `APP_URL`. Pingo switches you to it automatically if you start from `127.0.0.1`.
- **A page shows old assets or "Unable to locate file in Vite manifest".** Make sure `composer dev` is running, or run `npm run build`.
- **"Too many login attempts".** Five wrong passwords lock that email for 60 seconds.
- **Logged out unexpectedly.** Sessions end after `SESSION_IDLE_TIMEOUT_MINUTES` (default 5) of inactivity.
