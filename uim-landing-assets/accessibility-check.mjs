// Optional focused checks using the repository's existing Playwright and axe-core.
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { writeFile } from 'node:fs/promises';
import { chromium } from 'playwright';
const require = createRequire(import.meta.url);
const browser = await chromium.launch({ executablePath: process.env.UIM_CHROMIUM_PATH || '/usr/bin/chromium', headless: true });
const results = [];
try {
  for (const concept of ['a','b']) {
    for (const width of [1440,390,320]) {
      const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion:'reduce' });
      await page.goto(`http://127.0.0.1:8766/uim-landing-concept-${concept}.html`);
      await page.waitForFunction(() => window.__ready);
      await page.evaluate(() => document.fonts.ready);
      await page.addScriptTag({path:require.resolve('axe-core/axe.min.js')});
      const states = concept === 'a' ? ['entry'] : ['gallery','leadership','committees','requests','contact'];
      for (const state of states) {
        if (concept === 'b') { await page.locator(`[data-room-link="${state}"]`).click(); }
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        const result = await page.evaluate(async () => {
          const result = await axe.run(document, {runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21aa']}});
          return result.violations.map(({id,impact,description,nodes}) => ({id,impact,description,nodes:nodes.map(({target,failureSummary})=>({target,failureSummary}))}));
        });
        results.push({concept,width,state,violations:result});
      }
      if (concept === 'b') {
        await page.locator('[data-room-link="committees"]').click();
        await page.locator('.skip').focus();
        await page.keyboard.press('Enter');
        assert.equal(await page.locator('#committees').isVisible(), true, 'Skip must preserve current room');
        assert.equal(await page.evaluate(() => document.activeElement.id), 'main');
        await page.locator('[data-room-link="leadership"]').click();
        await page.goBack();
        assert.equal(await page.locator('#committees').isVisible(), true, 'History restores previous room');
      }
      await page.locator('[data-contact="Council"]').evaluate(button => button.click());
      const dialogResult = await page.evaluate(async () => {
        const result = await axe.run(document.querySelector('dialog'), {runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21aa']}});
        return result.violations.map(({id,impact,nodes}) => ({id,impact,nodes:nodes.map(({target,failureSummary})=>({target,failureSummary}))}));
      });
      results.push({concept,width,state:'contact-dialog',violations:dialogResult});
      for (let i=0;i<15;i++) {
        await page.keyboard.press('Tab');
        assert.ok(await page.evaluate(() => document.querySelector('dialog').contains(document.activeElement)), 'Focus remains inside dialog');
      }
      await page.close();
    }
  }
  await writeFile(new URL('./previews/accessibility.json', import.meta.url), JSON.stringify(results,null,2));
  const violations = results.filter(result => result.violations.length);
  console.log(JSON.stringify({states:results.length,violations},null,2));
  assert.equal(violations.length,0,'Review accessibility findings');
} finally { await browser.close(); }
