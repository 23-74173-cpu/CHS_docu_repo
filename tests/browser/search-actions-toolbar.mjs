// Page-level primary actions live in the page header on Members, Roster, Requests
// and Committee Requests (11 November); the results container keeps search,
// filters, records and pagination. Also covers the lazy list loading row.
// Authored portal styles + real ui.js hydration; zero app/HTTP/DB.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

const pages = {
  'admin/members': [/@can\('manageMembers', \\App\\Models\\User::class\)\s*<button class="btn btn-primary" type="button" data-open-modal="memberModal">/, /memberModal"[^>]*><x-icon name="plus" \/>Add member/],
  'guest-requests/roster': [/@can\('manageMembers', \\App\\Models\\User::class\)\s*<button type="button" class="btn btn-primary" data-open-modal="councilRosterModal">/, /Add or update roster entry/],
};
// Requests and Committee Requests carry their create actions in a page-scoped
// quick-action dial (owner request, 11 November); see quick-actions-dial.mjs.
for (const view of ['member/requests', 'member/committee-requests']) {
  const src = read(`resources/views/${view}.blade.php`);
  assert.doesNotMatch(src, /page-title-actions|page-search-actions/, `${view}: no header or search-row copy of the actions`);
  assert.match(src, /@push\('quick-actions'\)[\s\S]*@endpush[\s\S]*<x-quick-actions \/>\s*@endsection/, `${view}: dial mounted after its items`);
}
for (const [view, gates] of Object.entries(pages)) {
  const src = read(`resources/views/${view}.blade.php`);
  const head = src.match(/<x-slot:titleAside>([\s\S]*?)<\/x-slot:titleAside>/);
  assert.ok(head, `${view}: header slot present`);
  assert.match(head[1], /class="page-title-actions"/, `${view}: actions in the page header`);
  for (const gate of gates) assert.match(head[1], gate, `${view}: action keeps its permission gate in the header`);
  assert.doesNotMatch(src, /page-search-actions|page-search-source has-actions/, `${view}: search container holds no page actions`);
  for (const modal of ['memberModal', 'councilRosterModal', 'newRequestModal', 'committeePickerModal']) {
    const openers = (src.match(new RegExp(`class="btn btn-primary"[^>]*data-open-modal="${modal}"`, 'g')) || []).length;
    assert.ok(openers <= 1, `${view}: ${modal} opener not duplicated`);
  }
}

const lazy = read('resources/views/components/ui/lazy-section.blade.php');
assert.match(lazy, /'loadingLabel' => null/);
assert.match(lazy, /<div class="ui-lazy-loading"><span class="ui-lazy-spinner"><\/span><span>\{\{ \$loadingLabel \}\}<\/span><\/div>/);
assert.match(lazy, /role="status">\{\{ \$loadingLabel \}\}<\/p>/, 'loading is announced');
assert.match(lazy, /<div class="ui-lazy-body" hidden>\s*\{\{ \$slot \}\}/, 'results (and their empty state) stay hidden until hydration');
for (const view of ['member/requests', 'admin/requests']) assert.match(read(`resources/views/${view}.blade.php`), /<x-ui\.lazy-section label="Request list" minHeight="10rem" loading-label="Loading requests…">/, `${view}: compact labelled loading state`);

const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const styles = ['ui', 'v26', 'sidebar', 'selected-reworks', 'workspace-reference', 'modal-reference', 'mobile-bottom-sheets'].map(n => read(`public/css/${n}.css`)).join('\n');
const header = (id, title, subtitle, action) => `<header class="page-head page-head-editorial" id="${id}"><div class="editorial-header-copy"><div class="page-title-row"><h1 class="page-title">${title}</h1><div class="page-title-actions"><button class="btn btn-primary" type="button">+ ${action}</button></div></div><p class="page-subtitle">${subtitle}</p></div></header>`;
const panel = '<div class="results-panel"><div class="page-search-source" data-page-search-source><form class="header-search" role="search"><label class="visually-hidden" for="q">Search</label><span class="search-wrap"><input id="q" type="search" placeholder="Search members"></span></form></div><div class="document-list-shell"><div class="document-list-head"><p class="list-count" role="status">12 members</p></div></div></div>';
const lazySection = '<div id="lz-1" class="ui-lazy" role="region" aria-label="Request list" data-lazy-section aria-busy="true"><div class="ui-lazy-skel" style="min-height:10rem" aria-hidden="true"><div class="ui-lazy-loading"><span class="ui-lazy-spinner"></span><span>Loading requests…</span></div></div><div class="ui-lazy-body" hidden><div class="ui-empty ui-empty--section ui-empty--sm" role="status" id="after"><p class="ui-empty__title">No incoming requests</p></div></div><p class="ui-lazy-status ui-visually-hidden" role="status">Loading requests…</p></div>';
const body = header('members', 'Member accounts', 'Manage accounts and committee assignments', 'Add member') + panel + header('roster', 'Council roster', 'Private email roster used to verify guest-request eligibility. Use the same email and committee to update an entry.', 'Add or update roster entry') + `<div class="results-panel" id="lazy-panel">${lazySection}</div>`;

const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  // ui.js is injected only after the loading state has been measured.
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head><body><div class="layout"><div class="main"><main class="wrap"><div class="stack ui-stack">${body}</div></main></div></div></body></html>`);
  for (const width of [320, 375, 390, 430, 768, 1280]) {
    await page.setViewportSize({ width, height:900 });
    await page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))));
    const m = await page.evaluate(() => ['members', 'roster'].map(id => {
      const root = document.getElementById(id), box = el => el.getBoundingClientRect();
      const t = box(root.querySelector('.page-title')), a = box(root.querySelector('.page-title-actions .btn')), s = box(root.querySelector('.page-subtitle'));
      return { id, sameRow: Math.abs((t.top + t.bottom) / 2 - (a.top + a.bottom) / 2) < 10 && a.left > t.right, right: Math.round(box(root).right - a.right), belowSubtitle: a.top >= s.bottom - 1, wide: a.width / box(root).width, tall: a.height >= 44, inside: a.left >= box(root).left - 0.5 && a.right <= box(root).right + 0.5 };
    }));
    const searchFill = await page.evaluate(() => { const p = document.querySelector('.results-panel').getBoundingClientRect(), i = document.querySelector('#q').getBoundingClientRect(); return i.width / p.width; });
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, `${width}: no horizontal overflow`);
    for (const h of m) {
      assert.equal(h.tall, true, `${width}/${h.id}: 44px action`);
      assert.equal(h.inside, true, `${width}/${h.id}: action stays inside the header`);
      if (width >= 640) assert.equal(h.sameRow, true, `${width}/${h.id}: action aligned with the title`);
      else { assert.equal(h.belowSubtitle, true, `${width}/${h.id}: action row below title and subtitle`); assert.ok(h.wide > 0.6, `${width}/${h.id}: full-width mobile action`); }
    }
    if (width < 640) assert.ok(searchFill > 0.8, `${width}: search spans the results container`);
    const loading = await page.evaluate(() => { const skel = document.querySelector('#lz-1 .ui-lazy-skel'), row = document.querySelector('.ui-lazy-loading'), r = skel.getBoundingClientRect(), t = row.getBoundingClientRect(); return { height: r.height, visible: t.width > 0 && t.height > 0, centred: Math.abs((r.left + r.right) / 2 - (t.left + t.right) / 2) < 2, emptyHidden: document.getElementById('after').offsetParent === null, busy: document.getElementById('lz-1').getAttribute('aria-busy'), announced: document.querySelector('#lz-1 .ui-lazy-status').textContent }; });
    assert.equal(loading.visible && loading.centred, true, `${width}: visible centred loading row`);
    assert.ok(loading.height <= 161, `${width}: compact placeholder (${loading.height}px)`);
    assert.equal(loading.emptyHidden, true, `${width}: no "No requests" while loading`);
    assert.equal(loading.busy, 'true'); assert.equal(loading.announced, 'Loading requests…', 'loading announced to assistive tech');
    if ([390, 1280].includes(width)) await page.screenshot({ path:`/tmp/opencode/header-actions-${width}.png`, fullPage:true }).catch(() => {});
  }
  // Real ui.js hydration replaces the loading row with the server-rendered result.
  await page.addScriptTag({ content: read('public/js/ui.js'), type: 'module' });
  await page.waitForFunction(() => !!window.UIMLazy);
  // No scrolling or manual hydrate(): inside .results-panel the section is
  // display:contents, and ui.js itself must reveal it (regression: stuck loading).
  assert.equal(await page.evaluate(() => getComputedStyle(document.getElementById('lz-1')).display), 'contents');
  await page.waitForFunction(() => document.getElementById('lz-1').getAttribute('aria-busy') === 'false', null, { timeout:3000 });
  const after = await page.evaluate(() => ({ skel: !!document.querySelector('#lz-1 .ui-lazy-skel'), empty: document.getElementById('after').offsetParent !== null, status: document.querySelector('#lz-1 .ui-lazy-status').textContent }));
  assert.deepEqual(after, { skel:false, empty:true, status:'' }, 'after hydration the empty state shows and the loading status clears');
  assert.equal(requests, 0);
  console.log('PASS: Members/Roster actions in the page header (Requests/Committee Requests in their dial) with gates kept and no duplicates; title-aligned on desktop, full-width row below the subtitle on phones; lazy request lists show a compact announced loading row, never an empty state, until ui.js hydrates; 320–1280, zero app/DB/HTTP.');
} finally { await browser.close(); }
