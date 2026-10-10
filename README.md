<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

## CHS SC · UIM — operator notes

### Environment values

```sh
cp .env.example .env
php artisan key:generate
```

| Key | Purpose | Default |
| --- | --- | --- |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | Google OAuth client (see setup below) | empty (Google button errors politely) |
| `GOOGLE_REDIRECT_URI` | Must match the URI registered in Google Cloud | `${APP_URL}/auth/google/callback` |
| `GOOGLE_ALLOWED_DOMAINS` | Comma-separated login domains, enforced server-side | `g.batstate-u.edu.ph` |
| `SITE_SHOW_LOGIN_LINK` | Show login links on the public landing page | `false` (`/login` still works directly) |

Then run migrations (additive, reversible):

```sh
php artisan migrate --force
```

Committee documents live on the private `documents` disk
(`storage/app/private/documents`, never under `public/`). Downloads are
streamed through policy-checked controller routes only — never link to the
files directly, and never call `url()`/`temporaryUrl()` for them.

### Upload size limits (PHP)

Document uploads allow up to 20 MB in-app (`config/documents.php`,
`DOCUMENTS_MAX_KB`), but PHP enforces its own lower defaults first.
For 20 MB uploads set in `php.ini` (and restart PHP-FPM / the server):

```ini
upload_max_filesize = 25M
post_max_size = 30M
```

(`post_max_size` must exceed `upload_max_filesize`.) Files that exceed the
PHP limits are rejected with a friendly message instead of a blank error.

### Google sign-in (local setup)

1. In [Google Cloud Console](https://console.cloud.google.com/): create (or pick)
   a project → **APIs & Services → Credentials** → **Create Credentials →
   OAuth client ID → Web application**.
2. Run `php artisan google:check` and copy the printed redirect URI into
   **Authorized redirect URIs** (character-for-character). Leave
   **Authorized JavaScript origins** empty.
3. Copy the client ID + secret into `.env` (`GOOGLE_CLIENT_ID`,
   `GOOGLE_CLIENT_SECRET`), then run `php artisan config:clear`.
4. While the OAuth app is in **Testing** mode, add your account under
   **Audience → Test users**, or Google will block the sign-in.
5. Gotcha: `localhost` and `127.0.0.1` are different URIs. Your browser
   address, `APP_URL`, and the console entry must all use the same host
   and port (e.g. serve with `php artisan serve --host=localhost --port=8000`
   and open `http://localhost:8000/login`).
6. For local testing with a personal account you may temporarily set
   `GOOGLE_ALLOWED_DOMAINS=g.batstate-u.edu.ph,gmail.com` in `.env` only —
   never commit that. Production: add the production redirect URI in the
   console, update `.env` there, and publish the OAuth app (then Test-user
   limits go away).

First-time Google users become unassigned `member` accounts; an admin must
assign a committee before they can see any documents. Google sign-up can
never create admins, and linking happens by verified email — no duplicates.

### Tests

```sh
php artisan test            # full suite (PHPUnit)
./vendor/bin/pint --test    # code style check
```

Note: one pre-existing test needs the PHP GD extension
(`PublishingTest::test_image_upload_validates_type_and_slot`); it errors
where GD is not installed. Everything else passes.

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
