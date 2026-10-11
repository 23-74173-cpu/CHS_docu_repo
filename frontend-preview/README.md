# CHS SC · UIM — Static Landing Preview

Standalone static export of the public landing page for frontend-only
hosting (Vercel). No PHP, database, or build step at serve time.

## Deploying on Vercel

Connect the GitHub repo, then set:

| Setting          | Value              |
| ---------------- | ------------------ |
| Root Directory   | `frontend-preview` |
| Framework Preset | Other              |
| Build Command    | *(empty)*          |
| Output Directory | *(default)*        |

Pushes to the connected branch redeploy automatically (Vercel default).
`index.html` is served at `/`; all assets use root-relative paths.

## What's inside

- `index.html` — rendered landing page (design, copy, directory,
  leadership, hero carousel all intact).
- `preview.js` — disables backend-only actions (sign-in, request forms,
  contact sending) with clear preview-only notices. Browsing, committee
  search, carousel, and dialogs keep working.
- `assets/`, `images/`, `css/`, `js/` — only files the markup references.
- A top banner marks the page as a static preview (dismissible).

The display fonts (`assets/fonts/*`) are referenced but live outside the
repo; the preview falls back to Georgia serif, exactly like production.

## Regenerating

```sh
php frontend-preview/export.php
```

Re-renders `GET /` through Laravel (read-only — no database writes) and
rewrites `index.html` plus referenced assets. Run it after landing-page
changes, then commit the result. The script fails loudly if secrets or
session strings leak into the output.
