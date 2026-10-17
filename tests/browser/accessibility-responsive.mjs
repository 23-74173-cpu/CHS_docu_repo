// Non-destructive accessibility + responsive audit for representative portal
// and guest surfaces.
//
// Boots one scratch app through the shared helper (which points at
// chs_uim_test — run it against the *isolated* MySQL 8.0 container, never the
// shared dev/test database), seeds one admin and one member, then walks
// representative pages at 360/768/1440 px and records:
//
//   - horizontal overflow (hard failure when scrollWidth exceeds the viewport)
//   - interactive elements with no accessible name (hard failure)
//   - <img> without an alt attribute (hard failure)
//   - keyboard reachability + visible focus on the landing and login pages
//   - prefers-reduced-motion honoured on the landing page
//
// Screen-reader/AT, 400%-zoom, and real-device results are NOT produced here;
// see docs/QA_ACCESSIBILITY.md for the manual checklist.
//
// Usage (against the isolated container):
//   BROWSER_DB_HOST=127.0.0.1 BROWSER_DB_PORT=3406 \
//   BROWSER_DB_USERNAME=chs_test BROWSER_DB_PASSWORD=chs_test \
//   node tests/browser/accessibility-responsive.mjs
//
// Host/port/user/password default to the normal DB_* values when unset.

import { bootApp, importPlaywright, launchBrowser, checkCollector } from './lib/app-server.mjs';
import AxeBuilder from '@axe-core/playwright';

const VIEWPORTS = [
  { name: 'mobile-360', width: 360, height: 800 },
  { name: 'tablet-768', width: 768, height: 1024 },
  { name: 'desktop-1440', width: 1440, height: 900 },
];

// Pages reachable as the seeded admin (role:admin) and member (role:member).
const ADMIN_PAGES = ['/admin/dashboard', '/admin/analytics', '/admin/documents', '/admin/requests', '/admin/content'];
const MEMBER_PAGES = ['/member/dashboard', '/member/documents', '/member/requests', '/member/guest-requests'];
const PUBLIC_PAGES = ['/', '/login'];

const login = async (page, base, email, password) => {
  await page.goto(`${base}/login`, { waitUntil: 'domcontentloaded' });
  await page.fill('#email', email);
  await page.fill('#password', password);
  await Promise.all([
    page.waitForURL((url) => !url.pathname.startsWith('/login'), { timeout: 15000 }),
    page.click('button[type="submit"]'),
  ]);
};

// Simplified accessible-name computation (subset of the accname algorithm).
const ACCESSIBLE_NAME_FN = `(el) => {
  const trim = (s) => (s || '').replace(/\\s+/g, ' ').trim();
  const aria = trim(el.getAttribute('aria-label'));
  if (aria) return aria;
  const ids = trim(el.getAttribute('aria-labelledby'));
  if (ids) {
    const joined = ids.split(' ').map((id) => { const n = document.getElementById(id); return n ? trim(n.textContent) : ''; }).join(' ').trim();
    if (joined) return joined;
  }
  const tag = el.tagName;
  if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
    if (el.id) { const l = document.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(el.id) : el.id) + '"]'); if (l && trim(l.textContent)) return trim(l.textContent); }
    const wrap = el.closest('label'); if (wrap && trim(wrap.textContent)) return trim(wrap.textContent);
    const title = trim(el.getAttribute('title')); if (title) return title;
    if (tag === 'INPUT' && ['submit','button','reset'].includes((el.type||'').toLowerCase()) && trim(el.value)) return trim(el.value);
    if (trim(el.getAttribute('placeholder'))) return trim(el.getAttribute('placeholder'));
  }
  const text = trim(el.textContent); if (text) return text;
  const img = el.querySelector('img[alt]'); if (img && trim(img.alt)) return trim(img.alt);
  const svgTitle = el.querySelector('svg > title'); if (svgTitle && trim(svgTitle.textContent)) return trim(svgTitle.textContent);
  const title = trim(el.getAttribute('title')); if (title) return title;
  return '';
}`;

const auditPage = async (page) => page.evaluate((nameFnSrc) => {
  const accessibleName = eval(`(${nameFnSrc})`); // eslint-disable-line no-eval
  const doc = document.documentElement;
  const overflow = doc.scrollWidth - window.innerWidth;
  const bodyOverflow = document.body ? document.body.scrollWidth - window.innerWidth : 0;

  const interactive = Array.from(
    document.querySelectorAll('a[href], button, input:not([type="hidden"]), select, textarea, [role="button"]'),
  ).filter((el) => el.offsetParent !== null || el.getClientRects().length > 0);
  const unnamed = [];
  for (const el of interactive) {
    if (!accessibleName(el)) {
      unnamed.push(`${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''}${el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : ''}`);
    }
  }

  const imgsMissingAlt = Array.from(document.querySelectorAll('img')).filter((img) => !img.hasAttribute('alt')).length;

  return {
    path: location.pathname,
    width: window.innerWidth,
    overflow,
    bodyOverflow,
    interactiveCount: interactive.length,
    unnamed: unnamed.slice(0, 12),
    unnamedCount: unnamed.length,
    imgsMissingAlt,
    mainLandmarks: document.querySelectorAll('main,[role="main"]').length,
    reducedMotionQuery: matchMedia('(prefers-reduced-motion: reduce)').matches,
    cspViolations: window.__cspViolations || [],
    cspHeader: document.querySelector('meta[http-equiv="Content-Security-Policy"]')?.content || null,
    nonceScripts: Array.from(document.scripts).filter((script) => !script.src).every((script) => !!script.nonce),
  };
}, ACCESSIBLE_NAME_FN);

async function watchCsp(context) {
  await context.addInitScript(() => {
    window.__cspViolations = [];
    document.addEventListener('securitypolicyviolation', (event) => {
      window.__cspViolations.push(`${event.effectiveDirective}: ${event.blockedURI}`);
    });
  });
}

async function run() {
  const chromium = await launchBrowser(await importPlaywright());
  const admin = { name: 'Audit Admin', email: 'audit.admin@example.test', password: 'AuditPass!1', role: 'admin' };
  const member = { name: 'Audit Member', email: 'audit.member@example.test', password: 'AuditPass!1', role: 'member', committee: 'cfim' };
  const { base, stop } = await bootApp({ seeds: [admin, member] });
  const { ok, finish, failures } = checkCollector();
  const report = [];

  try {
    for (const vp of VIEWPORTS) {
      // Public pages.
      let ctx = await chromium.newContext({ viewport: { width: vp.width, height: vp.height } });
      await watchCsp(ctx);
      let page = await ctx.newPage();
      for (const path of PUBLIC_PAGES) {
        await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
        report.push({ ...(await auditPage(page)), viewport: vp.name, audience: 'public' });
        if (vp.name === 'desktop-1440') {
          const axe = await new AxeBuilder({ page })
            .withRules(['document-title', 'html-has-lang', 'landmark-one-main', 'page-has-heading-one'])
            .analyze();
          report.push({ viewport: vp.name, audience: 'axe', path, axeViolations: axe.violations.map((violation) => violation.id) });
        }
      }
      await ctx.close();

      // Admin pages.
      ctx = await chromium.newContext({ viewport: { width: vp.width, height: vp.height } });
      await watchCsp(ctx);
      page = await ctx.newPage();
      await login(page, base, admin.email, admin.password);
      for (const path of ADMIN_PAGES) {
        await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
        report.push({ ...(await auditPage(page)), viewport: vp.name, audience: 'admin' });
        if (vp.name === 'desktop-1440' && path === '/admin/dashboard') {
          const axe = await new AxeBuilder({ page })
            .withRules(['document-title', 'html-has-lang', 'landmark-one-main', 'page-has-heading-one'])
            .analyze();
          report.push({ viewport: vp.name, audience: 'axe', path, axeViolations: axe.violations.map((violation) => violation.id) });
        }
      }
      await ctx.close();

      // Member pages.
      ctx = await chromium.newContext({ viewport: { width: vp.width, height: vp.height } });
      await watchCsp(ctx);
      page = await ctx.newPage();
      await login(page, base, member.email, member.password);
      for (const path of MEMBER_PAGES) {
        await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
        report.push({ ...(await auditPage(page)), viewport: vp.name, audience: 'member' });
        if (vp.name === 'desktop-1440' && path === '/member/dashboard') {
          const axe = await new AxeBuilder({ page })
            .withRules(['document-title', 'html-has-lang', 'landmark-one-main', 'page-has-heading-one'])
            .analyze();
          report.push({ viewport: vp.name, audience: 'axe', path, axeViolations: axe.violations.map((violation) => violation.id) });
        }
      }
      await ctx.close();
    }

    // Keyboard reachability + visible focus (landing and login, desktop).
    const kbCtx = await chromium.newContext({ viewport: { width: 1440, height: 900 } });
    await watchCsp(kbCtx);
    const kbPage = await kbCtx.newPage();
    for (const path of ['/', '/login']) {
      await kbPage.goto(`${base}${path}`, { waitUntil: 'networkidle' });
      await kbPage.keyboard.press('Tab');
      const sequence = [];
      for (let i = 0; i < 12; i++) {
        await kbPage.keyboard.press('Tab');
        sequence.push(await kbPage.evaluate(() => {
          const el = document.activeElement;
          if (!el || el === document.body) return null;
          const cs = getComputedStyle(el);
          return {
            tag: el.tagName.toLowerCase(),
            focusVisible: (cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0) || (cs.boxShadow && cs.boxShadow !== 'none'),
          };
        }));
      }
      const reached = sequence.filter(Boolean);
      report.push({ viewport: 'desktop-1440', audience: 'keyboard', path, keyboardReached: reached.length, focusVisible: reached.filter((r) => r.focusVisible).length });
    }
    await kbCtx.close();

    // Reduced motion on the landing page.
    const rmCtx = await chromium.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    await watchCsp(rmCtx);
    const rmPage = await rmCtx.newPage();
    await rmPage.goto(`${base}/`, { waitUntil: 'networkidle' });
    await rmPage.waitForTimeout(300);
    const rm = await rmPage.evaluate(() => ({
      mediaMatches: matchMedia('(prefers-reduced-motion: reduce)').matches,
      runningAnimations: document.getAnimations().filter((a) => a.playState === 'running').length,
    }));
    report.push({ viewport: 'desktop-1440', audience: 'reduced-motion', path: '/', ...rm });
    await rmCtx.close();

    console.log('\nAUDIT REPORT');
    console.log(JSON.stringify(report, null, 2));

    // Hard invariants only for genuinely determined facts.
    const overflows = report.filter((r) => typeof r.overflow === 'number' && (r.overflow > 1 || r.bodyOverflow > 1));
    ok(overflows.length === 0, `no horizontal overflow at 360/768/1440 (${overflows.map((r) => `${r.audience}${r.path}@${r.viewport}=${r.overflow}`).join(', ') || 'none'})`);

    const unnamed = report.filter((r) => (r.unnamedCount || 0) > 0);
    ok(unnamed.length === 0, `every visible interactive element has an accessible name (${unnamed.map((r) => `${r.audience}${r.path}@${r.viewport}: ${r.unnamed.join('|')}`).join('; ') || 'none unnamed'})`);

    const missingAlt = report.filter((r) => (r.imgsMissingAlt || 0) > 0);
    ok(missingAlt.length === 0, `every <img> declares an alt attribute (${missingAlt.map((r) => `${r.audience}${r.path}@${r.viewport}=${r.imgsMissingAlt}`).join(', ') || 'none missing'})`);

    const missingMain = report.filter((r) => ['public', 'admin', 'member'].includes(r.audience) && r.mainLandmarks !== 1);
    ok(missingMain.length === 0, `every audited page exposes exactly one main landmark (${missingMain.map((r) => `${r.audience}${r.path}@${r.viewport}=${r.mainLandmarks}`).join(', ') || 'all pages'})`);

    const axeViolations = report.filter((r) => r.audience === 'axe' && r.axeViolations.length > 0);
    ok(axeViolations.length === 0, `focused axe smoke has no document or landmark violations (${axeViolations.map((r) => `${r.path}: ${r.axeViolations.join('|')}`).join('; ') || 'none'})`);

    const cspViolations = report.filter((r) => (r.cspViolations || []).length > 0);
    ok(cspViolations.length === 0, `no browser CSP violations on audited pages (${cspViolations.map((r) => `${r.audience}${r.path}: ${r.cspViolations.join('|')}`).join('; ') || 'none'})`);

    const missingNonces = report.filter((r) => ['public', 'admin', 'member'].includes(r.audience) && r.nonceScripts === false);
    ok(missingNonces.length === 0, `all inline scripts carry request nonces (${missingNonces.map((r) => `${r.audience}${r.path}`).join(', ') || 'all pages'})`);

    const rmRow = report.find((r) => r.audience === 'reduced-motion');
    ok(rmRow && rmRow.mediaMatches, 'prefers-reduced-motion: reduce is reported by the browser');
    ok(rmRow && rmRow.runningAnimations === 0, `no running animations under reduced motion (running=${rmRow ? rmRow.runningAnimations : 'n/a'})`);
  } finally {
    await chromium.close().catch(() => {});
    await stop();
  }
  finish('ACCESSIBILITY/RESPONSIVE');
  process.exit(failures.length ? 1 : 0);
}

run().catch((err) => {
  console.error(err);
  process.exit(2);
});
