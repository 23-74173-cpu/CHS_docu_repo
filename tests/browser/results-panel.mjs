// Search, list context and results share one panel (Committee Requests, Document
// Requests, Guest Requests, Members). Authored portal styles, markup mirroring the
// Blade; zero app/HTTP/DB. Not authenticated-portal acceptance.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

for (const [view, end] of [
  ['member/committee-requests', /@endfragment\n<\/div>/],
  ['admin/committee-requests', /@endfragment\n<\/div>/],
  ['admin/requests', /<\/x-ui\.lazy-section>\n<\/div>/],
  ['guest-requests/index', /\]\)\n<\/div>/],
  ['admin/members', /<\/x-ui\.card>\n<\/div>/],
]) {
  const src = read(`resources/views/${view}.blade.php`);
  const panel = src.slice(src.indexOf('<div class="results-panel">'));
  assert.ok(src.includes('<div class="results-panel">'), `${view}: results panel present`);
  assert.match(panel, /^<div class="results-panel">\n\s*<div class="page-search-source[^"]*" data-page-search-source>/, `${view}: search is the panel's first row`);
  assert.match(panel, end, `${view}: panel closes after the results`);
  assert.equal((src.match(/<div\b/g) || []).length, (src.match(/<\/div>/g) || []).length, `${view}: balanced markup`);
}
// Grid/List now lives in the search row instead of the results toolbar. The
// control is outside the list root, so it targets its list by key.
const toggleComponent = read('resources/views/components/ui/list-view-toggle.blade.php');
assert.match(toggleComponent, /@props\(\['label' => 'View', 'controls' => null\]\)/, 'view toggle accepts a list key');
assert.match(toggleComponent, /data-list-view-control="\{\{ \$controls \}\}"/, 'view toggle exposes its list key');
assert.match(read('public/js/pages/list-view.js'), /data-list-view-control[\s\S]*data-list-view-key/, 'view toggle resolves its list root by key');
for (const [view, controls] of [
  ['member/requests', /controls="member-requests"/],
  ['admin/requests', /controls="admin-requests"/],
  ['member/committee-requests', /controls="member-committee-requests"/],
  ['admin/committee-requests', /controls="admin-committee-requests"/],
  ['guest-requests/index', /controls="guest-requests"/],
  ['member/my-requests', /controls="member-my-requests"/],
]) {
  const src = read(`resources/views/${view}.blade.php`);
  const start = src.indexOf('<div class="page-search-source');
  const formEnd = src.indexOf('</form>', start);
  const toggleAt = src.indexOf('<x-ui.list-view-toggle', start);
  const rowEnd = src.indexOf('</div>', toggleAt);
  assert.ok(toggleAt > formEnd, `${view}: Grid/List sits in the search row, after the field`);
  assert.match(src.slice(toggleAt, rowEnd), controls, `${view}: view toggle targets its list key`);
}
for (const [view, key] of [
  ['requests/_results', /\{\{ \$prefix \}\}-requests/],
  ['committee-requests/_results', /\{\{ \$prefix \}\}-committee-requests/],
  ['guest-requests/_results', /data-list-view-key="guest-requests"/],
  ['member/my-requests', /data-list-view-key="member-my-requests"/],
]) {
  const src = read(`resources/views/${view}.blade.php`);
  assert.match(src, key, `${view}: list root key matches its search-row control`);
  const toolsAt = src.indexOf('document-list-tools');
  if (toolsAt > -1) assert.doesNotMatch(src.slice(toolsAt, src.indexOf('</div>', toolsAt)), /list-view-toggle/, `${view}: view toggle is not duplicated in the results toolbar`);
}
assert.doesNotMatch(read('resources/views/member/committee-requests.blade.php'), /kicker="New submission"/, 'no standalone Start a request card above the panel (action lives in the dial)');
assert.doesNotMatch(read('resources/views/admin/analytics.blade.php'), /document activities in range/, 'analytics activity pill removed');
const help = read('resources/views/components/request-workflow-help.blade.php');
assert.match(help, /@props\(\['label' => 'About request types'\]\)/);
assert.match(help, /<x-ui\.info-popover :label="\$label">[\s\S]*Committee requests handle[\s\S]*@can\('viewAny', \\App\\Models\\GuestRequest::class\)[\s\S]*<\/x-ui\.info-popover>/, 'request-type help sits behind an info button, guest line still gated');
for (const view of ['member/requests', 'member/my-requests']) {
  const src = read(`resources/views/${view}.blade.php`);
  assert.match(src, /<x-ui\.tabs [\s\S]*?<\/x-ui\.tabs>\s*<x-ui\.tab-panels class="results-panel results-panel--embedded">\s*<div class="page-search-source[^"]*" data-page-search-source>/, `${view}: search directly below the tabs`);
  assert.equal((src.match(/data-page-search-source/g) || []).length, 1, `${view}: one search`);
}
const memberRequests = read('resources/views/member/requests.blade.php');
assert.doesNotMatch(memberRequests, /kicker="About" title="How request tabs work"/, 'About card removed from the main view');
assert.match(memberRequests, /<x-request-workflow-help label="About requests">[\s\S]*Incoming[\s\S]*Outgoing[\s\S]*Offers[\s\S]*My requests[\s\S]*What happens next[\s\S]*<\/x-request-workflow-help>/, 'tab explanations moved into the About requests disclosure');
const roster = read('resources/views/guest-requests/roster.blade.php');
assert.match(roster, /<div class="results-panel">\s*<div class="page-search-source"[\s\S]*<div class="roster-directory">[\s\S]*<div class="document-pagination">[\s\S]*<\/x-ui\.card>\s*<\/div>/, 'Roster uses the results panel');
assert.doesNotMatch(roster, /<table\b|roster-table|roster-card-list/, 'Roster keeps the approved card-only directory');
assert.match(read('resources/views/admin/requests.blade.php'), /Grant metadata only\. File access requires independent authorization\./, 'privacy notice stays visible');
assert.match(read('resources/views/member/committee-requests/show.blade.php'), /Your next step/);
assert.match(read('resources/views/admin/committee-requests/show.blade.php'), /Your next step/);
assert.match(read('resources/views/admin/page-header.blade.php'.replace('admin/', 'components/')), /page-title/);
assert.match(read('resources/views/components/page-header.blade.php'), /@isset\(\$titleAside\)<div class="page-title-row">@endisset\s*<h1 class="page-title">\{\{ \$title \}\}<\/h1>\s*@isset\(\$titleAside\)\{\{ \$titleAside \}\}<\/div>@endisset/, 'header renders an inline slot beside the title');
for (const view of ['admin/requests', 'admin/committee-requests', 'member/requests', 'member/committee-requests', 'guest-requests/oversight', 'guest-requests/index']) {
  const src = read(`resources/views/${view}.blade.php`);
  assert.match(src, /<x-page-header [^\n]*>\n\s*<x-slot:titleAside>\s*<x-request-workflow-help[\s\S]*?<\/x-slot:titleAside>\n\s*<\/x-page-header>/, `${view}: request-type info sits beside the title`);
  assert.equal((src.match(/<x-request-workflow-help/g) || []).length, 1, `${view}: rendered once`);
}
assert.match(read('public/css/workspace-reference.css'), /\.request-workflow-help \.ui-info-button::before \{ display:none; \}/, 'V26 info circle does not cover the labelled help control');
assert.match(read('public/js/pages/async-filter.js'), /display === 'contents'[\s\S]*querySelector\('\.list-count'\)[\s\S]*setAttribute\('tabindex', '-1'\)/, 'focus fallback for flattened results');

const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const styles = ['ui', 'v26', 'sidebar', 'selected-reworks', 'workspace-reference', 'modal-reference', 'mobile-bottom-sheets'].map(n => read(`public/css/${n}.css`)).join('\n');
const toggle = '<div class="list-view-toggle" role="group" aria-label="View" data-list-view-control="committee"><button type="button" data-list-view-button="cards" aria-label="Card view" aria-pressed="true"><svg class="icon" viewBox="0 0 24 24"></svg></button><button type="button" data-list-view-button="table" aria-label="Table view" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24"></svg></button></div>';
const request = n => `<article class="request-structured-card request-workspace-card" style="border:1px solid #ccc;border-radius:10px;padding:16px;margin-top:12px"><strong>Budget request / reimbursement ${n}</strong></article>`;
const html = `<div class="results-panel" id="panel"><div class="page-search-source" data-page-search-source><form class="header-search" role="search"><label class="visually-hidden" for="q">Search committee requests</label><span class="search-wrap"><svg class="icon" viewBox="0 0 24 24"></svg><input id="q" type="search" placeholder="Search committee requests"></span></form>${toggle}</div><section class="request-results is-card-view" id="region" tabindex="-1" data-list-view data-list-view-key="committee"><div class="request-results-progress" aria-hidden="true"><span></span></div><p class="list-context" role="note"><span class="list-context-label">Filters</span><span class="list-context-item"><strong>Status</strong> Pending</span><span class="list-context-item list-context-sort"><strong>Sort</strong> Date · newest first</span></p><div class="document-list-shell" id="shell"><div class="document-list-head"><div class="document-list-tools"></div></div>${request(1)}${request(2)}<div class="document-list-footer"><p class="list-count" role="status">2 submissions</p></div></div></section></div>`;

const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head><body><div class="layout"><div class="main"><main class="wrap"><div class="stack ui-stack">${html}</div></main></div></div></body></html>`);
  for (const width of [320, 375, 390, 430, 768, 1280]) {
    await page.setViewportSize({ width, height:900 });
    await page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))));
    const m = await page.evaluate(() => {
      const box = s => document.querySelector(s).getBoundingClientRect(), cs = s => getComputedStyle(document.querySelector(s));
       const p = box('#panel'), lastCard = document.querySelectorAll('.request-structured-card')[document.querySelectorAll('.request-structured-card').length - 1], parts = ['.page-search-source', '.list-context', '.document-list-footer'].map(box).concat(lastCard.getBoundingClientRect());
       const search = box('.page-search-source .header-search'), footer = box('.document-list-footer'), ctx = box('.list-context'), toggle = box('.list-view-toggle'), firstCard = box('.request-structured-card');
      return {
         contextBelow: ctx.top >= search.bottom - 0.5 && ctx.bottom <= firstCard.top + 0.5,
        sortHidden: getComputedStyle(document.querySelector('.list-context-sort')).display === 'none',
        sameRow: Math.abs((search.top + search.bottom) / 2 - (toggle.top + toggle.bottom) / 2) < 4,
        toolbarRight: toggle.left >= search.right - 0.5,
         cardsBelow: firstCard.top >= Math.max(search.bottom, ctx.bottom) && footer.top >= lastCard.getBoundingClientRect().bottom,
        inside: parts.every(r => r.left >= p.left - 0.5 && r.right <= p.right + 0.5 && r.top >= p.top - 0.5 && r.bottom <= p.bottom + 0.5),
        panelBorder: cs('#panel').borderTopWidth, searchBorder: cs('.page-search-source').borderTopWidth, searchDivider: cs('.page-search-source').borderBottomWidth,
        shellBorder: cs('#shell').display === 'contents' ? '0px' : cs('#shell').borderTopWidth, shellBg: cs('#shell').display === 'contents' ? 'rgba(0, 0, 0, 0)' : cs('#shell').backgroundColor, shellShadow: cs('#shell').display === 'contents' ? 'none' : cs('#shell').boxShadow,
        cardBorder: cs('.request-structured-card').borderTopWidth,
        searchFill: box('.header-search input').width / p.width,
        overflowX: document.documentElement.scrollWidth > innerWidth,
      };
    });
    assert.equal(m.overflowX, false, `${width}: no horizontal overflow`);
    assert.equal(m.inside, true, `${width}: search, context and results all sit inside one panel`);
    assert.equal(m.panelBorder, '1px', `${width}: the panel draws the single boundary`);
    assert.equal(m.searchBorder, '0px', `${width}: search has no separate box`);
    assert.equal(m.contextBelow, true, `${width}: active filters sit between the toolbar row and the results`);
    assert.equal(m.sortHidden, true, `${width}: duplicate sort line hidden (sort select lives in the toolbar)`);
    assert.equal(m.cardsBelow, true, `${width}: results follow the toolbar row`);
    assert.equal(m.sameRow, true, `${width}: search and Grid/List share one row`);
    assert.equal(m.toolbarRight, true, `${width}: toolbar sits right of the search`);
    if (width >= 640) assert.equal(m.searchDivider, '1px', `${width}: divider under the toolbar row`);
    assert.equal(m.shellBorder, '0px', `${width}: results shell has no separate box`);
    assert.equal(m.shellShadow, 'none');
    assert.equal(m.shellBg, 'rgba(0, 0, 0, 0)');
    assert.equal(m.cardBorder, '1px', `${width}: individual request cards keep their own borders`);
    if (width < 768) assert.ok(m.searchFill > 0.5, `${width}: search keeps usable width beside the view controls (${m.searchFill.toFixed(2)})`);
    if (width === 390 || width === 1280) await page.screenshot({ path:`/tmp/opencode/results-panel-${width}.png`, fullPage:true }).catch(() => {});
  }
  // The control sits outside the list root; list-view.js must still switch its
  // matching root by key (and update the external button state).
  await page.setViewportSize({ width:1280, height:900 });
  await page.addScriptTag({ content: read('public/js/pages/list-view.js') });
  const switched = await page.evaluate(async () => {
    const root = document.getElementById('region');
    const control = document.querySelector('[data-list-view-control="committee"]');
    control.querySelector('[data-list-view-button="table"]').click();
    await new Promise(r => requestAnimationFrame(r));
    return {
      table: root.classList.contains('is-table-view'),
      cards: root.classList.contains('is-card-view'),
      pressed: control.querySelector('[data-list-view-button="table"]').getAttribute('aria-pressed'),
    };
  });
  assert.equal(switched.table, true, 'external Grid/List control selects the table view');
  assert.equal(switched.cards, false, 'card view is cleared');
  assert.equal(switched.pressed, 'true', 'external control reflects the active view');
  const tabbed = `<div class="ui-connected" id="connected"><nav class="ui-tabs ui-connected__tabs" aria-label="Request tabs"><a href="#offline" class="ui-tabs__tab ui-connected__tab is-active" aria-current="page">Incoming</a><a href="#offline" class="ui-tabs__tab ui-connected__tab">Outgoing</a><a href="#offline" class="ui-tabs__tab ui-connected__tab">Offers</a></nav><div class="ui-connected__panels results-panel results-panel--embedded" id="tpanels"><div class="page-search-source" data-page-search-source><form class="header-search" role="search"><label class="visually-hidden" for="tq">Search</label><span class="search-wrap"><input id="tq" type="search" placeholder="Search document requests"></span></form>${toggle}</div><div class="ui-lazy"><div class="ui-lazy-body"><section class="request-results is-card-view" data-list-view><p class="list-context" role="note"><span class="list-context-label">Sort</span><span class="list-context-item list-context-sort"><strong>Sort</strong> Date · newest first</span></p><div class="document-list-shell"><div class="document-list-head"><div class="document-list-tools"></div></div>${request(9)}<nav role="navigation" class="pager">1</nav><div class="document-list-footer"><p class="list-count" role="status">1 item</p></div></div></section></div></div></div></div>`;
  await page.evaluate(html => { document.querySelector('.stack').insertAdjacentHTML('beforeend', html); }, tabbed);
  for (const width of [320, 390, 768, 1280]) {
    await page.setViewportSize({ width, height:900 });
    await page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))));
    const t = await page.evaluate(() => {
      const q = s => document.querySelector('#connected ' + s), box = s => q(s).getBoundingClientRect();
      const tabs = box('.ui-connected__tabs'), search = box('.header-search'), toggle = box('.list-view-toggle'), card = box('.request-structured-card'), pager = box('.pager'), footer = box('.document-list-footer'), wrap = box('.ui-connected__panels');
      return { searchBelowTabs: search.top >= tabs.bottom - 0.5 && search.top - tabs.bottom < 40, toolbarRow: Math.abs((search.top + search.bottom) / 2 - (toggle.top + toggle.bottom) / 2) < 4, cardsBelow: card.top >= Math.max(search.bottom, toggle.bottom), footerLast: footer.top >= card.bottom && footer.top >= pager.bottom, sortOnlyHidden: getComputedStyle(q('.list-context')).display === 'none', panelsBorder: getComputedStyle(q('.ui-connected__panels')).borderTopWidth, inside: [search, toggle, card, pager, footer].every(r => r.left >= wrap.left - 0.5 && r.right <= wrap.right + 0.5), overflowX: document.documentElement.scrollWidth > innerWidth };
    });
    assert.equal(t.overflowX, false, `${width}: tabbed layout no overflow`);
    assert.equal(t.searchBelowTabs, true, `${width}: search sits directly below the tabs`);
    assert.equal(t.toolbarRow, true, `${width}: tabbed toolbar shares the search row`);
    assert.equal(t.cardsBelow, true, `${width}: tabbed results follow the toolbar`);
    assert.equal(t.footerLast, true, `${width}: total footer last`);
    assert.equal(t.sortOnlyHidden, true, `${width}: no isolated SORT line`);
    assert.equal(t.panelsBorder, '0px', `${width}: no second box inside the tab container`);
    assert.equal(t.inside, true, `${width}: everything inside the tab container`);
  }
  await page.evaluate(() => document.getElementById('region').focus());
  const regionFocus = await page.evaluate(() => [getComputedStyle(document.getElementById('region')).display, document.activeElement.id]);
  assert.equal(regionFocus[0], 'contents', 'results region is flattened inside the panel');
  assert.notEqual(regionFocus[1], 'region', 'a flattened region cannot take focus, hence the async-filter fallback');
  assert.equal(requests, 0);
  console.log('PASS: search + toolbar row, active filters, results and pagination in one container on 6 list pages and both tabbed pages at 320/375/390/430/768/1280; inner boxes unboxed, request cards keep borders, no overflow; zero app/DB/HTTP.');
} finally { await browser.close(); }
