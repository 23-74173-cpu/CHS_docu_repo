// Authored dormant request overlay + existing public close owner. No exposure,
// application boot, requests, authentication or database operations.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const landing = read('resources/views/uim-alternative.blade.php');
const css = landing.slice(landing.indexOf('/* TODO: confirm web-font license */'), landing.indexOf('</style>', landing.indexOf('/* TODO: confirm web-font license */')));
const overlays = landing.slice(landing.indexOf('<!-- Contact modal -->'), landing.indexOf('<x-confirm-modal />'))
  .replace(/\{\{ route\('contact.store'\) \}\}/g, '/contact')
  .replace(/<x-icon name="[^"]+"\s*\/>/g, '<svg width="18" height="18" aria-hidden="true"><path d="M2 2l12 12M14 2 2 14" stroke="currentColor"/></svg>');
const block = landing.slice(landing.indexOf('/* B5-PUBLIC-FORMS-START */'), landing.indexOf('/* B5-PUBLIC-FORMS-END */'));
const clicks = landing.slice(landing.indexOf('document.addEventListener("click", function(e){\n if(e.target.closest("[data-open-contact]"))'), landing.indexOf('document.addEventListener("keydown", function(e){ if(e.key === "Escape"'));
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<style>${read('public/css/ui.css')}${css}${read('public/css/landing-reference.css')}</style><header id="siteHeader"><button id="opener">Open</button></header><main id="main"><h1>Public fixture</h1></main>${overlays}`);
  await page.addScriptTag({ content: block + clicks });
  for (const width of [320, 375, 390, 430, 768, 1024, 1440]) {
    await page.setViewportSize({ width, height: 812 });
    await page.locator('#opener').focus();
    await page.evaluate(() => UIMPublicOverlay.open(document.querySelector('#requestModal'), document.querySelector('#opener')));
    const close = page.getByRole('button', { name: 'Close request dialog', exact: true });
    const bounds = await close.boundingBox();
    assert.ok(bounds.width >= 44 && bounds.height >= 44, `${width}: adequate close target`);
    await close.focus();
    await page.keyboard.press('Enter');
    assert.equal(await page.locator('#requestModal').getAttribute('aria-hidden'), 'true');
    assert.equal(await page.locator('#opener').evaluate(el => el === document.activeElement), true, 'existing close owner restores focus');
  }
  assert.equal(requests, 0);
  console.log('PASS H4 public request close: authored markup + existing close runtime, seven widths, keyboard/return; zero network');
} finally { await browser.close(); }
