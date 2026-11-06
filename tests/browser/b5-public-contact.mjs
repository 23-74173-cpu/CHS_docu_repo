// Offline B5 public contact/overlay runtime guard.
// Extracts the marked landing-page block and drives it against synthetic DOM.
// No app server, database, network write, or stored secrets.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const landing = read('resources/views/uim-alternative.blade.php');
const START = '/* B5-PUBLIC-FORMS-START */';
const END = '/* B5-PUBLIC-FORMS-END */';
const start = landing.indexOf(START);
const end = landing.indexOf(END);
assert.ok(start > -1 && end > start, 'B5 block markers must exist in the landing page');
const block = landing.slice(start, end + END.length);

const shell = `
<style>
  .overlay{display:none;position:fixed;inset:0;padding:1rem}
  .overlay.open{display:flex}
  .panel{max-height:90svh;overflow:auto}
  .visually-hidden{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
  .success{display:none}
  .success.show{display:block}
</style>
<meta name="csrf-token" content="synthetic">
<header id="siteHeader"><button id="opener" data-open-contact type="button">Contact</button></header>
<main id="main"><h1>Landing</h1><button id="backgroundButton" type="button">Background</button></main>
<footer id="siteFooter">Footer</footer>
<aside id="mobileMenu" class="nav-drawer" role="dialog" aria-hidden="true" inert><a href="#x">Menu</a></aside>
<div class="overlay" id="contactModal" role="dialog" aria-modal="true" aria-labelledby="contactDialogLabel" aria-hidden="true">
  <div class="backdrop" data-close></div>
  <div class="panel">
    <span class="visually-hidden" id="contactDialogLabel">Contact the council</span>
    <div id="contactFormWrap">
      <h3 id="contactTitle">Contact the council</h3>
      <form data-endpoint="/contact" id="contactForm">
        <div class="field"><label for="cName">Full name</label><input id="cName" name="name" type="text" required></div>
        <div class="field"><label for="cEmail">Email</label><input id="cEmail" name="email" type="email" required></div>
        <div class="field"><label for="cSubject">Subject</label><input id="cSubject" name="subject" type="text" required></div>
        <div class="field"><label for="cTo">To</label><input id="cTo" type="text" readonly value="CHS Student Council"><input id="cRecipient" name="recipient_id" type="hidden" value="1"></div>
        <div class="field"><label for="cMsg">Message</label><textarea id="cMsg" name="message" required></textarea></div>
        <p class="form-error" id="contactError" role="alert" hidden></p>
        <p class="form-error" id="contactUnknown" role="alert" hidden>We couldn’t confirm whether your message was queued. <a href="">Reload this page</a> before sending it again.</p>
        <button id="contactSend" class="btn btn-primary" type="submit">Send message</button>
      </form>
    </div>
    <div class="success" id="contactSuccess" role="status">
      <h3 id="contactSuccessTitle" tabindex="-1">Message queued</h3>
      <p id="contactSuccessMsg"></p>
      <button data-close type="button">Done</button>
    </div>
  </div>
</div>
<div id="uimConfirmModal" class="uim-modal" aria-hidden="true" hidden><button data-close-modal>Cancel</button></div>
`;

async function pageWithContact(browser) {
  const page = await browser.newPage();
  await page.setContent(shell);
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await page.addScriptTag({ content: block });
  await page.addScriptTag({ type: 'module', content: read('public/js/ui.js') });
  await page.waitForFunction(() => !!window.UIMPage);
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.evaluate(() => {
    window.__posts = 0;
    window.__settle = null;
    window.fetch = function (url, options) {
      window.__posts++;
      return new Promise(function (resolve, reject) {
        window.__settle = function (kind, status, body) {
          if (kind === 'reject') { reject(new Error('offline')); return; }
          resolve(new Response(JSON.stringify(body), { status: status, headers: { 'Content-Type': 'application/json' } }));
        };
      });
    };
  });
  return page;
}

async function openContact(page) {
  await page.evaluate(() => {
    const opener = document.getElementById('opener');
    opener.focus();
    document.getElementById('contactFormWrap').style.display = '';
    document.getElementById('contactSuccess').classList.remove('show');
    window.UIMPublicOverlay.open(document.getElementById('contactModal'), opener);
  });
  await page.waitForFunction(() => document.activeElement && document.activeElement.id === 'cName');
}

async function fill(page) {
  await page.fill('#cName', 'A Student');
  await page.fill('#cEmail', 'student@example.com');
  await page.fill('#cSubject', 'A question');
  await page.fill('#cMsg', 'Please help me find the right committee.');
}

async function submit(page) {
  await page.evaluate(() => document.getElementById('contactSend').click());
}

const browser = await chromium.launch({ headless: true });
try {
  // Overlay ownership: trap, inert background, Scroll lock, Escape return.
  const own = await pageWithContact(browser);
  await openContact(own);
  assert.equal(await own.getAttribute('#contactModal', 'aria-hidden'), 'false');
  assert.equal(await own.evaluate(() => document.getElementById('contactModal').classList.contains('open')), true);
  assert.equal(await own.evaluate(() => document.getElementById('main').inert), true, 'background must be inert');
  assert.equal(await own.evaluate(() => document.getElementById('siteHeader').inert), true);
  assert.equal(await own.evaluate(() => document.documentElement.style.overflow), 'hidden');
  assert.ok((await own.evaluate(() => document.querySelector('#contactModal .panel').style.maxHeight)).length > 0);

  await own.focus('#contactSend');
  await own.keyboard.press('Tab');
  assert.equal(await own.evaluate(() => document.activeElement.id), 'cName', 'Tab must wrap to the first control');
  await own.keyboard.press('Shift+Tab');
  assert.equal(await own.evaluate(() => document.activeElement.id), 'contactSend', 'Shift+Tab must wrap to the last control');

  // A shared modal above the overlay owns Escape; the contact entries survive.
  await own.evaluate(() => {
    const confirm = document.getElementById('uimConfirmModal');
    confirm.hidden = false;
    confirm.setAttribute('aria-hidden', 'false');
  });
  await own.keyboard.press('Escape');
  assert.equal(await own.evaluate(() => document.getElementById('contactModal').classList.contains('open')), true, 'Escape must yield to the shared modal');
  await own.evaluate(() => {
    const confirm = document.getElementById('uimConfirmModal');
    confirm.hidden = true;
    confirm.setAttribute('aria-hidden', 'true');
  });
  await own.keyboard.press('Escape');
  assert.equal(await own.evaluate(() => document.getElementById('contactModal').classList.contains('open')), false);
  assert.equal(await own.evaluate(() => document.getElementById('main').inert), false, 'background inert must be restored');
  assert.equal(await own.evaluate(() => document.activeElement.id), 'opener', 'focus must return to the opener');
  assert.equal(await own.evaluate(() => document.documentElement.style.overflow), '');
  await own.close();

  // 422 keeps values, links field errors, and releases the known-failure guard.
  const validation = await pageWithContact(browser);
  await openContact(validation);
  await fill(validation);
  await submit(validation);
  await validation.evaluate(() => window.__settle('resolve', 422, {
    message: 'Validation failed.',
    errors: { email: ['Enter a valid email.'] },
  }));
  await validation.waitForFunction(() => document.querySelector('#contactError') && !document.querySelector('#contactError').hidden);
  assert.equal(await validation.evaluate(() => window.__posts), 1);
  assert.equal(await validation.inputValue('#cEmail'), 'student@example.com', '422 must preserve values');
  assert.equal(await validation.getAttribute('#cEmail', 'aria-invalid'), 'true');
  assert.equal(await validation.getAttribute('#cEmail', 'aria-describedby'), 'contact-error-email');
  assert.equal(await validation.textContent('#contact-error-email'), 'Enter a valid email.');
  assert.equal(await validation.evaluate(() => document.activeElement.id), 'cEmail', 'focus moves to the first invalid field');
  assert.equal(await validation.evaluate(() => document.getElementById('contactForm').dataset.uiBusy), undefined, 'known failure releases the global busy guard');
  assert.equal(await validation.getAttribute('#contactSend', 'aria-busy'), null);

  // A second intentional submit is one POST even when the request is pending.
  await submit(validation);
  assert.equal(await validation.evaluate(() => window.__posts), 2);
  await submit(validation);
  await validation.waitForTimeout(80);
  assert.equal(await validation.evaluate(() => window.__posts), 2, 'a pending attempt must not replay');
  await validation.evaluate(() => window.__settle('resolve', 200, {
    message: 'Your message is queued for delivery to the council. Queuing is not a guarantee of delivery or a reply.',
  }));
  await validation.waitForFunction(() => document.getElementById('contactSuccess').classList.contains('show'));
  assert.equal(await validation.textContent('#contactSuccessTitle'), 'Message queued');
  assert.match(await validation.textContent('#contactSuccessMsg'), /queued for delivery/);
  assert.match(await validation.textContent('#contactSuccessMsg'), /not a guarantee of delivery or a reply/);
  assert.equal(await validation.evaluate(() => document.activeElement.id), 'contactSuccessTitle');
  assert.equal(await validation.inputValue('#cName'), '', 'success clears the submitted values');
  assert.equal(await validation.evaluate(() => document.getElementById('contactForm').dataset.uiBusy), undefined);
  await validation.close();

  // Unknown outcome: no retry invitation, reload affordance, guard stays closed.
  const unknown = await pageWithContact(browser);
  await openContact(unknown);
  await fill(unknown);
  await submit(unknown);
  await unknown.evaluate(() => window.__settle('reject'));
  await unknown.waitForFunction(() => document.querySelector('#contactUnknown') && !document.querySelector('#contactUnknown').hidden);
  assert.equal(await unknown.evaluate(() => document.getElementById('contactForm').dataset.uiBusy), '1');
  assert.equal(await unknown.getAttribute('#contactSend', 'aria-busy'), 'true');
  assert.equal(await unknown.evaluate(() => document.activeElement === document.querySelector('#contactUnknown a')), true);
  await submit(unknown);
  await unknown.waitForTimeout(80);
  assert.equal(await unknown.evaluate(() => window.__posts), 1, 'unknown outcome must not replay');
  assert.equal(await unknown.inputValue('#cEmail'), 'student@example.com', 'unknown outcome keeps the typed values readable');
  await unknown.close();

  console.log('B5 public contact runtime checks passed.');
} finally {
  await browser.close();
}
