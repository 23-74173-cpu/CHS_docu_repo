// Responsive geometry checks for the public landing page and authenticated shells.
// Run against a real local app: BASE_URL=http://127.0.0.1:8000 node tests/browser/responsive-layout.mjs

import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const base = process.env.BASE_URL || 'http://127.0.0.1:8000';
const output = process.env.SCREENSHOT_DIR || '/tmp/uim-responsive';
const viewports = [
  ['small-phone', 320, 568],
  ['mobile', 375, 667],
  ['large-mobile', 430, 932],
  ['tablet-portrait', 768, 1024],
  ['tablet-landscape', 1024, 768],
  ['small-laptop', 1280, 800],
  ['laptop', 1440, 900],
  ['desktop', 1920, 1080],
];

fs.mkdirSync(output, { recursive: true });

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
    page.on('console', (message) => {
      if (message.type() === 'error') consoleErrors.push(message.text());
    });
    page.on('pageerror', (error) => runtimeErrors.push(error.message));
    page.on('response', (response) => {
      if (response.status() >= 400) failedResources.push(response.url());
    });

    await page.goto(`${base}/`, { waitUntil: 'networkidle' });
    const landingPath = new URL(page.url()).pathname;
    const committeeSection = await page.locator('#committees').count() ? 'committees' : 'mainPanels';
    for (const section of ['top', committeeSection, 'leadership', 'contact']) {
      if (section === 'top') {
        await page.locator('a[href="#top"]').first().click();
      } else if (width < 1024) {
        await page.click('#burger');
        await page.locator(`#mobileMenu a[href="#${section}"]`).click();
      } else {
        await page.locator(`.nav-desktop a[href="#${section}"]`).click();
      }
      await page.waitForTimeout(1000);
      const navigation = await page.evaluate((sectionName) => {
         const target = sectionName === 'mainPanels'
           ? document.querySelector('#mainPanels .committee-panel')
           : document.getElementById(sectionName);
        const header = document.querySelector('.site-header');
        if (!target || !header) return null;
        const targetRect = target.getBoundingClientRect();
        const headerRect = header.getBoundingClientRect();
        const atDocumentEnd = targetRect.bottom <= window.innerHeight + 1;

        return {
          path: window.location.pathname,
          hash: window.location.hash,
          visible: targetRect.top < window.innerHeight && targetRect.bottom > 0,
          clearOfHeader: targetRect.top >= headerRect.bottom - 2 || atDocumentEnd,
        };
      }, section);
      check(navigation?.path === landingPath, `[${label}] ${section} navigation keeps the landing pathname`);
      check(navigation?.hash === `#${section}`, `[${label}] ${section} navigation preserves its direct link`);
      check(navigation?.visible === true, `[${label}] ${section} navigation scrolls to the section`);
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
    await page.evaluate((section) => document.querySelector(`#${section}`)?.scrollIntoView({ behavior: 'auto', block: 'start' }), committeeSection);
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
    check(await page.locator('#mainPanels [data-open-request]').count() === 3, `[${label}] operational request actions render`);
    await page.locator('#mainPanels [data-open-request]').first().click();
    check(await page.locator('#requestModal.open').count() === 1, `[${label}] request action opens the login-gated modal`);
    check(await page.locator('#requestModal a[href*="/login"]').count() === 1, `[${label}] request modal exposes the login action`);
    await page.locator('#requestModal .backdrop').click({ position: { x: 2, y: 2 } });
    await page.goto(base);

    await page.locator('.hero-ctas [data-open-contact]').click();
    check(await page.locator('#contactModal.open').count() === 1, `[${label}] contact modal opens`);
    const modal = await page.locator('#contactModal .panel').boundingBox();
    check(!!modal && modal.width <= width, `[${label}] contact modal fits viewport`);
    await page.locator('#contactModal .backdrop').click({ position: { x: 2, y: 2 } });
    check(await page.locator('#contactModal.open').count() === 0, `[${label}] contact modal closes`);

    await context.close();
  }

  const memberEmail = process.env.TEST_MEMBER_EMAIL;
  const memberPassword = process.env.TEST_MEMBER_PASSWORD;
  if (memberEmail && memberPassword) {
    for (const route of ['/member/dashboard', '/member/documents', '/member/requests', '/member/profile']) {
      const context = await browser.newContext({ viewport: { width: 320, height: 568 } });
      const page = await context.newPage();
      await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
      await page.fill('input[name="email"]', memberEmail);
      await page.fill('input[name="password"]', memberPassword);
      await Promise.all([page.waitForURL('**/member/dashboard'), page.click('button[type="submit"]')]);
      await page.goto(`${base}${route}`, { waitUntil: 'networkidle' });
      await page.screenshot({ path: path.join(output, `member-${route.slice(1).replaceAll('/', '-')}.png`), fullPage: true });
      const widths = await page.evaluate(() => ({ scrollWidth: document.documentElement.scrollWidth, clientWidth: document.documentElement.clientWidth }));
      check(widths.scrollWidth <= widths.clientWidth + 1, `[member ${route}] page has horizontal overflow: ${widths.scrollWidth}/${widths.clientWidth}`);
      await context.close();
    }
  } else {
    console.warn('Authenticated responsive checks skipped: set TEST_MEMBER_EMAIL and TEST_MEMBER_PASSWORD to enable them.');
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
