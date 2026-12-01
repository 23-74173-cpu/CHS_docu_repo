// Exercise the published carousel's pause/resume control without Laravel,
// network requests, or a database.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = file => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
const component = read('resources/views/components/logo-carousel.blade.php');
const carouselScript = read('public/js/pages/logo-carousel.js');
const pageStyles = read('resources/views/uim-alternative.blade.php');
const styleStart = pageStyles.indexOf('/* TODO: confirm web-font license */');
const inlineStyles = pageStyles.slice(styleStart, pageStyles.indexOf('</style>', styleStart));
const landingStyles = read('public/css/landing-reference.css');

assert.match(component, /data-logo-toggle/, 'the carousel exposes a pause control');

const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  await page.setContent(`
    <style>${read('public/css/ui.css')}\n${inlineStyles}\n${landingStyles}</style>
    <section class="hero"><div class="wrap hero-grid"><div><p class="kicker">Student Council</p><h1>Unified Internal Mechanism</h1></div><figure class="hero-figure"><section class="logo-carousel" data-logo-carousel>
      <div class="logo-track"><div data-logo-slide class="logo-slide is-active"><div class="logo-stage"><div class="ui-img is-loaded"><span class="ui-img-el">Seal</span></div></div>First logo</div>
      <div data-logo-slide class="logo-slide" aria-hidden="true" inert><div class="logo-stage">Second</div>Second logo</div></div>
      <div class="logo-nav">
        <button type="button" class="logo-autoplay-toggle" data-logo-toggle aria-label="Pause logo rotation">Pause</button>
        <button type="button" data-logo-dot="0" aria-current="true">First</button>
        <button type="button" data-logo-dot="1">Second</button>
      </div>
    </section></figure></div></section>
  `);
  await page.evaluate(() => {
    const intervals = new Map();
    const motionListeners = new Set();
    const motionQuery = {
      matches: false,
      addEventListener(type, listener) {
        if (type === 'change') motionListeners.add(listener);
      },
      removeEventListener(type, listener) {
        if (type === 'change') motionListeners.delete(listener);
      },
    };
    let nextId = 0;
    window.matchMedia = () => motionQuery;
    window.__setReducedMotion = matches => {
      motionQuery.matches = matches;
      motionListeners.forEach(listener => listener({ matches }));
    };
    window.setInterval = (callback) => {
      const id = ++nextId;
      intervals.set(id, callback);
      return id;
    };
    window.clearInterval = id => intervals.delete(id);
    window.__intervalCount = () => intervals.size;
    window.__tickCarousel = () => intervals.values().next().value?.();
  });
  await page.addScriptTag({ content: carouselScript });

  const toggle = page.locator('[data-logo-toggle]');
  for (const width of [1440, 1024, 768, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width}px carousel has no horizontal overflow`);
    const rect = await toggle.boundingBox();
    assert.ok(rect && rect.width >= 44 && rect.height >= 44, `${width}px pause control remains touch-sized`);
  }
  assert.equal(await page.evaluate(() => window.__intervalCount()), 1, 'rotation starts normally');
  await toggle.click();
  assert.equal(await toggle.innerText(), 'Resume');
  assert.equal(await toggle.getAttribute('aria-label'), 'Resume logo rotation');
  assert.equal(await page.evaluate(() => window.__intervalCount()), 0, 'pause clears the timer');
  await page.evaluate(() => window.__tickCarousel());
  assert.equal(await page.locator('[data-logo-slide].is-active').count(), 1);
  assert.match(await page.locator('[data-logo-slide].is-active').innerText(), /First logo/);

  await toggle.click();
  assert.equal(await toggle.innerText(), 'Pause');
  assert.equal(await toggle.getAttribute('aria-label'), 'Pause logo rotation');
  assert.equal(await page.evaluate(() => window.__intervalCount()), 0, 'rotation stays stopped while its controls retain focus');
  await page.evaluate(() => document.activeElement.blur());
  assert.equal(await page.evaluate(() => window.__intervalCount()), 1, 'rotation resumes after leaving the controls');
  await page.evaluate(() => window.__tickCarousel());
  assert.match(await page.locator('[data-logo-slide].is-active').innerText(), /Second logo/);
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.evaluate(() => window.__setReducedMotion(true));
  assert.equal(await page.evaluate(() => window.__intervalCount()), 0, 'enabling reduced motion stops existing autoplay');
  await page.emulateMedia({ reducedMotion: 'no-preference' });
  await page.evaluate(() => window.__setReducedMotion(false));
  assert.equal(await page.evaluate(() => window.__intervalCount()), 1, 'disabling reduced motion resumes unless manually paused');

  await page.emulateMedia({ reducedMotion: 'reduce' });
  assert.equal(await toggle.evaluate(button => getComputedStyle(button).display), 'none', 'pause control is unnecessary when autoplay is disabled');

  const reducedPage = await browser.newPage();
  await reducedPage.emulateMedia({ reducedMotion: 'reduce' });
  await reducedPage.setContent('<section data-logo-carousel><div data-logo-slide class="is-active">One</div><div data-logo-slide>Two</div></section>');
  await reducedPage.evaluate(() => {
    window.__intervalCount = 0;
    window.setInterval = () => { window.__intervalCount += 1; return 1; };
    window.clearInterval = () => {};
  });
  await reducedPage.addScriptTag({ content: carouselScript });
  assert.equal(await reducedPage.evaluate(() => window.__intervalCount), 0, 'reduced motion remains manual-only');

  console.log('PASS: carousel pause/resume, accessible changing labels, stable slide while paused, and reduced-motion manual mode.');
} finally {
  await browser.close();
}
