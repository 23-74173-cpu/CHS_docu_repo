// Contact-flow checks for recipient resolution, privacy, validation, and success UI.
// Run against a real local app: BASE_URL=http://127.0.0.1:8000 node tests/browser/contact-flow.mjs

import { chromium } from 'playwright';

const base = process.env.BASE_URL || 'http://127.0.0.1:8000';
const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
const page = await context.newPage();
const failures = [];

function check(condition, message) {
  if (! condition) failures.push(message);
}

try {
  await page.goto(`${base}/`, { waitUntil: 'networkidle' });
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += 500) {
      window.scrollTo(0, y);
      await new Promise((resolve) => setTimeout(resolve, 80));
    }
    document.querySelectorAll('[data-lazy-section]').forEach((section) => window.UIMLazy?.hydrate(section));
    window.scrollTo(0, 0);
  });
  await page.waitForTimeout(250);

  const privateEmails = [
    'balboamarwinpaul@gmail.com',
    '24-79599@g.batstate-u.edu.ph',
    '25-73280@g.bastate-u.edu.ph',
  ];
  const html = await page.content();
  privateEmails.forEach((email) => check(!html.includes(email), `private email leaked into public HTML: ${email}`));

  const buttons = page.locator('[data-contact][data-recipient-id]');
  const count = await buttons.count();
  const ids = await buttons.evaluateAll((elements) => elements.map((element) => element.dataset.recipientId));
  check(count === 22, `expected 22 person contact buttons, found ${count}`);
  check(ids.every(Boolean), 'every person contact button has a recipient id');
  check(new Set(ids).size === 21, `duplicate appearances should resolve to 21 people, found ${new Set(ids).size}`);

  for (let index = 0; index < count; index += 1) {
    const button = buttons.nth(index);
    const expected = await button.getAttribute('data-recipient-id');
    const label = await button.getAttribute('data-to');
    await button.click({ force: true });
    check(await page.locator('#contactModal.open').count() === 1, `contact modal did not open for button ${index + 1}`);
    check(await page.locator('#cRecipient').inputValue() === expected, `button ${index + 1} resolved to the wrong recipient`);
    check((await page.locator('#cTo').inputValue()).includes(label.split(' (')[0]), `button ${index + 1} shows the wrong recipient label`);
    await page.locator('#contactModal .backdrop[data-close]').click({ position: { x: 2, y: 2 } });
    check(await page.locator('#contactModal.open').count() === 0, `contact modal closes for button ${index + 1}`);
  }

  await buttons.first().click({ force: true });
  await page.route('**/contact', async (route) => {
    await route.fulfill({ status: 422, contentType: 'application/json', body: JSON.stringify({ message: 'Validation failed.' }) });
  });
  await page.fill('#cName', 'A Student');
  await page.fill('#cEmail', 'student@example.com');
  await page.fill('#cSubject', 'A question');
  await page.fill('#cMsg', 'Please help me find the right committee.');
  await page.locator('#contactForm button[type="submit"]').click();
  await page.locator('#contactError:not([hidden])').waitFor();
  check(await page.locator('#contactError').textContent() === 'Validation failed.', 'contact error feedback is not displayed');
  await page.unroute('**/contact');
  await page.route('**/contact', async (route) => {
    await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ message: 'Your message is queued for delivery to the council. Queuing is not a guarantee of delivery or a reply.' }) });
  });
  await page.fill('#cName', 'A Student');
  await page.fill('#cEmail', 'student@example.com');
  await page.fill('#cSubject', 'A question');
  await page.fill('#cMsg', 'Please help me find the right committee.');
  await page.locator('#contactForm button[type="submit"]').click();
  await page.locator('#contactSuccess.show').waitFor();
  check(await page.locator('#contactSuccess.show').count() === 1, 'contact success feedback is not displayed');
} finally {
  await context.close();
  await browser.close();
}

if (failures.length) {
  console.error(`\n${failures.length} contact-flow check(s) failed`);
  failures.forEach((failure) => console.error(`- ${failure}`));
  process.exit(1);
}

console.log('Contact-flow checks passed.');
