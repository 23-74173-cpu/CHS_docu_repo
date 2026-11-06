// Authored contact markup/CSS + real B5 runtime, with synthetic data and fetch.
// No application boot, authentication, database, external assets or network writes.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = file => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
const landing = read('resources/views/uim-alternative.blade.php');
const css = landing.slice(landing.indexOf('/* TODO: confirm web-font license */'), landing.indexOf('</style>', landing.indexOf('/* TODO: confirm web-font license */')));
const paths = Object.fromEntries([...read('resources/views/components/icon.blade.php').matchAll(/'([^']+)' => '([^']+)'/g)].map(match => [match[1], match[2]]));
const contact = landing.slice(landing.indexOf('<!-- Contact modal -->'), landing.indexOf('<!-- Request modal -->'))
  .replace(/\{\{ route\('contact.store'\) \}\}/g, '/contact')
  .replace(/<x-icon name="([^"]+)"\s*\/>/g, (_, name) => {
    assert.ok(paths[name], `Icon ${name} must exist in the shared icon set`);
    return `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${paths[name]}</svg>`;
  });
assert.ok(!contact.includes('{{') && !contact.includes('<x-'), 'the fixture must use resolved authored markup');
const block = landing.slice(landing.indexOf('/* B5-PUBLIC-FORMS-START */'), landing.indexOf('/* B5-PUBLIC-FORMS-END */'));
const opener = landing.slice(landing.indexOf(' function openContact('), landing.indexOf('const FIELD_TPL'));
const clicks = landing.slice(landing.indexOf('document.addEventListener("click", function(e){\n if(e.target.closest("[data-open-contact]"))'), landing.indexOf('document.addEventListener("keydown", function(e){ if(e.key === "Escape"'));
assert.ok(opener && clicks, 'exercise the real public opener and close-button handler');

const browser = await chromium.launch({ headless: true });
try {
  for (const viewport of [{ width: 1280, height: 1100 }, { width: 768, height: 1024 }, { width: 375, height: 812 }, { width: 320, height: 640 }]) {
    const page = await browser.newPage({ viewport });
    const errors = [];
    let network = 0;
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/*', route => { network++; return route.abort(); });
    await page.setContent(`<style>${read('public/css/ui.css')}\n${css}\n${read('public/css/landing-reference.css')}</style>
      <meta name="csrf-token" content="synthetic">
      <header id="siteHeader"><button id="opener" data-open-contact>Contact</button></header>
      <main id="main"><h1>Requests and contact</h1><p>CHS Student Council · UIM</p></main>
      ${contact}<div class="uim-modal" aria-hidden="true" hidden></div>`);
    await page.addScriptTag({ content: `
      const contactModal = document.getElementById('contactModal');
      const DATA = { council: { contact_id: 7, shortName: 'CHS SC · UIM' } };
      function closeMenu() {}
      window.__viewport = Object.assign(new EventTarget(), { height: ${viewport.height}, offsetTop: 0 });
      Object.defineProperty(window, 'visualViewport', { value: window.__viewport });
      window.__posts = 0;
      window.fetch = function(url, options) {
        window.__posts++;
        window.__payload = Object.fromEntries(options.body.entries());
        window.__csrf = options.headers['X-CSRF-TOKEN'];
        return new Promise(resolve => { window.__respond = (status, body) => resolve(new Response(JSON.stringify(body), {status})); });
      };
    ` });
    await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
    await page.addScriptTag({ content: block });
    await page.addScriptTag({ content: opener + clicks });
    await page.addScriptTag({ type: 'module', content: read('public/js/ui.js') });
    await page.waitForFunction(() => !!window.UIMPage);
    await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
    await page.click('#opener');
    await page.waitForFunction(() => document.activeElement.id === 'cName');
    await page.waitForTimeout(220);

    const geometry = await page.evaluate(() => {
      const panel = document.querySelector('.contact-panel');
      const box = panel.getBoundingClientRect();
      const label = document.querySelector('label[for="cName"]').getBoundingClientRect();
      const input = document.getElementById('cName').getBoundingClientRect();
      return { x: box.x, right: box.right, top: box.top, bottom: box.bottom, scrollWidth: panel.scrollWidth, width: panel.clientWidth, scrollHeight: panel.scrollHeight, height: panel.clientHeight, label: { right: label.right, bottom: label.bottom }, input: { x: input.x, top: input.top }, inert: document.getElementById('main').inert };
    });
    assert.ok(geometry.x >= 0 && geometry.right <= viewport.width, 'modal fits horizontally');
    assert.ok(geometry.top >= 0 && geometry.bottom <= viewport.height, 'modal fits vertically');
    assert.ok(geometry.scrollWidth <= geometry.width + 1, 'no internal horizontal overflow');
    if (viewport.width <= 375) assert.ok(geometry.scrollHeight > geometry.height, 'small screens scroll inside the modal');
    assert.equal(geometry.inert, true);
    if (viewport.width >= 540) assert.ok(geometry.label.right < geometry.input.x, 'desktop labels sit beside fields');
    else assert.ok(geometry.label.bottom <= geometry.input.top, 'mobile labels stack above fields');
    if (viewport.width < 768) assert.equal(await page.locator('[data-contact-illustration]').isVisible(), false);
    await page.screenshot({ path: `/tmp/opencode/contact-modal-${viewport.width}.png` });

    await page.getByRole('button', { name: 'Cancel', exact: true }).click();
    assert.equal(await page.getAttribute('#contactModal', 'aria-hidden'), 'true');
    assert.equal(await page.evaluate(() => document.activeElement.id), 'opener');
    assert.equal(await page.evaluate(() => window.__posts), 0, 'Cancel must not submit');
    await page.click('#opener');
    await page.waitForFunction(() => document.activeElement.id === 'cName');
    await page.evaluate(() => openContact(9, 'Example committee member', document.getElementById('opener')));
    assert.equal(await page.inputValue('#cRecipient'), '9');
    assert.equal(await page.inputValue('#cTo'), 'Example committee member', 'recipient selection must not be hardcoded by the visual design');
    await page.evaluate(() => openContact(7, 'CHS SC · UIM', document.getElementById('opener')));

    await page.focus('.contact-close');
    await page.keyboard.press('Tab');
    assert.equal(await page.evaluate(() => document.activeElement.id), 'cName');
    await page.keyboard.press('Shift+Tab');
    assert.equal(await page.evaluate(() => document.activeElement.className), 'contact-close');

    await page.fill('#cName', 'A Student');
    await page.fill('#cEmail', 'student@example.com');
    await page.fill('#cSubject', 'A question');
    await page.fill('#cMsg', 'Please help me find the right committee.');
    assert.equal(await page.textContent('#contactMessageCount'), '40');
    await page.locator('#contactForm button[type="submit"]').click();
    await page.evaluate(() => window.__respond(422, { message: 'Validation failed.', errors: { message: ['Please add more detail.'] } }));
    await page.waitForFunction(() => document.getElementById('cMsg').getAttribute('aria-invalid') === 'true');
    assert.equal(await page.getAttribute('#cMsg', 'aria-describedby'), 'contactMessageLimit contact-error-message');
    assert.equal(await page.evaluate(() => document.activeElement.id), 'cMsg');
    assert.equal(await page.evaluate(() => window.__csrf), 'synthetic');
    assert.equal(await page.evaluate(() => window.__payload.recipient_id), '7');
    assert.equal(await page.inputValue('#cTo'), 'CHS SC · UIM');
    await page.screenshot({ path: `/tmp/opencode/contact-modal-${viewport.width}-validation.png` });

    // A smaller visual viewport simulates a keyboard without a server or real device.
    await page.evaluate(() => {
      window.__viewport.height = 230;
      window.__viewport.offsetTop = 120;
      window.__viewport.dispatchEvent(new Event('resize'));
    });
    const keyboardBox = await page.locator('.contact-panel').boundingBox();
    assert.ok(keyboardBox.y >= 120 && keyboardBox.y + keyboardBox.height <= 350, 'panel stays within the simulated keyboard viewport');
    await page.locator('#contactForm button[type="submit"]').scrollIntoViewIfNeeded();
    await page.locator('#contactForm button[type="submit"]').click();
    assert.equal(await page.getAttribute('#cMsg', 'aria-describedby'), 'contactMessageLimit', 'clearing errors retains field help');
    await page.evaluate(() => window.__respond(200, { message: 'Your message is queued for delivery to the council. Queuing is not a guarantee of delivery or a reply.' }));
    await page.waitForFunction(() => document.activeElement.id === 'contactSuccessTitle');
    await page.waitForFunction(() => document.getElementById('contactMessageCount').textContent === '0');
    assert.equal(await page.evaluate(() => window.__posts), 2);
    await page.evaluate(() => {
      window.__viewport.height = window.innerHeight;
      window.__viewport.offsetTop = 0;
      window.__viewport.dispatchEvent(new Event('resize'));
    });
    await page.screenshot({ path: `/tmp/opencode/contact-modal-${viewport.width}-success.png` });
    await page.locator('#contactSuccess [data-close]').click();
    assert.equal(await page.evaluate(() => document.getElementById('contactModal').inert), true);
    assert.equal(await page.evaluate(() => document.activeElement.id), 'opener');
    assert.equal(await page.evaluate(() => document.getElementById('main').inert), false);

    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.click('#opener');
    assert.equal(await page.locator('.contact-panel').evaluate(node => getComputedStyle(node).transform), 'none');
    await page.waitForTimeout(120);
    await page.screenshot({ path: `/tmp/opencode/contact-modal-${viewport.width}-reduced.png` });
    await page.locator('.contact-close').click();
    assert.equal(await page.evaluate(() => document.activeElement.id), 'opener');
    assert.equal(network, 0, 'the fixture must not make real network requests');
    assert.deepEqual(errors, []);
    await page.close();
  }
  console.log('PASS: authored contact layout at 1280/768/375/320px, counter, trap/return, linked errors, mocked success, keyboard viewport, close controls and reduced motion; zero network.');
} finally {
  await browser.close();
}
