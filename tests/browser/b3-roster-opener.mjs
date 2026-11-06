// Synthetic empty/populated roster, actual authored opener and modal runtime.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const view = read('resources/views/guest-requests/roster.blade.php');
const opener = view.match(/<button[^>]*data-open-modal="councilRosterModal"[\s\S]*?<\/button>/)[0].replace(/<x-icon[^>]*\/>/, '');
const browser = await chromium.launch({ headless: true });
try {
  let checks = 0;
  for (const width of [320, 768, 1440]) {
    for (const state of ['empty', 'table', 'card']) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      let requests = 0;
      await page.route('**/*', route => { requests++; return route.abort(); });
      const content = state === 'table' ? '<table><tr><td>Synthetic roster entry</td></tr></table>' : state === 'card' ? '<article class="person-card">Synthetic roster entry</article>' : 'No entries; choose Add or update roster entry above.';
      await page.setContent(`${opener}<div>${content}</div><div id="councilRosterModal" class="uim-modal" hidden><div class="uim-modal-panel"><h2>Add or update roster entry</h2><form method="post"><input name="name"><input name="email" type="email"><input data-actor-password name="actor_password" type="password"><button type="button" data-close-modal>Cancel</button><button type="submit">Save entry</button></form></div></div>`);
      await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
      await page.evaluate(() => {
        window.submits = 0;
        document.querySelector('form').addEventListener('submit', event => { window.submits++; event.preventDefault(); });
      });
      const trigger = page.getByRole('button', { name: 'Add or update roster entry', exact: true });
      await trigger.focus(); await page.keyboard.press('Enter');
      assert.equal(await page.locator('#councilRosterModal').isVisible(), true);
      await page.getByRole('button', { name: 'Cancel', exact: true }).click();
      await page.waitForFunction(() => document.querySelector('#councilRosterModal').hidden);
      assert.equal(await trigger.evaluate(el => el === document.activeElement), true);
      assert.equal(await page.evaluate(() => window.submits), 0);
      assert.equal(requests, 0);
      checks++;
      await page.close();
    }
  }
  console.log(`PASS: roster toolbar opener/cancel works for empty/table/card at 320/768/1440 (${checks} cases); keyboard focus returns and zero writes`);
} finally { await browser.close(); }
