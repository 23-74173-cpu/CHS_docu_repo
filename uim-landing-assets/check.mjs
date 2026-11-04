// Focused, read-only standalone checks. No Laravel requests or database access.
import assert from 'node:assert/strict';
import { mkdir, writeFile } from 'node:fs/promises';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';
import { chromium } from 'playwright';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const output = path.join(root, 'uim-landing-assets', 'previews');
await mkdir(output, { recursive: true });
const browser = await chromium.launch({ executablePath: process.env.UIM_CHROMIUM_PATH || '/usr/bin/chromium', headless: true });
const report = [];
try {
  for (const concept of ['a', 'b']) {
    for (const width of [1440, 1024, 768, 390]) {
      const context = await browser.newContext({ viewport: { width, height: 1000 }, hasTouch: true });
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
      await context.route('http://**/*', route => route.abort());
      await context.route('https://**/*', route => route.abort());
      const url = pathToFileURL(path.join(root, `uim-landing-concept-${concept}.html`)).href;
      await page.goto(url);
      await page.waitForFunction(() => window.__ready);
      await page.evaluate(() => document.fonts.ready);
      await page.waitForTimeout(1100);
      const overflow = async label => assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${concept}/${width}/${label}: horizontal overflow`);
      await overflow('entry');
      await page.screenshot({ path: path.join(output, `concept-${concept}-${width}.png`), fullPage: concept === 'b', animations: 'disabled' });
      assert.equal(await page.locator('[data-next]').count(), 1);
      await page.locator('[data-next]').click();
      assert.match(await page.locator('[data-counter]').textContent(), /02/);
      await page.locator('[data-carousel]').focus();
      await page.keyboard.press('ArrowRight');
      assert.match(await page.locator('[data-counter]').textContent(), /03/);
      await page.keyboard.press('Home');
      assert.match(await page.locator('[data-counter]').textContent(), /01/);
      await page.locator('[data-go-slide="3"]').click();
      assert.match(await page.locator('[data-counter]').textContent(), /04/);
      await page.locator('[data-prev]').click();
      assert.match(await page.locator('[data-counter]').textContent(), /03/);
      await page.locator('[data-go-slide="0"]').click();

      // Touch gesture is dispatched to the real carousel listeners.
      await page.locator('[data-stage]').dispatchEvent('touchstart', { changedTouches: [{ identifier: 1, clientX: 250, clientY: 100 }] });
      await page.locator('[data-stage]').dispatchEvent('touchend', { changedTouches: [{ identifier: 1, clientX: 100, clientY: 105 }] });
      assert.match(await page.locator('[data-counter]').textContent(), /02/);

      if (concept === 'b') {
        await page.locator('[data-room-link="leadership"]').click();
        await overflow('leadership');
        await page.screenshot({ path: path.join(output, `concept-b-people-${width}.png`), fullPage: true, animations: 'disabled' });
      }
      assert.equal(await page.locator('[data-leaders] [data-person]').count(), 4);
      const firstPerson = page.locator('[data-leaders] [data-person]').first();
      await firstPerson.click();
      assert.equal(await page.locator('dialog[open]').count(), 1);
      await page.keyboard.press('Tab');
      assert.ok(await page.evaluate(() => document.querySelector('dialog').contains(document.activeElement)));
      await page.keyboard.press('Escape');
      assert.equal(await page.locator('dialog[open]').count(), 0);
      assert.ok(await firstPerson.evaluate(element => element === document.activeElement));

      if (concept === 'b') { await page.locator('[data-room-link="committees"]').click(); }
      const allPeople = new Set(await page.locator('[data-leaders] [data-person]').evaluateAll(elements => elements.map(element => element.dataset.person)));
      for (const [index, count] of [[0, 7], [1, 5], [2, 6]]) {
        await page.locator(`[data-committee="${index}"]`).click();
        assert.equal(await page.locator('[data-roster] [data-person]').count(), count);
        for (const id of await page.locator('[data-roster] [data-person]').evaluateAll(elements => elements.map(element => element.dataset.person))) allPeople.add(id);
        await page.locator('[data-roster]').scrollIntoViewIfNeeded();
        await page.locator('[data-roster] img').evaluateAll(images => Promise.all(images.map(image => image.decode())));
        await overflow(`committee-${index}`);
        if (index === 1) {
          assert.match(await page.locator('[data-roster]').textContent(), /Facilitating Officer/);
        }
        if (index === 0) {
          await page.screenshot({ path: path.join(output, `concept-${concept}-committee-${width}.png`), fullPage: concept === 'b', animations: 'disabled' });
        }
      }
      assert.equal(allPeople.size, 21);
      await page.locator('[data-roster-search]').fill('zzzznothing');
      assert.equal(await page.locator('[data-roster] [data-person]').count(), 0);
      assert.match(await page.locator('[data-search-status]').textContent(), /No matching people/);
      await page.locator('[data-roster-search]').fill('');
      assert.equal(await page.locator('[data-roster] [data-person]').count(), 6);

      await page.locator('.directory-details summary').click();
      assert.equal(await page.locator('[data-directory-item]').count(), 7);
      await page.locator('[data-directory-item="CAMS"]').click();
      assert.match(await page.locator('dialog').textContent(), /Provisional/);
      await page.keyboard.press('Escape');
      await page.locator('[data-seal-tour]').click();
      assert.equal(await page.locator('[data-seal-index]').count(), 11);
      await page.locator('[data-seal-next]').click();
      assert.match(await page.locator('#dialog-title').textContent(), /CFIM/);
      await page.keyboard.press('ArrowLeft');
      assert.match(await page.locator('#dialog-title').textContent(), /CHS Student Council/);
      await page.keyboard.press('Escape');

      if (concept === 'b') { await page.locator('[data-room-link="requests"]').click(); }
      await page.locator('[data-request-list] [data-request="cfim"]').click();
      assert.match(await page.locator('dialog').textContent(), /Nothing is submitted/);
      assert.equal(await page.locator('dialog a[target="_blank"]').getAttribute('href'), 'http://127.0.0.1:8000/request/cfim');
      await page.keyboard.press('Escape');
      if (concept === 'b') {
        await overflow('requests');
        await page.screenshot({ path: path.join(output, `concept-b-requests-${width}.png`), fullPage: true, animations: 'disabled' });
        await page.locator('[data-room-link="contact"]').click();
        await overflow('contact');
      }
      await page.locator('[data-contact="Council"]').click();
      await page.locator('textarea[name="message"]').fill('A local prototype check. Do not send.');
      await page.locator('.contact-form [type="submit"]').click();
      assert.match(await page.locator('.mail-preview').textContent(), /prepared, not sent/);
      assert.match(await page.locator('.mail-preview a').getAttribute('href'), /^mailto:conahssc/);
      await page.screenshot({ path: path.join(output, `concept-${concept}-contact-dialog-${width}.png`) });
      await page.keyboard.press('Escape');
      if (concept === 'a' && !await page.locator('.login-link').isVisible()) {
        await page.locator('.menu-toggle').click();
      }
      await page.locator('[data-preview="login"]:visible').first().click();
      assert.equal(await page.locator('dialog input[type="password"]').count(), 0);
      assert.equal(await page.locator('dialog a').getAttribute('href'), 'http://127.0.0.1:8000/login');
      await page.keyboard.press('Escape');

      if (concept === 'a' && width <= 800) {
        await page.locator('.menu-toggle').click();
        assert.equal(await page.locator('.menu-toggle').getAttribute('aria-expanded'), 'true');
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('.menu-toggle').getAttribute('aria-expanded'), 'false');
      }
      await page.evaluate(() => { document.querySelectorAll('img').forEach(image => image.loading = 'eager'); });
      await page.waitForTimeout(150);
      const broken = await page.locator('img').evaluateAll(images => images.filter(image => !image.complete || image.naturalWidth === 0).map(image => image.src));
      assert.deepEqual(broken, []);
      assert.deepEqual(errors, []);
      // Duplicate IDs / unnamed interactive controls are simple semantic guards, not a WCAG audit.
      assert.deepEqual(await page.evaluate(() => [...document.querySelectorAll('[id]')].map(e => e.id).filter((id, i, ids) => ids.indexOf(id) !== i)), []);
      report.push({ concept, width, people: allPeople.size, status: 'passed', errors, broken });
      await context.close();
    }
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, reducedMotion: 'reduce' });
    const url = pathToFileURL(path.join(root, `uim-landing-concept-${concept}.html`)).href;
    await page.goto(`${url}?reduce=1&t=0.4`);
    await page.evaluate(() => document.fonts.ready);
    assert.equal(await page.evaluate(() => document.documentElement.dataset.reduce), 'true');
    await page.screenshot({ path: path.join(output, `concept-${concept}-reduced-motion.png`) });
    await page.close();
    for (const t of [0, 0.4, 2]) {
      const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
      await page.goto(`${url}?t=${t}`);
      await page.evaluate(() => document.fonts.ready);
      await page.screenshot({ path: path.join(output, `concept-${concept}-motion-${t}.png`) });
      await page.close();
    }
  }
  await writeFile(path.join(output, 'validation.json'), JSON.stringify(report, null, 2));
  console.log(JSON.stringify(report, null, 2));
} finally {
  await browser.close();
}
