// Item modals reopen (with their tab) after a form save round trip; create dialogs,
// cancelled/async submits, other paths and second loads do not. Real uim-confirm.js
// and editor-tabs.js on a routed fake origin: every request is fulfilled locally,
// zero app/DB/external network. Not authenticated-portal acceptance.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

const confirmRuntime = read('public/js/uim-confirm.js');
const tabsRuntime = read('public/js/pages/editor-tabs.js');
let confirm = read('resources/views/components/confirm-modal.blade.php');
confirm = confirm.slice(confirm.indexOf('<div\n')).replace(/\{\{[^}]*\}\}/g, '').replace(/<x-icon[^>]*\/>/g, '<span aria-hidden="true">i</span>');

const tabs = ['details', 'sharing', 'activity'].map((t, i) => `<button type="button" role="tab" data-doc-tab="${t}" aria-selected="${i === 0}" aria-controls="docModal-7-${t}">${t}</button>`).join('');
const panels = ['details', 'sharing', 'activity'].map((t, i) => `<div id="docModal-7-${t}" role="tabpanel" data-doc-panel="${t}"${i ? ' hidden' : ''}>${t === 'sharing' ? '<form method="POST" action="/requests/docs/7/share" id="share-form"><input name="note" value="x"><button type="submit" id="share-save">Save share</button></form><form method="POST" action="/requests/docs/7/revoke" data-confirm data-confirm-title="Revoke access?" data-confirm-message="Access ends now." data-confirm-action="Revoke"><button type="submit" id="revoke">Revoke</button></form><form method="POST" action="/requests/docs/7/async" id="async-form"><button type="submit" id="async-save">Async save</button></form>' : `${t} content`}</div>`).join('');
const itemModal = `<div class="uim-modal" id="docModal-7" role="dialog" aria-modal="true" aria-labelledby="docModal-7-title" hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel"><h2 id="docModal-7-title">Budget request</h2><button type="button" data-close-modal>Close</button><div class="document-modal" data-doc-tabs><div role="tablist">${tabs}</div>${panels}</div></div></div>`;
const createModal = `<div class="uim-modal" id="newRequestModal" role="dialog" aria-modal="true" aria-labelledby="nr-title" hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel"><h2 id="nr-title">New request</h2><form method="POST" action="/requests"><input name="subject" value="s"><button type="submit" id="create-send">Send request</button></form></div></div>`;
const page = path => `<!doctype html><html><head><title>${path}</title></head><body><main><h1>${path}</h1><button id="open-doc" data-open-modal="docModal-7">Open</button><button id="open-new" data-open-modal="newRequestModal">New</button></main>${itemModal}${createModal}${confirm}<script>${confirmRuntime}</script><script>${tabsRuntime}</script><script>document.getElementById('async-form').addEventListener('submit', e => e.preventDefault());</script></body></html>`;

const browser = await chromium.launch({ headless:true });
try {
  const context = await browser.newContext();
  const tab = await context.newPage();
  const posts = [];
  await context.route('**/*', route => {
    const req = route.request(), url = new URL(req.url());
    if (url.origin !== 'http://uim.test') return route.abort();
    // Emulates Laravel back(): the browser lands on the list URL after the POST.
    if (req.method() === 'POST') { posts.push(url.pathname); const to = url.pathname.startsWith('/requests') ? '/requests' : '/other'; return route.fulfill({ status:200, contentType:'text/html', body:`<!doctype html><script>location.replace('${to}')</script>` }); }
    return route.fulfill({ status:200, contentType:'text/html', body: page(url.pathname) });
  });
  const isOpen = id => tab.evaluate(id => !document.getElementById(id).hidden, id);
  const selectedTab = () => tab.evaluate(() => document.querySelector('#docModal-7 [data-doc-tab][aria-selected="true"]')?.getAttribute('data-doc-tab'));

  // 1. Item modal: save on a non-default tab -> same record, same tab after reload.
  await tab.goto('http://uim.test/requests');
  await tab.click('#open-doc');
  await tab.click('#docModal-7 [data-doc-tab="sharing"]');
  assert.equal(await selectedTab(), 'sharing');
  await Promise.all([tab.waitForURL('http://uim.test/requests', { waitUntil:'load' }), tab.click('#share-save')]);
  await tab.waitForLoadState('load');
  assert.equal(posts.at(-1), '/requests/docs/7/share', 'form really posted');
  await tab.waitForFunction(() => !document.getElementById('docModal-7').hidden);
  assert.equal(await isOpen('docModal-7'), true, 'item modal reopened after save');
  assert.equal(await selectedTab(), 'sharing', 'active tab restored');

  // 2. Single use: a plain reload does not reopen it again.
  await tab.reload();
  await tab.waitForTimeout(150);
  assert.equal(await isOpen('docModal-7'), false, 'entry is consumed once');

  // 3. Confirm-guarded save: reopens after the confirmed round trip only.
  await tab.click('#open-doc');
  await tab.click('#docModal-7 [data-doc-tab="sharing"]');
  await tab.click('#revoke');
  await tab.waitForFunction(() => !document.getElementById('uimConfirmModal').hidden);
  await tab.click('#uimConfirmGo');
  await tab.waitForFunction(() => document.readyState === 'complete' && location.pathname === '/requests' && !!window.UIMModal);
  await tab.waitForFunction(() => !document.getElementById('docModal-7').hidden);
  assert.equal(await selectedTab(), 'sharing', 'confirmed save returns to the same tab');
  await tab.click('#docModal-7 [data-close-modal].uim-modal-backdrop', { position:{ x:5, y:5 } }).catch(() => tab.keyboard.press('Escape'));

  // 4. Cancelled/async submit stores nothing.
  await tab.goto('http://uim.test/requests');
  await tab.click('#open-doc');
  await tab.click('#docModal-7 [data-doc-tab="sharing"]');
  await tab.click('#async-save');
  await tab.waitForTimeout(50);
  assert.equal(await tab.evaluate(() => sessionStorage.getItem('uim:reopen-modal')), null, 'prevented submit leaves no reopen entry');
  await tab.reload();
  await tab.waitForTimeout(150);
  assert.equal(await isOpen('docModal-7'), false);

  // 5. Create dialogs never reopen (a new empty form would be wrong).
  await tab.click('#open-new');
  await tab.click('#create-send');
  await tab.waitForFunction(() => document.readyState === 'complete' && !!window.UIMModal);
  await tab.waitForTimeout(150);
  assert.equal(await isOpen('newRequestModal'), false, 'create dialog stays closed after send');

  // 6. Redirect to a different page: entry ignored there.
  await tab.evaluate(() => sessionStorage.setItem('uim:reopen-modal', JSON.stringify({ id:'docModal-7', path:'/requests', tab:null, at:Date.now() })));
  await tab.goto('http://uim.test/other');
  await tab.waitForTimeout(150);
  assert.equal(await isOpen('docModal-7'), false, 'other paths never reopen');

  // 7. Stale entries (>2 min) are ignored.
  await tab.evaluate(() => sessionStorage.setItem('uim:reopen-modal', JSON.stringify({ id:'docModal-7', path:'/requests', tab:null, at:Date.now() - 300000 })));
  await tab.goto('http://uim.test/requests');
  await tab.waitForTimeout(150);
  assert.equal(await isOpen('docModal-7'), false, 'stale entry ignored');

  console.log('PASS: item modals reopen on their tab after a save round trip (plain and confirm-guarded); single-use; create dialogs, prevented/async submits, other paths and stale entries never reopen; routed fake origin, zero app/DB/external network.');
} finally { await browser.close(); }
