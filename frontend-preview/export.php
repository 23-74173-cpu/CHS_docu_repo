#!/usr/bin/env php
<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

/*
 * Static preview exporter for Vercel (Other preset, no build step).
 *
 * Renders GET / through the Laravel kernel (read-only: no database writes,
 * no mail, no sessions mutated) and writes a self-contained static copy
 * into frontend-preview/:
 *
 *   - index.html ......... rendered landing page, same-origin asset URLs
 *                          rewritten to root-relative paths
 *   - preview.js ......... copied verbatim; disables backend-only actions
 *   - assets/, images/, ... only files actually referenced by the markup
 *   - css/, js/ .......... copied whole (small, avoids subtle breakage)
 *   - favicons ........... copied to the preview root
 *
 * Usage:  php frontend-preview/export.php [--out=frontend-preview]
 * Then commit the result; Vercel serves it as-is on every push.
 */

$out = 'frontend-preview';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--out=')) {
        $out = substr($arg, strlen('--out='));
    }
}
$repo = dirname(__DIR__);
$outDir = $repo.'/'.$out;

require $repo.'/vendor/autoload.php';
$app = require $repo.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$request = Request::create('/', 'GET');
$response = $kernel->handle($request);
$html = $response->getContent();
$status = $response->getStatusCode();
$kernel->terminate($request, $response);

if ($status !== 200 || ! is_string($html) || $html === '') {
    fwrite(STDERR, "export failed: GET / returned HTTP {$status}\n");
    exit(1);
}

// --- 1. Same-origin absolute URLs become root-relative (Vercel-safe). ---
// url() renders against the CLI request host (http://localhost) while
// asset() uses app.url — strip both, longest first.
foreach (['http://localhost:8000', 'http://localhost'] as $base) {
    if ($base !== '') {
        $html = str_replace($base, '', $html);
    }
}

// --- 1b. Drop the Laravel Boost browser-logger dev script (backend only). ---
$html = preg_replace('/<script id="browser-logger-active">.*?<\/script>/s', '', $html);

// --- 2. A static page has no session: drop the CSRF token value. ---
$html = preg_replace(
    '/<meta name="csrf-token" content="[^"]*" \/>/',
    '<meta name="csrf-token" content="" />',
    $html
);

// --- 3. Preview banner + styles right after <body>; preview.js last. ---
$banner = <<<'HTML'
<div class="preview-banner" id="previewBanner" role="note"><span><strong>Static preview.</strong> Sign-in, requests, and messaging are disabled here — browsing, search, and the carousel all work.</span><button type="button" id="previewBannerDismiss">Dismiss</button></div>
<style>.preview-banner{position:sticky;top:0;z-index:200;display:flex;align-items:center;justify-content:space-between;gap:1rem;background:#121F1A;color:#F7F3EB;font-size:.82rem;padding:.55rem 1rem}.preview-banner strong{font-weight:600}.preview-banner button{flex:none;background:transparent;border:1px solid rgba(247,243,235,.5);border-radius:3px;color:#F7F3EB;font:inherit;font-size:.75rem;padding:.3rem .7rem;cursor:pointer}.preview-banner button:hover{border-color:#F7F3EB}[data-preview-toast]{position:fixed;left:50%;bottom:1.25rem;transform:translateX(-50%);z-index:300;max-width:min(92vw,32rem);background:#F7F3EB;border:1px solid #1E4E3C;border-left:4px solid #1E4E3C;border-radius:4px;color:#17211D;font-size:.85rem;padding:.7rem 1rem;box-shadow:0 8px 24px rgba(23,33,29,.18)}</style>
HTML;
$html = preg_replace('/<body([^>]*)>/', '<body$1>'."\n".$banner, $html, 1);
$html = str_replace('</body>', '<script src="/preview.js" defer></script>'."\n</body>", $html);

// --- 4. Collect every locally-hosted asset the markup references. ---
$paths = [];
foreach (['/(?:src|href)="(\/[^"]+)"/', '/url\((\/[^)]+)\)/', '/"(\/(?:assets|images|storage)\/[^"]+)"/'] as $pattern) {
    if (preg_match_all($pattern, $html, $m)) {
        foreach ($m[1] as $p) {
            $paths[] = explode('?', $p, 2)[0];
        }
    }
}
// preview.js is written by this script, not copied from public/.
$paths = array_values(array_filter($paths, fn ($p) => $p !== '/preview.js'));
// Responsive variants live in srcset attributes.
if (preg_match_all('/srcset="([^"]+)"/', $html, $m)) {
    foreach ($m[1] as $set) {
        foreach (explode(',', $set) as $candidate) {
            $url = trim(explode(' ', trim($candidate))[0]);
            if (str_starts_with($url, '/')) {
                $paths[] = explode('?', $url, 2)[0];
            }
        }
    }
}
$paths = array_values(array_unique(array_filter($paths, fn ($p) => $p !== '/' && ! str_starts_with($p, '//'))));

$copied = 0;
$missing = [];
foreach ($paths as $path) {
    $source = $repo.'/public'.$path;
    if (! is_file($source)) {
        $missing[] = $path;

        continue;
    }
    $target = $outDir.$path;
    if (! is_dir(dirname($target))) {
        mkdir(dirname($target), 0777, true);
    }
    copy($source, $target);
    $copied++;
}

// --- 5. Whole-directory copies (tiny, avoids subtle breakage). ---
foreach (['css', 'js'] as $dir) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($repo.'/public/'.$dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        $relative = substr($file->getPathname(), strlen($repo.'/public/'));
        $target = $outDir.'/'.$relative;
        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0777, true);
        }
        copy($file->getPathname(), $target);
        $copied++;
    }
}
copy(__DIR__.'/preview.js', $outDir.'/preview.js');
file_put_contents($outDir.'/index.html', $html);

// --- 6. Safety scan: no secrets, sessions, or private data in the output. ---
$scan = file_get_contents($outDir.'/index.html');
$forbidden = ['remember_web', 'laravel_session', 'xsrf-token=', 'BEGIN ', 'PRIVATE KEY', 'sk-live', 'AKIA'];
foreach ($forbidden as $needle) {
    if (stripos($scan, $needle) !== false) {
        fwrite(STDERR, "export failed: forbidden string found in output: {$needle}\n");
        exit(1);
    }
}

echo "wrote {$outDir}/index.html (".strlen($html)." bytes, {$copied} assets copied)\n";
foreach ($missing as $path) {
    echo "warning: referenced but not found, left as-is: {$path}\n";
}
