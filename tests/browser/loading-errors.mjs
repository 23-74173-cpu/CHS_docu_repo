// Loading, error-page, and motion browser checks (companion to
// sidebar-breakpoint.mjs; shares its boot helper in lib/app-server.mjs).
//
// Covers the Phase 1-3 frontend contracts against the real served app:
//   landing: first paint is fully server-rendered (SEO), exactly one eager
//     hero image, everything else lazy, lazy sections hydrate on scroll and
//     on anchor navigation, noscript fallback present, ~zero CLS on a full
//     scroll-through, skeletons removed after hydration.
//   portal: oversized uploads disable submit (page-module JS executed),
//     a real upload completes end-to-end.
//   errors: branded 404/403/419/429/500 render (429 with countdown markup);
//     503 maintenance last (render, then back up). 404 also checked at
//     1024/390px with no horizontal overflow.
//   reduced motion: skeleton shimmer, lazy fade, and page-enter animation
//     are all disabled.
//
// Same prerequisites/runner as sidebar-breakpoint.mjs; see tests/browser/
// README.md. Run: npm run test:browser
// (or: node tests/browser/loading-errors.mjs)

import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { ok, finish } = checkCollector();
const { base, stop, artisan } = await bootApp({
  seeds: [
    { name: 'Load Member', email: 'load.member@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim' },
    { name: 'Load Admin', email: 'load.admin@g.batstate-u.edu.ph', password: 'pw123456', role: 'admin' },
  ],
});
const chromium = await importPlaywright();
const browser = await launchBrowser(chromium);

async function login(page, email, password, dashboardPath) {
  await page.goto(`${base}/login`);
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', password);
  await Promise.all([page.waitForURL(`**${dashboardPath}`), page.click('button[type="submit"]')]);
}

try {
  // ---- landing: server-rendered first paint -------------------------------
  {
    const html = await (await fetch(`${base}/`)).text();
    ok(html.includes('Unified Internal Mechanism'), 'landing: hero heading in first-paint HTML (SSR)');
    for (const label of ['Committee directory', 'Leadership', 'Requests and contact']) {
      ok(html.includes(`aria-label="${label}"`), `landing: lazy section "${label}" server-rendered`);
    }
    ok(html.includes('<noscript>'), 'landing: noscript fallback present');
    ok(html.includes('FALLBACK_DATA'), 'landing: CMS fallback data in source (fail-soft)');
  }

  // ---- landing: hero eager, rest lazy --------------------------------------
  // NOTE: the hero asset 404s in this repo (no /assets files ship), so the
  // live DOM removes the <img> via its error fallback. Hero markup is
  // therefore asserted against the server-rendered HTML, not the live DOM.
  {
    const html = await (await fetch(`${base}/`)).text();
    const heroTags = [...html.matchAll(/<img\b[^>]*>/gi)].map((m) => m[0]);
    const hero = heroTags.find((t) => t.includes('id="heroImg"'));
    ok(!!hero, 'landing: hero image server-rendered');
    ok(
      !!hero && hero.includes('loading="eager"') && hero.includes('fetchpriority="high"'),
      'landing: hero is eager with high fetch priority',
    );
    ok(!!hero && hero.includes('width="800"') && hero.includes('height="1000"'), 'landing: hero reserves dimensions (no shift)');
    ok(
      heroTags.filter((t) => t.includes('fetchpriority="high"')).length === 1,
      'landing: exactly one priority image in server HTML',
    );
    const rawImgs = heroTags.filter((t) => !t.includes('loading='));
    ok(rawImgs.length === 0, 'landing: every server image declares loading behavior');
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    await page.goto(`${base}/`);
    // The missing hero asset degrades to the designed fallback panel.
    const fallbackVisible = await page.evaluate(() => {
      const fb = document.getElementById('heroFallback');
      if (!fb) return false;
      const r = fb.getBoundingClientRect();
      return r.height > 0 && r.width > 0;
    });
    ok(fallbackVisible, 'landing: missing hero degrades to fallback panel');
    // Scroll through gradually so every below-the-fold image (incl.
    // JS-rendered) enters the viewport and loads. Instant jumps: the page
    // uses smooth scrolling, which would turn stepped scrollTo() calls into
    // one long restarted animation that never settles. Height is re-read
    // every step because hydrating sections grow the page as we go.
    await page.evaluate(() => new Promise((resolve) => {
      let lastY = -1;
      let still = 0;
      const step = () => {
        window.scrollTo({ top: window.scrollY + 300, behavior: 'auto' });
        setTimeout(() => {
          if (window.scrollY === lastY) {
            still += 1;
            if (still >= 3) {
              setTimeout(resolve, 800);
              return;
            }
          } else {
            still = 0;
            lastY = window.scrollY;
          }
          step();
        }, 150);
      };
      step();
    }));
    // NOTE: no /assets files ship in this repo, so every landing photo
    // 404s and the page swaps in initial-spans; the only surviving <img> may
    // be a handler-less logo. What matters: nothing rendered is eager.
    const lazyOk = await page.evaluate(() => {
      const imgs = Array.from(document.querySelectorAll('img'));
      const bad = imgs.filter((img) => img.id !== 'heroImg' && img.loading !== 'lazy');
      return { total: imgs.length, bad: bad.length };
    });
    ok(lazyOk.bad === 0, `landing: every rendered non-hero image lazy (${lazyOk.total} in DOM)`);
    await context.close();
  }

  // ---- landing: lazy sections hydrate, skeletons swap -----------------------
  {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    await page.goto(`${base}/`);
    const before = await page.evaluate(() => ({
      busy: document.querySelectorAll('[data-lazy-section][aria-busy="true"]').length,
      skels: document.querySelectorAll('.ui-lazy-skel').length,
    }));
    ok(before.busy >= 3 && before.skels >= 3, 'landing: sections start skeletonized + busy');
    await page.evaluate(() => new Promise((resolve) => {
      let lastY = -1;
      let still = 0;
      const step = () => {
        window.scrollTo({ top: window.scrollY + 300, behavior: 'auto' });
        setTimeout(() => {
          if (window.scrollY === lastY) {
            still += 1;
            if (still >= 3) {
              setTimeout(resolve, 800);
              return;
            }
          } else {
            still = 0;
            lastY = window.scrollY;
          }
          step();
        }, 150);
      };
      step();
    }));
    const after = await page.evaluate(() => ({
      busy: document.querySelectorAll('[data-lazy-section][aria-busy="true"]').length,
      skels: document.querySelectorAll('.ui-lazy-skel').length,
      bodiesHidden: Array.from(document.querySelectorAll('.ui-lazy-body')).filter((b) => b.hidden).length,
    }));
    ok(after.busy === 0 && after.skels === 0 && after.bodiesHidden === 0, 'landing: sections hydrate, skeletons removed');
    await context.close();
  }

  // ---- landing: anchor navigation loads + scrolls ----------------------------
  {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    await page.goto(`${base}/`);
    await page.click('a[href="#committees"]');
    await page.waitForTimeout(900);
    const st = await page.evaluate(() => {
      const sec = document.getElementById('committees');
      const r = sec.getBoundingClientRect();
      const body = sec.querySelector('.ui-lazy-body');
      return {
        hash: window.location.hash,
        inView: r.top < window.innerHeight && r.bottom > 0,
        hydrated: body && !body.hidden,
      };
    });
    ok(st.hash === '#committees' && st.inView && st.hydrated, 'landing: #committees link scrolls to a hydrated section');
    await context.close();
  }

  // ---- landing: CLS across a full scroll-through ------------------------------
  {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    await page.goto(`${base}/`);
    await page.evaluate(() => new Promise((resolve) => {
      window.__cls = 0;
      try {
        new PerformanceObserver((list) => {
          for (const e of list.getEntries()) if (!e.hadRecentInput) window.__cls += e.value;
        }).observe({ type: 'layout-shift', buffered: true });
      } catch { /* no observer */ }
      let lastY = -1;
      let still = 0;
      const step = () => {
        window.scrollTo({ top: window.scrollY + 300, behavior: 'auto' });
        setTimeout(() => {
          if (window.scrollY === lastY) {
            still += 1;
            if (still >= 3) {
              setTimeout(resolve, 600);
              return;
            }
          } else {
            still = 0;
            lastY = window.scrollY;
          }
          step();
        }, 150);
      };
      step();
    }));
    const cls = await page.evaluate(() => Math.round(window.__cls * 1000) / 1000);
    ok(cls < 0.1, `landing: CLS across scroll-through ~0 (got ${cls})`);
    await context.close();
  }

  // ---- portal: uploader page-module + end-to-end upload -------------------------
  {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    await login(page, 'load.member@g.batstate-u.edu.ph', 'pw123456', '/member/dashboard');
    await page.goto(`${base}/member/documents`);
    await page.click('button[data-open-modal="uploadModal"]');
    const maxKb = await page.evaluate(() => parseInt(document.getElementById('dropzone').dataset.maxKb || '0', 10));
    ok(maxKb > 0, 'upload: dropzone carries its limit');
    // Oversized file disables submit (proves pages/upload.js executed).
    const big = Buffer.alloc(maxKb * 1024 + 4096, 1);
    await page.setInputFiles('#up-file', [{ name: 'huge.pdf', mimeType: 'application/pdf', buffer: big }]);
    await page.waitForTimeout(300);
    const blocked = await page.evaluate(() => ({
      disabled: document.getElementById('uploadSubmit').disabled,
      hint: document.getElementById('fileHint').textContent,
    }));
    ok(blocked.disabled && blocked.hint.includes('Too large'), 'upload: oversized file blocked with hint');
    // Real file completes end-to-end (XHR path with confirm-modal flow).
    const pdf = Buffer.from('%PDF-1.4\n%check\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n');
    await page.setInputFiles('#up-file', [{ name: 'browser-check.pdf', mimeType: 'application/pdf', buffer: pdf }]);
    await page.fill('#up-title', 'Browser check upload');
    await page.click('#uploadSubmit');
    await page.waitForSelector('#uimConfirmModal.is-open', { timeout: 5000 });
    await page.click('#uimConfirmGo');
    await page.waitForURL('**/member/documents', { timeout: 30000 });
    await page.waitForTimeout(800);
    ok((await page.content()).includes('Browser check upload'), 'upload: file listed after XHR upload');
    await context.close();
  }

  // ---- errors: 404 at three widths ----------------------------------------------
  for (const width of [1440, 1024, 390]) {
    const context = await browser.newContext({ viewport: { width, height: 900 } });
    const page = await context.newPage();
    const res = await page.goto(`${base}/nope-xyz-404`);
    ok(res.status() === 404, `[${width}px] missing page is 404`);
    const body = await page.evaluate(() => ({
      title: document.querySelector('h1')?.textContent,
      ref: /Reference: [0-9a-f]{12}/.test(document.body.textContent),
      home: document.querySelector('.err-actions a')?.textContent,
      overflow: document.documentElement.scrollWidth <= document.documentElement.clientWidth,
    }));
    ok(body.title?.includes('Page not found'), `[${width}px] branded 404 title`);
    ok(body.ref, `[${width}px] support reference shown`);
    ok(body.home?.includes('Back to home'), `[${width}px] guest home action`);
    ok(body.overflow, `[${width}px] no horizontal overflow`);
    await context.close();
  }

  // ---- errors: 403 as member, 419 without token, 429 countdown, 500 ---------------
  {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    await login(page, 'load.member@g.batstate-u.edu.ph', 'pw123456', '/member/dashboard');
    const forbidden = await page.goto(`${base}/admin/dashboard`);
    ok(forbidden.status() === 403, 'member reaching admin area gets 403');
    ok((await page.content()).includes('Not allowed here'), '403 branded view');
    ok((await page.content()).includes('Go to member dashboard'), '403 role-aware action');

    // Browser fetch() always sends Sec-Fetch-Site: same-origin, which the
    // framework's forgery protection accepts in place of a token — so a real
    // 419 needs a tokenless client without fetch metadata (curl, API
    // clients). The context request API sends none, like those clients.
    const r419 = await context.request.post(`${base}/member/documents`, { data: {} });
    const r419text = await r419.text();
    ok(r419.status() === 419 && r419text.includes('Your session expired'), '419 branded view without token');

    // Live-429 needs persistent rate-limiter state across serve requests
    // (file/Redis cache); this harness boots with the array cache, where
    // every request starts fresh. Throttle + countdown are covered by the
    // PHP suite instead (real throttle middleware, real Retry-After).
    await context.close();
  }

  {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    const res = await page.goto(`${base}/_test/boom`);
    ok(res.status() === 500, 'boom route is 500');
    const bodyText = await page.evaluate(() => document.body.textContent);
    ok(bodyText.includes('Something went wrong'), '500 branded view');
    ok(/Reference: [0-9a-f]{12}/.test(bodyText), '500 support reference');
    ok(!bodyText.includes('browser-check-boom'), '500 hides internals');
    await context.close();
  }

  // ---- department logo ------------------------------------------------------------
  // Login card at three widths, sidebar in both portals (expanded +
  // collapsed rail), error page, and landing header: the mark loads, keeps
  // its box (no shift), and never 404s.
  {
    for (const width of [1440, 1024, 390]) {
      const context = await browser.newContext({ viewport: { width, height: 900 } });
      const page = await context.newPage();
      const missing = [];
      page.on('response', (r) => {
        if (r.status() >= 400 && r.url().includes('/images/')) missing.push(r.url());
      });
      await page.goto(`${base}/login`);
      const logo = await page.evaluate(() => {
        const img = document.querySelector('.auth-brand img');
        if (!img) return null;
        const r = img.getBoundingClientRect();
        return {
          loaded: img.naturalWidth > 0,
          w: Math.round(r.width),
          h: Math.round(r.height),
          loading: img.loading,
          fp: img.fetchPriority,
          alt: img.alt,
        };
      });
      ok(!!logo, `[${width}px] login logo present`);
      ok(logo && logo.loaded, `[${width}px] login logo loaded`);
      ok(logo && logo.loading === 'eager' && logo.fp === 'high', `[${width}px] login logo is the priority image`);
       const expectedLoginSize = width < 640 ? 96 : 112;
       ok(logo && logo.w === expectedLoginSize && logo.h === expectedLoginSize, `[${width}px] login logo keeps its ${expectedLoginSize}px box`);
      ok(logo && logo.alt === 'CHS Student Council logo', `[${width}px] login logo alt text`);
      ok(missing.length === 0, `[${width}px] no missing logo assets`);
      await context.close();
    }

    for (const [email, password, dash, label] of [
      ['load.member@g.batstate-u.edu.ph', 'pw123456', '/member/dashboard', 'member'],
      ['load.admin@g.batstate-u.edu.ph', 'pw123456', '/admin/dashboard', 'admin'],
    ]) {
      const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
      const page = await context.newPage();
      await login(page, email, password, dash);
      await page.waitForFunction(() => document.querySelector('.sidebar .brand img')?.naturalWidth > 0);
      const shell = await page.evaluate(() => {
        const img = document.querySelector('.sidebar .brand img');
        if (!img) return null;
        const r = img.getBoundingClientRect();
        return { loaded: img.naturalWidth > 0, w: Math.round(r.width), h: Math.round(r.height) };
      });
      ok(!!shell, `[${label}] sidebar logo present`);
      ok(shell && shell.loaded && shell.w === 40 && shell.h === 40, `[${label}] sidebar logo loaded in its 40px box`);
      // Collapsed 72px rail: legible, centered, inside the rail.
      await page.evaluate(() => document.documentElement.classList.add('sidebar-collapsed'));
      await page.waitForTimeout(400);
      const rail = await page.evaluate(() => {
        const railEl = document.getElementById('appSidebar');
        const img = document.querySelector('.sidebar .brand img');
        const rr = railEl.getBoundingClientRect();
        const ir = img.getBoundingClientRect();
        return {
          railW: Math.round(rr.width),
          fits: ir.x >= rr.x && ir.right <= rr.right + 1,
          centered: Math.abs(ir.x + ir.width / 2 - (rr.x + rr.width / 2)) <= 1,
          size: Math.round(ir.width),
        };
      });
       ok(rail.railW === 72 && rail.fits && rail.centered && rail.size === 28, `[${label}] rail logo legible, centered in 72px`);
      await context.close();
    }

    {
      const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
      const page = await context.newPage();
      await page.goto(`${base}/nope-xyz-404`);
      await page.waitForFunction(() => document.querySelector('.err-wrap img')?.naturalWidth > 0);
      const err = await page.evaluate(() => {
        const img = document.querySelector('.err-wrap img');
        return img ? img.naturalWidth > 0 : null;
      });
      ok(err === true, 'error page logo loaded');
      await page.goto(`${base}/`);
      await page.waitForFunction(() => document.querySelector('.site-header .brand img, footer .brand img, footer .footer-brand img')?.naturalWidth > 0);
      const nav = await page.evaluate(() => {
        const img = document.querySelector('.site-header .brand img, footer .brand img, footer .footer-brand img');
        return img ? img.naturalWidth > 0 : null;
      });
      ok(nav === true, 'landing header/footer logo loaded');
      await context.close();
    }
  }

  // ---- errors: 503 maintenance (last: toggles app state) ---------------------------
  try {
    artisan(['down']);
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    const res = await page.goto(`${base}/`);
    ok(res.status() === 503, 'maintenance mode is 503');
    const bodyText = await page.evaluate(() => document.body.textContent);
    ok(bodyText.includes('Back soon'), '503 branded static view');
    ok(/Reference: [0-9a-f]{12}/.test(bodyText), '503 support reference');
    await context.close();
  } finally {
    artisan(['up']);
  }

  // ---- reduced motion disables animation ---------------------------------------------
  {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    const page = await context.newPage();
    await page.goto(`${base}/`);
    const st = await page.evaluate(() => {
      const skel = document.querySelector('.ui-skel');
      return {
        shimmer: skel ? getComputedStyle(skel, '::after').animationDuration : 'n/a',
        enter: getComputedStyle(document.body).animationDuration,
      };
    });
    // The portal's global reduced-motion rule pins durations to .01ms, so
    // "off" means any sub-millisecond computed duration, not literally 0s.
    // (Threshold math lives here in Node: functions don't survive evaluate.)
    const off = (v) => v === 'n/a' || Number.parseFloat(v) < 0.01;
    ok(off(st.shimmer), `reduced motion: skeleton shimmer off (got ${st.shimmer})`);
    ok(off(st.enter), `reduced motion: page-enter fade off (got ${st.enter})`);
    await context.close();
  }

  await browser.close();
  await stop();
  finish('LOADING+ERRORS');
} catch (err) {
  console.error('HARNESS FAILURE', err);
  try {
    await stop();
  } catch {
    /* ignore */
  }
  process.exit(1);
}
