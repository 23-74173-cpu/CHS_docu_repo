// QA-8.10-15 regression: on narrow screens, "Search files and folders" in the modal Locations
// drawer must close the drawer and open a usable location search. Real uim-confirm.js and
// document-filter.js on static markup shaped like documents/_folder-browser; offline.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { importPlaywright, launchBrowser } from './lib/app-server.mjs';

const read = (file) => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
const FIXTURE_URL = 'http://uim.test/admin/documents';
const shell = `<div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>`;
const fixture = `<!doctype html><html><body><main><div class="folder-workspace" data-folder-workspace>
  <details class="folder-locations" id="folderLocations" open>
    <summary class="folder-locations-summary">Locations</summary>
    <aside class="folder-sidebar"><button type="button" class="folder-drawer-close" data-close-modal>Close</button>
      <div class="files-sidebar-title"><strong>Files</strong><button type="button" data-open-document-search aria-label="Search files and folders">Search</button></div>
    </aside>
  </details>
  <button type="button" class="folder-drawer-open" data-open-folder-locations aria-haspopup="dialog" aria-controls="folderLocations">Open folder locations</button>
  <div class="explorer-path-bar" data-explorer-path-bar>
    <ol class="folder-breadcrumbs" data-explorer-breadcrumbs><li><span aria-current="page">Home</span></li></ol>
    <form method="GET" action="/admin/documents" class="document-path-search" role="search" aria-label="Search documents" data-document-search hidden>
      <label for="explorer-document-search">Search this location</label>
      <input id="explorer-document-search" type="search" name="q" value="">
    </form>
    <details class="explorer-menu" data-actions-menu><summary>Location actions</summary></details>
  </div>
  <form method="GET" action="/admin/documents" data-document-filter aria-controls="results"></form>
  <div id="results" data-document-results></div>
</div></main>${shell}</body></html>`;

let browser;
test.before(async () => { browser = await launchBrowser(await importPlaywright()); });
test.after(async () => { await browser?.close(); });

test('narrow-screen drawer search closes the drawer and searches the location', async () => {
  const page = await browser.newPage({ viewport: { width: 320, height: 800 } });
  const searches = [];
  await page.route('**/*', (route) => {
    const url = new URL(route.request().url());
    if (url.href === FIXTURE_URL) return route.fulfill({ contentType: 'text/html', body: fixture });
    if (url.pathname === '/admin/documents' && url.searchParams.get('q')) searches.push(url.searchParams.get('q'));
    return route.abort();
  });
  await page.goto(FIXTURE_URL);
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.addScriptTag({ content: read('public/js/pages/document-filter.js') });

  await page.getByRole('button', { name: 'Open folder locations', exact: true }).click();
  await page.locator('#folderLocations.is-open').waitFor();
  await page.getByRole('button', { name: 'Search files and folders' }).click();

  assert.equal(await page.locator('#folderLocations.is-open').count(), 0, 'the modal drawer closes');
  const input = page.locator('#explorer-document-search');
  await input.waitFor({ state: 'visible' });
  assert.equal(await input.evaluate((el) => Boolean(el.closest('[inert]'))), false, 'the search field is not behind an inert background');
  await page.waitForFunction(() => document.activeElement?.id === 'explorer-document-search');
  // The fixture aborts the results fetch, so require the location-scoped search request itself
  // (the live accessibility audit checks the updated URL against the real app).
  const searched = page.waitForRequest((request) => new URL(request.url()).searchParams.get('q') === 'UAT', { timeout: 5000 });
  await input.fill('UAT');
  await input.press('Enter');
  await searched;
  assert.ok(searches.includes('UAT'), 'a location-scoped search request is sent');
  await page.close();
});
