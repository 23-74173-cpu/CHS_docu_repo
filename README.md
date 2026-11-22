# CHS SC · UIM

A Laravel web application for a **College of Health Sciences Student Council**.
It combines a public marketing site with two authenticated portals for
committee members and administrators, and it is built around the safe sharing
and fulfillment of committee documents.

## What this project is

CHS SC · UIM has three surfaces:

- **Public landing page** — CMS-backed; visitors only ever see content an
  administrator has explicitly published.
- **Member portal** — committee documents, document access requests/offers,
  and operational committee requests.
- **Administrator portal** — CMS, committees, people, documents, and the
  approval workflows behind the other two surfaces.

The core domain is **document governance**:

- Documents live on a private `documents` disk and are streamed only through
  policy-checked routes — never exposed as public URLs.
- New uploads move through a lifecycle (`draft` → `pending_review` →
  `pending_approval` → `approved`; `revision_required` can loop back and
  `rejected` is terminal). Only `approved` documents may be shared.
- Access can be granted to whole committees or directly to executive admins.
- Operational committee requests use a configured Project Head review followed
  by a configured Facilitating Officer approval.
- Guest fulfillment is a separate, identity-free flow: an external requester
  receives documents only through an explicit, signed, single-use receipt
  POST, after Secretariat tracking assignment. It never grants internal write
  access or private binaries.

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for the full component, data
flow, storage, and async-work map, and [AGENTS.md](AGENTS.md) for the
repository guide agents and contributors should follow.

## Current readiness

**H5 named automated acceptance is closed:** U01–U18 **18 PASS / 0 FAIL**;
the selected MariaDB batch passed **59 tests / 379 assertions**. Results combine
retained evidence with the final U17-only run, not a new full rerun.
**Production remains NO-GO.** H6 Hostinger staging is next and requires separate
approval; manual/device/provider and target operational acceptance remain open.
See [current status](docs/PROJECT_STATUS.md), [H5 results](docs/h5-authenticated-uat-results.md)
and the [documentation index](docs/README.md).

## Stack

- PHP 8.5 (repo permits `^8.3`) on Laravel 13.35 (permits `^13.17`).
- MySQL local/QA support; MariaDB is the Hostinger production target. The target
  profile uses file application cache and database sessions/queues.
- Blade + Vite 8.3.4 + Tailwind CSS 4.3.3.
- Google sign-in via Laravel Socialite 5.31.0.
- Playwright and guarded PHPUnit workflows; database/browser runs require approval.
- FrankenPHP for the retained container setup; managed PHP is the Hostinger target.

## Operator notes

These are configuration examples, not permission to initialize, migrate or reset an
existing database. Read [AGENTS.md](AGENTS.md) and the
[QA boundaries](docs/agents/qa-and-commands.md) before running commands.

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

Run additive migrations only through the separately approved target procedure.
Do not assume every migration is reversible: the audit-ledger rollback deliberately
refuses disposal. Current hosting requirements are in the
[Hostinger implementation plan](docs/HOSTINGER_IMPLEMENTATION_PLAN.md).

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

Example source-only checks (no application, database or browser startup):

```sh
node --test tests/browser/h5-form-csrf.test.mjs tests/browser/h5-u17-source.test.mjs
python3 -B -m unittest discover -s tests/Unit -p h5_browser_uat_test.py
```

Database-backed PHPUnit and authenticated browser tests have exact-target,
authorization and isolation requirements. Do not run a default full suite or generic
UAT seeder against retained QA data. Use the
[testing guide](docs/agents/qa-and-commands.md) and preserve the scope and dates in
the [accepted H5 report](docs/h5-authenticated-uat-results.md).

## Documentation map

| Document | What it covers |
| --- | --- |
| [Documentation index](docs/README.md) | Current entry points, report locations and historical material |
| [Architecture](docs/ARCHITECTURE.md) | Components, data flow, storage, authentication and async work |
| [Development guide](AGENTS.md) and [frontend conventions](docs/FRONTEND-CONVENTIONS.md) | Contributor rules, shared components and approval boundaries |
| [Testing guide](docs/agents/qa-and-commands.md) and [H5 acceptance](docs/h5-authenticated-uat-results.md) | Safe commands, retained results and verification limitations |
| [Hostinger deployment plan](docs/HOSTINGER_IMPLEMENTATION_PLAN.md) and [account checklist](docs/H1-HOSTINGER-ACCOUNT-CHECKLIST.md) | H6 staging prerequisites; production remains gated |
| [Operations](docs/OPERATIONS.md) | Operational reference; reconcile target-specific instructions before use |
| [Guest workflow](docs/GUEST_REQUEST_WORKFLOW.md) | Guest scope, policy and simulated imports |
| [Repository organization](docs/reports/repository-organization-2026-11-22.md) | Relocation manifest, preserved files and owner-review items |

## Built on Laravel

CHS SC · UIM is built on the [Laravel](https://laravel.com) framework. The
Laravel framework is open-sourced software licensed under the
[MIT license](https://opensource.org/licenses/MIT).
