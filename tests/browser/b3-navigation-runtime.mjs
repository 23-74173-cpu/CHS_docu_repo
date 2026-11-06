// Real portal/registry/modules against intercepted synthetic GETs, never the app.
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const row = index => `<div data-assignment-row data-assignment-index="${index}" data-assignment-persisted="${index === 0}" data-assignment-removed="false"><select id="assignment-${index}-committee" name="assignments[${index}][committee_key]"><option value="cfim">CFIM</option></select><select data-position-preset name="assignments[${index}][position_preset]"><option>Member</option><option>Other</option></select><div data-position-other hidden><input name="assignments[${index}][position_other]" disabled></div><button type="button" data-remove-assignment>Remove</button><p data-assignment-removal-status hidden>Pending removal</p></div>`;
const editor = `<form id="memberModalForm" data-member-editor><div id="memberAssignments" data-assignment-template="${Buffer.from(row('__INDEX__')).toString('base64')}">${row(0)}</div><button type="button" id="addMemberAssignment">Add assignment</button></form>`;
const dashboard = `<details data-workload-menu><summary>Filters</summary><div class="dashboard-workload-popover"><button data-workload-close>Close</button><input data-workload-filter value="cfim" type="checkbox" checked><span data-workload-hidden-count></span></div></details><form data-workload-range><input type="date"></form><div data-dashboard-workload><button data-workload-view-button="bars">Bars</button><button data-workload-view-button="table">Table</button><button data-workload-all-toggle>All</button><p data-workload-hidden-note></p><p data-workload-no-open></p><p data-workload-no-selected></p><div data-workload-view-panel="bars"><div data-workload-entry data-workload-committee="cfim" data-workload-open="true">Bars</div></div><div data-workload-view-panel="table" hidden><div data-workload-entry data-workload-committee="cfim" data-workload-open="true">Table</div></div></div>`;
const analytics = `<div data-analytics-workload><button data-workload-show-all>All</button><div data-workload-row data-workload-active="true">Active</div><div data-workload-row data-workload-active="false" hidden>Inactive</div></div>`;
const dossier = `<button data-open-modal="dossier">Open dossier</button><div id="dossier" class="uim-modal" data-request-details-modal hidden><div class="uim-modal-panel cr-modal-body"><button data-close-modal>Close</button><div data-doc-tabs><div role="tablist"><button data-doc-tab="overview" aria-selected="true">Overview</button><button data-doc-tab="attachments" aria-selected="false">Attachments</button></div><div data-doc-panel="overview">Overview</div><div data-doc-panel="attachments" hidden><div data-request-viewer><div role="tablist"><button id="fileA" role="tab" data-request-file-tab data-file-url="/file-a" data-file-mime="image/png" data-file-name="A" data-file-size="1 KB">A</button><button id="fileB" role="tab" data-request-file-tab data-file-url="/file-b" data-file-mime="image/png" data-file-name="B" data-file-size="1 KB">B</button></div><p data-file-caption></p><a data-file-open>Open</a><a data-file-download>Download</a><div data-file-scroll><div role="tabpanel"><p data-file-message></p><div data-file-content></div></div></div><button data-file-zoom="out">Out</button><input data-file-zoom-label><button data-file-zoom="in">In</button><button data-file-zoom="reset">Reset</button></div></div></div></div></div>`;
const pages = { start: '<p>Start</p>', editor, dashboard, analytics, dossier };
const html = (name, scripts = false) => `<!doctype html><html data-uim-shell="portal"><head><title>${name}</title></head><body><nav>${Object.keys(pages).map(key => `<a href="/${key}" data-nav="${key}">${key}</a>`).join('')}</nav><main class="main"><div class="wrap">${pages[name]}${!scripts ? '<script>window.parsedScriptRan = true;</script>' : ''}</div></main>${scripts ? '<script src="/js/uim-confirm.js" defer></script><script src="/js/portal-nav.js" defer></script><script type="module" src="/js/ui.js"></script>' : ''}</body></html>`;
const browser = await chromium.launch({ headless: true });
try {
  // Fresh entry to each module, then two away/back rounds using actual portal swaps.
  for (const target of ['editor', 'dashboard', 'analytics', 'dossier']) {
    const page = await browser.newPage();
    const failures = [];
    const fileReads = [];
    page.on('pageerror', error => failures.push(error.message));
    await page.route('**/*', route => {
      const request = route.request();
      assert.equal(request.method(), 'GET', 'no writes in this fixture');
      const path = new URL(request.url()).pathname;
      if (path.startsWith('/js/')) {
        const file = new URL(`../../public${path}`, import.meta.url);
        return route.fulfill({ status: existsSync(file) ? 200 : 404, contentType: 'text/javascript', body: existsSync(file) ? readFileSync(file, 'utf8') : '' });
      }
      if (path.startsWith('/file-')) {
        fileReads.push(path);
        return route.fulfill({ contentType: 'image/png', body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', 'base64') });
      }
      const name = path.slice(1);
      assert.ok(name in pages, `unexpected synthetic request: ${path}`);
      return route.fulfill({ contentType: 'text/html', body: html(name, !request.headers()['x-portal-nav']) });
    });
    for (const mode of ['direct', 'partial']) {
      await page.goto(`http://uim.test/${mode === 'direct' ? target : 'start'}`);
      await page.waitForFunction(() => !!window.UIMPage);
      for (let round = 0; round < 3; round++) {
        if (mode === 'partial' || round > 0) {
          await page.click(`[data-nav="${target}"]`);
          await page.waitForFunction(name => document.title === name, target);
        }
        await page.evaluate(() => { window.UIMPage.init(document); window.UIMPage.init(document); });
        if (target === 'editor') {
          await page.click('#addMemberAssignment');
          assert.equal(await page.locator('[data-assignment-row]').count(), 2, 'one click adds exactly one row');
          await page.locator('[data-assignment-row]').first().locator('[data-remove-assignment]').click();
          assert.equal(await page.locator('[data-assignment-row]').first().getAttribute('data-assignment-removed'), 'true');
          await page.locator('[data-assignment-row]').first().locator('[data-remove-assignment]').click();
          assert.equal(await page.locator('[data-assignment-row]').first().locator('select').first().isEnabled(), true);
          await page.locator('[data-assignment-row]').last().locator('[data-remove-assignment]').click();
          await page.click('#addMemberAssignment');
          assert.equal(await page.locator('[data-assignment-row]').last().getAttribute('data-assignment-index'), '2');
        } else if (target === 'dashboard') {
          await page.click('[data-workload-view-button="table"]');
          assert.equal(await page.locator('[data-workload-view-panel="table"]').isVisible(), true);
          await page.click('[data-workload-all-toggle]');
          await page.locator('[data-workload-menu] summary').click();
          await page.locator('[data-workload-filter]').uncheck();
          assert.equal(await page.locator('[data-workload-view-panel="table"] [data-workload-committee="cfim"]').isHidden(), true);
          await page.locator('[data-workload-filter]').check();
          assert.equal(await page.locator('[data-workload-view-panel="table"] [data-workload-committee="cfim"]').isVisible(), true);
          await page.evaluate(() => {
            window.rangeSubmits = 0;
            document.querySelector('[data-workload-range]').addEventListener('submit', event => { event.preventDefault(); window.rangeSubmits++; });
            document.querySelector('[data-workload-range] input').dispatchEvent(new Event('change', { bubbles: true }));
          });
          assert.equal(await page.evaluate(() => window.rangeSubmits), 1);
          assert.equal(await page.locator('[data-workload-all-toggle]').getAttribute('aria-pressed'), 'true', 'not double-bound');
          await page.click('[data-workload-all-toggle]');
        } else if (target === 'analytics') {
          await page.click('[data-workload-show-all]');
          assert.equal(await page.locator('[data-workload-active="false"]').isVisible(), true);
        } else {
          await page.waitForFunction(() => !!window.UIMCommitteeRequestDetails && !!window.UIMEditorTabs);
          await page.click('[data-open-modal="dossier"]');
          await page.click('[data-doc-tab="attachments"]');
          await page.waitForFunction(() => !!document.querySelector('[data-file-content] img'));
          assert.equal(fileReads.at(-1), '/file-a');
          const before = fileReads.length;
          await page.click('#fileB');
          await page.waitForFunction(() => document.querySelector('[data-file-caption]').textContent.startsWith('B') && !!document.querySelector('[data-file-content] img'));
          assert.equal(fileReads.length, before + 1, 'one viewer listener per click');
          await page.click('[data-close-modal]');
          assert.equal(await page.locator('[data-file-content] img').count(), 0);
        }
        if (round < 2) {
          await page.click('[data-nav="start"]');
          await page.waitForFunction(() => document.title === 'start');
        }
      }
      if (mode === 'partial') assert.equal(await page.evaluate(() => !!window.parsedScriptRan), false, 'parsed scripts stay inert');
    }
    assert.deepEqual(failures, [], `${target}: no runtime errors`);
    await page.close();
  }
  console.log('PASS: direct/partial/away-back twice; editor Add/Remove/Undo, workloads and embedded dossier initialize exactly once; no parsed-script execution or app writes');
} finally { await browser.close(); }
