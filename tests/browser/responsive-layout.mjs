// Responsive geometry checks for the public landing page and authenticated shells.
// Run against a real local app: BASE_URL=http://127.0.0.1:8000 node tests/browser/responsive-layout.mjs

import path from 'node:path';
import { chromium } from 'playwright';

const useManagedTestServer = process.env.RESPONSIVE_TEST_SERVER === '1';
if (!useManagedTestServer) {
  throw new Error('Set RESPONSIVE_TEST_SERVER=1 to use the already-running guarded UAT server.');
}
// with-app.mjs passes its harness-booted loopback app; otherwise the guarded UAT server.
const configuredBase = process.env.RESPONSIVE_TEST_BASE_URL || 'http://127.0.0.1:8001';
if (new URL(configuredBase).hostname !== '127.0.0.1') throw new Error('Responsive layout checks run only against a loopback app.');
let base = configuredBase;
const output = process.env.SCREENSHOT_DIR || '/tmp/uim-responsive';
const viewports = [
  ['mobile-review-width', 390, 844],
  ['small-phone', 320, 568],
  ['mobile', 375, 667],
  ['large-mobile', 430, 932],
  ['tablet-portrait', 768, 1024],
  ['tablet-landscape', 1024, 768],
  ['small-laptop', 1280, 800],
  ['laptop', 1440, 900],
  ['desktop', 1920, 1080],
];

await import('node:fs').then(({ mkdirSync }) => mkdirSync(output, { recursive: true }));

const ready = await fetch(`${base}/up`).then((response) => response.ok).catch(() => false);
if (!ready) throw new Error('Guarded UAT server is not responding on 127.0.0.1:8001; start it only via scripts/uat.php serve.');

const browser = await chromium.launch({ headless: true });
const failures = [];

function check(condition, message) {
  if (!condition) failures.push(message);
}

try {
  for (const [label, width, height] of viewports) {
    const context = await browser.newContext({ viewport: { width, height } });
    const page = await context.newPage();
    const consoleErrors = [];
    const runtimeErrors = [];
    const failedResources = [];
    const cspViolations = [];
    await page.addInitScript(() => {
      window.__cspViolations = [];
      document.addEventListener('securitypolicyviolation', (event) => {
        window.__cspViolations.push({ directive: event.effectiveDirective, uri: event.blockedURI, line: event.lineNumber });
      });
    });
    page.on('console', (message) => {
      if (message.type() === 'error') consoleErrors.push(message.text());
    });
    page.on('pageerror', (error) => runtimeErrors.push(error.message));
    page.on('response', (response) => {
      if (response.status() >= 400) failedResources.push(response.url());
    });

    await page.goto(`${base}/`, { waitUntil: 'networkidle' });
    const pageSecurity = await page.evaluate(() => ({
      csp: document.querySelector('meta[http-equiv="Content-Security-Policy"]')?.content || null,
      boostLogger: Boolean(document.getElementById('browser-logger-active')),
      inlineScriptsNonced: [...document.scripts].filter((script) => !script.src).every((script) => Boolean(script.nonce)),
    }));
    const cspHeader = await fetch(`${base}/`, { method: 'HEAD' }).then((response) => response.headers.get('content-security-policy'));
    check(!pageSecurity.boostLogger, `[${label}] Boost browser logger injection is disabled in the test server`);
    check(pageSecurity.inlineScriptsNonced, `[${label}] app inline scripts carry request nonces`);
    check(cspHeader && cspHeader.includes("script-src 'self' 'nonce-"), `[${label}] enforcing response CSP header is present`);
    const landingPath = new URL(page.url()).pathname;
    const committeeSection = await page.locator('#committees').count() ? 'committees' : 'mainPanels';
    for (const section of ['top', committeeSection, 'leadership', 'contact']) {
      if (section === 'top') {
        await page.locator('.site-header .brand[href="#top"]').click();
      } else if (width < 1024) {
        await page.click('#burger');
        await page.locator(`#mobileMenu a[href="#${section}"]`).click();
      } else {
        await page.locator(`.nav-desktop a[href="#${section}"]`).click();
      }
      await page.waitForTimeout(1000);
      const navigation = await page.evaluate((sectionName) => {
        const navTarget = document.getElementById(sectionName);
        const target = sectionName === 'mainPanels'
          ? navTarget?.querySelector('.committee-panel')
          : navTarget;
        const header = document.querySelector('.site-header');
        if (!target || !navTarget || !header) return null;
        const targetRect = target.getBoundingClientRect();
        const navRect = navTarget.getBoundingClientRect();
        const headerRect = header.getBoundingClientRect();
        const atDocumentEnd = targetRect.bottom <= window.innerHeight + 1;

        return {
          path: window.location.pathname,
          hash: window.location.hash,
          targetId: target.id,
          targetTop: targetRect.top,
          targetBottom: targetRect.bottom,
          scrollY: window.scrollY,
          navTargetTop: navRect.top,
          menuOpen: document.getElementById('mobileMenu')?.classList.contains('open') || false,
          visible: targetRect.top < window.innerHeight && targetRect.bottom > 0,
          clearOfHeader: targetRect.top >= headerRect.bottom - 2 || atDocumentEnd,
        };
      }, section);
      check(navigation?.path === landingPath, `[${label}] ${section} navigation keeps the landing pathname`);
      check(navigation?.hash === `#${section}`, `[${label}] ${section} navigation preserves its direct link`);
      check(navigation?.visible === true, `[${label}] ${section} navigation scrolls to ${navigation?.targetId || 'the intended current target'}`);
      check(navigation?.clearOfHeader === true, `[${label}] ${section} navigation clears the sticky header`);
    }
    await page.screenshot({ path: path.join(output, `landing-${label}-navigation.png`), fullPage: false });
    await page.goto(`${base}/#leadership`, { waitUntil: 'networkidle' });
    check(new URL(page.url()).pathname === landingPath, `[${label}] direct section link preserves the landing pathname`);
    check(await page.locator('#leadership').isVisible(), `[${label}] direct leadership anchor remains functional`);
    if (width === 320) {
      await page.goto(`${base}/#top/login`, { waitUntil: 'domcontentloaded' });
      await page.waitForFunction(() => window.location.pathname === '/login' && window.location.hash === '');
      check(new URL(page.url()).pathname === '/login', '[small-phone] malformed #top/login link redirects to login');
      check(!new URL(page.url()).hash, '[small-phone] login redirect removes the malformed hash');
      await page.goto(base, { waitUntil: 'networkidle' });
    }
    await page.evaluate((section) => {
      const target = section === 'mainPanels'
        ? document.querySelector('#mainPanels .committee-panel')
        : document.querySelector(`#${section}`);
      target?.scrollIntoView({ behavior: 'auto', block: 'start' });
    }, committeeSection);
    await page.waitForTimeout(350);
    await page.evaluate(async () => {
      for (let y = 0; y < document.body.scrollHeight; y += 500) {
        window.scrollTo(0, y);
        await new Promise((resolve) => setTimeout(resolve, 80));
      }
      document.querySelectorAll('[data-lazy-section]').forEach((section) => window.UIMLazy?.hydrate(section));
      window.scrollTo(0, 0);
    });
    await page.waitForTimeout(250);
    await page.screenshot({ path: path.join(output, `landing-${label}.png`), fullPage: true });
    for (const section of [committeeSection, 'leadership', 'contact']) {
      await page.locator(`#${section}`).scrollIntoViewIfNeeded();
      await page.waitForTimeout(120);
      await page.screenshot({ path: path.join(output, `landing-${label}-${section}.png`), fullPage: false });
    }

    const geometry = await page.evaluate(() => {
      const viewport = document.documentElement.clientWidth;
      const overflowing = [...document.querySelectorAll('body *')]
        .filter((element) => {
          const rect = element.getBoundingClientRect();
          const style = getComputedStyle(element);
          return rect.width > 0 && style.visibility !== 'hidden' && style.display !== 'none' && !element.closest('[aria-hidden="true"]') && (rect.left < -1 || rect.right > viewport + 1);
        })
        .slice(0, 10)
        .map((element) => `${element.tagName.toLowerCase()}.${element.className || ''}`);
      const firstMember = document.querySelector('.member-card');
      const portrait = firstMember?.querySelector('.portrait-frame');
      const portraitRatio = portrait ? portrait.getBoundingClientRect().width / portrait.getBoundingClientRect().height : 0;
      const memberPortraitWidth = portrait?.getBoundingClientRect().width || 0;
      const panelGeometry = [...document.querySelectorAll('.request-strip')].map((panel) => {
        const title = panel.querySelector('h4')?.getBoundingClientRect();
        const button = panel.querySelector('.btn')?.getBoundingClientRect();
        const panelRect = panel.getBoundingClientRect();
        return {
          width: panelRect.width,
          titleBottom: title?.bottom || 0,
          buttonTop: button?.top || 0,
          buttonRight: button?.right || 0,
          panelRight: panelRect.right,
        };
      });
      const headGeometry = [...document.querySelectorAll('.comm-head-card')].map((card) => {
        const portrait = card.querySelector('.comm-head-photo');
        const button = card.querySelector('.btn')?.getBoundingClientRect();
        const rect = card.getBoundingClientRect();
        const portraitRect = portrait?.getBoundingClientRect();
        return {
          height: rect.height,
          buttonRight: button?.right || 0,
          cardRight: rect.right,
          portraitWidth: portraitRect?.width || 0,
          portraitRatio: portraitRect ? portraitRect.width / portraitRect.height : 0,
        };
      });
      return {
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: viewport,
        overflowing,
        memberCards: document.querySelectorAll('.member-card').length,
        lazyPending: document.querySelectorAll('[data-lazy-section][aria-busy="true"]').length,
        portraitRatio,
        portraitWidth: portrait?.getBoundingClientRect().width || 0,
        memberPortraitWidth,
        panelGeometry,
        headGeometry,
        leaders: document.querySelectorAll('#adviserBlock .leader-card, #execList .leader-card').length,
        modalWidth: document.querySelector('.panel')?.getBoundingClientRect().width || 0,
      };
    });
    const observedViolations = await page.evaluate(() => window.__cspViolations || []);
    check(observedViolations.length === 0, `[${label}] no app CSP violations: ${observedViolations.map((violation) => `${violation.directive}:${violation.uri}@${violation.line}`).join(', ')}`);

    check(geometry.scrollWidth <= geometry.clientWidth + 1, `[${label}] landing has horizontal overflow: ${geometry.scrollWidth}/${geometry.clientWidth}`);
    check(geometry.overflowing.length === 0, `[${label}] elements extend beyond viewport: ${geometry.overflowing.join(', ')}`);
    check(geometry.memberCards > 0, `[${label}] committee member cards rendered`);
    check(geometry.leaders === 4, `[${label}] adviser and executive profiles render consistently`);
    check(geometry.lazyPending === 0, `[${label}] lazy sections finish hydration (${geometry.lazyPending} pending)`);
    if (geometry.memberCards > 0) check(Math.abs(geometry.portraitRatio - 0.75) < 0.03, `[${label}] portrait ratio remains 3:4 (${geometry.portraitRatio.toFixed(3)})`);
    if (geometry.memberCards > 0) check(geometry.portraitWidth >= (width < 480 ? 79 : 87), `[${label}] member portraits match the leadership visual weight (${geometry.portraitWidth.toFixed(1)}px)`);
    geometry.panelGeometry.forEach((panel, index) => {
      check(panel.buttonRight <= panel.panelRight + 1, `[${label}] request panel ${index + 1} button stays inside its container`);
      if (panel.width < 384) check(panel.buttonTop >= panel.titleBottom - 1, `[${label}] request panel ${index + 1} stacks its action below its title`);
    });
    geometry.headGeometry.forEach((head, index) => {
      check(head.buttonRight <= head.cardRight + 1, `[${label}] committee head ${index + 1} action stays inside its card`);
      check(Math.abs(head.portraitRatio - 0.75) < 0.03, `[${label}] committee head ${index + 1} portrait remains 3:4 (${head.portraitRatio.toFixed(3)})`);
       check(head.portraitWidth >= geometry.memberPortraitWidth, `[${label}] committee head ${index + 1} portrait is not smaller than member portraits (${head.portraitWidth.toFixed(1)}/${geometry.memberPortraitWidth.toFixed(1)}px)`);
    });
    const expectedMissingAssets = failedResources.filter((url) => !/\/assets\/(hero\/hero-council|fonts\/)|\/images\/chs-sc-logo-128\.png/.test(url));
    check(runtimeErrors.length === 0, `[${label}] runtime errors: ${runtimeErrors.join(' | ')}`);
    check(consoleErrors.length <= failedResources.length, `[${label}] unexpected browser errors: ${consoleErrors.join(' | ')}`);
    check(expectedMissingAssets.length === 0, `[${label}] unexpected failed resources: ${expectedMissingAssets.join(', ')}`);

    if (width < 1024) {
      check(await page.locator('.login-btn:visible').count() === 0, `[${label}] header login stays hidden below the desktop breakpoint`);
      await page.click('#burger');
      check(await page.locator('#mobileMenu.open').count() === 1, `[${label}] mobile navigation opens`);
      check(await page.locator('#mobileMenu a.btn[href*="/login"]').count() === 1, `[${label}] drawer contains the login button`);
    await page.keyboard.press('Escape');
    check(await page.locator('#mobileMenu.open').count() === 0, `[${label}] mobile navigation closes with Escape`);
    } else {
      check(await page.locator('.login-btn:visible').count() === 1, `[${label}] desktop navigation contains the login link`);
    }

    const committeePanels = page.locator('#mainPanels .committee-panel');
    check(await committeePanels.count() === 3, `[${label}] operational committee panels render`);
    const requestLinks = page.locator('#mainPanels .request-strip a[href^="/request/"]');
    check(await requestLinks.count() === 3, `[${label}] operational request links render`);
    check(await requestLinks.first().getAttribute('target') === '_blank', `[${label}] public form links open separately from the landing page`);
    check(await page.locator('#requestModal.open').count() === 0, `[${label}] public request navigation does not open the retired modal flow`);
    await page.goto(base);

    await page.locator('.hero-ctas [data-open-contact]').click();
    check(await page.locator('#contactModal.open').count() === 1, `[${label}] contact modal opens`);
    const modal = await page.locator('#contactModal .panel').boundingBox();
    check(!!modal && modal.width <= width, `[${label}] contact modal fits viewport`);
    await page.locator('#contactModal .backdrop').click({ position: { x: 2, y: 2 } });
    check(await page.locator('#contactModal.open').count() === 0, `[${label}] contact modal closes`);

    await context.close();
  }

  const password = process.env.UAT_PASSWORD;
  if (!password) throw new Error('UAT_PASSWORD must be supplied by the guarded scripts/uat.php environment.');
  const memberEmail = 'uat.cads.member@example.test';
  const adminEmail = 'uat.adviser@example.test';
  for (const [audience, email, routes] of [
    ['member', memberEmail, ['/member/dashboard', '/member/documents', '/member/requests', '/member/committee-requests', '/member/guest-requests', '/member/profile']],
    ['admin', adminEmail, ['/admin/dashboard', '/admin/documents', '/admin/requests', '/admin/committee-requests', '/admin/council-roster', '/admin/members']],
  ]) {
    const context = await browser.newContext({
      viewport: { width: 1440, height: 900 },
      storageState: { cookies: [], origins: [{ origin: base, localStorage: [{ name: 'sidebar-collapsed', value: '0' }] }] },
    });
    const page = await context.newPage();
    const errors = [];
    const violations = [];
    await page.addInitScript(() => {
      try { localStorage.setItem('sidebar-collapsed', '0'); } catch (_) {}
    });
    await context.addInitScript(() => {
      window.__cspViolations = [];
      document.addEventListener('securitypolicyviolation', (event) => {
        window.__cspViolations.push(`${event.effectiveDirective}: ${event.blockedURI}`);
      });
    });
    page.on('console', (message) => { if (message.type() === 'error') errors.push(message.text()); });
    page.on('pageerror', (error) => errors.push(error.message));
    await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', password);
    await page.locator('button[type="submit"]').click();
    await page.waitForLoadState('networkidle');
    if (!new URL(page.url()).pathname.startsWith(audience === 'member' ? '/member/' : '/admin/')) {
      throw new Error(`${audience} UAT fixture did not authenticate. Login is blocked; no auth bypass is allowed.`);
    }
    for (const width of [390, 768, 1440]) {
      await page.setViewportSize({ width, height: width < 768 ? 844 : width === 768 ? 1024 : 900 });
      for (const route of routes) {
        errors.length = 0;
        violations.length = 0;
        await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
      await page.screenshot({ path: path.join(output, `${audience}-${width}-${route.slice(1).replaceAll('/', '-')}.png`), fullPage: true });
      const widths = await page.evaluate(() => ({ scrollWidth: document.documentElement.scrollWidth, clientWidth: document.documentElement.clientWidth }));
      check(widths.scrollWidth <= widths.clientWidth + 1, `[${audience} ${width}px ${route}] page has horizontal overflow: ${widths.scrollWidth}/${widths.clientWidth}`);
      violations.push(...await page.evaluate(() => window.__cspViolations || []));
      check(errors.length === 0, `[${audience} ${width}px ${route}] browser errors: ${errors.join(' | ') || 'none'}`);
      check(violations.length === 0, `[${audience} ${width}px ${route}] CSP violations: ${violations.join(' | ') || 'none'}`);
      if (route === '/admin/dashboard') {
        check(await page.getByText('Shortcuts', { exact: true }).count() === 0, `[admin ${width}px] shortcuts card absent`);
        for (const label of ['Site content', 'Committees', 'Members']) check(await page.locator(`#appSidebar a[title="${label}"]`).count() === 1, `[admin ${width}px] sidebar retains ${label}`);
      }
      if (route === '/admin/requests' || route === '/admin/committee-requests' || route === '/member/requests' || route === '/member/committee-requests') {
        const header = page.locator('.header-search');
        const targetForm = page.locator(await header.getAttribute('data-sync-target'));
        const targetAction = await targetForm.getAttribute('action');
        const search = header.locator('input[type="search"]');
        await search.fill('UAT');
        await search.press('Enter');
        await page.waitForFunction(() => document.querySelector('[data-async-filter]')?.getAttribute('aria-busy') !== 'true');
        check(new URL(page.url()).pathname === new URL(targetAction, base).pathname, `[${audience} ${width}px] section search remains scoped`);
        check(await targetForm.locator('input[name="q"]').inputValue() === 'UAT', `[${audience} ${width}px] section search syncs into target filters`);
      }
      if (route === '/member/documents' || route === '/admin/documents') {
        const search = page.locator('.header-search input[type="search"]');
        const documentForm = page.locator('[data-document-filter]');
        await search.fill('UAT');
        await search.press('Enter');
        await page.waitForFunction(() => document.querySelector('[data-document-results]')?.getAttribute('aria-busy') !== 'true');
        check((await page.locator('[data-document-results]').count()) === 1, `[${audience} ${width}px] document filter results remain rendered`);
        check(await documentForm.locator('input[name="q"]').inputValue() === 'UAT', `[${audience} ${width}px] document search syncs into scoped filter`);
        const opener = page.locator('.page-head-actions [data-open-modal="uploadModal"]').first();
        if (await opener.count()) {
          const collapsedBefore = await page.evaluate(() => document.documentElement.classList.contains('sidebar-collapsed'));
          await opener.click();
          await page.locator('#uploadModal.is-open').waitFor();
          const modalGeometry = await page.evaluate(() => ({
            viewport: document.documentElement.clientWidth,
            panel: document.querySelector('#uploadModal .uim-modal-panel')?.getBoundingClientRect().width ?? 0,
            visible: document.querySelector('#uploadModal')?.getClientRects().length > 0,
          }));
          const collapsedAfter = await page.evaluate(() => document.documentElement.classList.contains('sidebar-collapsed'));
          check(modalGeometry.visible && modalGeometry.panel > 0 && modalGeometry.panel <= modalGeometry.viewport && collapsedBefore === collapsedAfter, `[${audience} ${width}px] upload modal fits viewport without changing sidebar preference (${modalGeometry.panel}/${modalGeometry.viewport})`);
          await page.keyboard.press('Escape');
          await page.waitForFunction(() => document.querySelector('#uploadModal')?.hidden === true);
        }
      }
      if (route === '/admin/council-roster') {
        const hasRows = await page.locator('.roster-directory-card').count() > 0;
        const emptyState = await page.getByText('No council roster entries match these filters.', { exact: true }).count() > 0;
        check(hasRows || emptyState, `[admin ${width}px] roster renders rows or its authorized empty state`);
      }
      if (route === '/member/guest-requests') {
        const opener = page.locator('[data-guest-request-grid] [data-open-modal]').first();
        if (await opener.count()) {
          await opener.click();
          const modal = page.locator('.guest-request-modal');
          await modal.waitFor();
          const bounds = await modal.evaluate(el => ({ height: el.clientHeight, max: getComputedStyle(el).maxHeight, viewport: innerHeight }));
          check(bounds.height <= bounds.viewport && bounds.max !== 'none', `[member ${width}px] guest detail modal is viewport bounded`);
          await page.keyboard.press('Escape');
          await page.waitForFunction(() => document.querySelector('.guest-request-modal')?.hidden === true || document.querySelector('.guest-request-modal')?.getAttribute('aria-hidden') === 'true');
        }
      }
      }
    }
    await context.close();
  }
} finally {
  await browser.close();
}

if (failures.length) {
  console.error(`\n${failures.length} responsive check(s) failed`);
  failures.forEach((failure) => console.error(`- ${failure}`));
  process.exit(1);
}

console.log(`Responsive checks passed for ${viewports.length} public viewports.`);
