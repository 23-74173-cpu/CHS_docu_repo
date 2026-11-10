// Request workspace refinement (11 November): compact request cards, header
// actions, state-specific empty states and the mobile info bottom sheet.
// Real portal stylesheet stack + real info-popover.js; markup mirrors the Blade
// output. Zero app/HTTP/DB. Not authenticated-portal acceptance.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

// --- Source contracts ---------------------------------------------------------
const crCard = read('resources/views/committee-requests/_card.blade.php');
assert.match(crCard, /<span class="cr-reference cr-token">\{\{ \$req->reference\(\) \}\}<\/span>\s*<span class="request-card-committee">\{\{ \$abbr \}\}<\/span>\s*<x-ui\.status-badge/, 'reference · committee · status on top');
assert.match(crCard, /class="document-title cr-card-title"[\s\S]*<p class="request-card-kind">\{\{ ucfirst\(\$req->kind\) \}\} request · /, 'kind line under the title');
assert.doesNotMatch(crCard, /<dt>(Committee|Category|Source)<\/dt>/, 'boxed duplicate cells removed');
for (const label of ['Requester', "'Draft saved' : 'Submitted'", 'Waiting on', 'Assignment', 'Assigned to']) assert.ok(crCard.includes(label), `card keeps ${label}`);
assert.match(crCard, /@can\('view', \$req\)[\s\S]*Open details/, 'Open details stays permission-gated');
const drCard = read('resources/views/requests/_card.blade.php');
assert.match(drCard, /DR-\{\{ \$req->id \}\}<\/span>\s*<span class="request-card-committee">\{\{ \$direction \}\}<\/span>/);
assert.doesNotMatch(drCard, /<dt>(Direction|Category)<\/dt>/);

const committeePage = read('resources/views/member/committee-requests.blade.php');
assert.doesNotMatch(committeePage, /kicker="New submission"/, 'standalone Start a request card removed');
assert.match(committeePage, /@push\('quick-actions'\)\s*@can\('create', \\App\\Models\\CommitteeRequest::class\)\s*<button type="button" class="qa-item" data-open-modal="committeePickerModal"[^>]*>[\s\S]*Start a request[\s\S]*@endpush[\s\S]*<x-quick-actions \/>\s*@endsection/, 'Start a request lives in the page-scoped dial, gated');
assert.doesNotMatch(committeePage, /page-title-actions/, 'no header copy of Start a request');
assert.match(committeePage, /<x-modal id="committeePickerModal"/, 'picker modal unchanged');
const requestsPage = read('resources/views/member/requests.blade.php');
assert.match(requestsPage, /@push\('quick-actions'\)\s*@can\('createRequest'[\s\S]*data-open-modal="newRequestModal"[\s\S]*@can\('createOffer'[\s\S]*New offer[\s\S]*@endpush\s*<x-quick-actions \/>\s*@endsection/, 'Requests actions in the page-scoped dial, gated');
assert.doesNotMatch(requestsPage, /page-search-actions/, 'search row holds no actions');
assert.doesNotMatch(requestsPage, /page-title-actions/, 'no duplicate header actions');

const drResults = read('resources/views/requests/_results.blade.php');
for (const copy of ['No matching requests', 'No incoming requests', 'No outgoing requests', 'No offers', 'There are no document offers to display.']) assert.ok(drResults.includes(copy), copy);
assert.match(drResults, /\$tab === 'outgoing'\)\s*@can\('createRequest'/, 'New request action only when authorized');
assert.match(drResults, /\$tab === 'offers'\)\s*@can\('createOffer'/, 'New offer action only when authorized');
assert.match(drResults, /@if\(\$hasFilters && !empty\(\$resetUrl\)\)/);
const myRequests = read('resources/views/member/my-requests.blade.php');
assert.match(myRequests, /No submissions yet[\s\S]*Your requests will appear here after submission/);
assert.match(myRequests, /<span class="list-count-order"> · Newest first<\/span>/, 'fixed ordering shown beside the count');
assert.match(read('resources/views/guest-requests/roster.blade.php'), /No council roster entries match these filters\.[\s\S]*No roster entries yet/, 'filtered roster copy preserved for live tests');
const popoverJs = read('public/js/pages/info-popover.js');
assert.match(popoverJs, /max-width: 639px/);
assert.match(popoverJs, /uim-info-sheet-open/);

// --- Rendering ----------------------------------------------------------------
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const styles = ['ui', 'v26', 'sidebar', 'selected-reworks', 'workspace-reference', 'modal-reference', 'mobile-bottom-sheets'].map(n => read(`public/css/${n}.css`)).join('\n');
const svg = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/></svg>';
const badge = (cls, label) => `<span class="status-badge ${cls}">${svg}<span>${label}</span></span>`;
const crHtml = (id, ref, title, stage, meta) => `<article class="document-card cr-card request-workspace-card request-structured-card request-structured-card-cr is-pending" data-request-card="cr-${id}" aria-labelledby="cr-${id}-card-title"><header class="request-card-header"><div class="request-card-type"><span class="request-type-icon" aria-hidden="true">${svg}</span>Committee request</div><div class="request-row-state"><span class="cr-reference cr-token">${ref}</span><span class="request-card-committee">CFIM</span>${badge('is-pending', stage)}</div></header><div class="request-row-main"><h2 class="document-title cr-card-title" id="cr-${id}-card-title">${title}</h2><p class="request-card-kind">Funds request · Imported</p><dl class="document-meta request-row-meta">${meta}</dl></div><footer class="request-card-footer"><time class="request-card-note">Updated 3 days ago</time><button type="button" class="btn btn-primary btn-sm request-card-detail" data-open-modal="cr-${id}">Open details${svg}</button></footer></article>`;
const meta = (requester, waiting) => `<div class="document-uploader"><dt>Requester</dt><dd><span>${requester}</span></dd></div><div><dt>Submitted</dt><dd><time>Oct 16, 2026</time></dd></div>${waiting}`;
const cards = crHtml(34, 'CR-34', 'Budget request / reimbursement', 'Facilitating Officer decision', meta('sdfsdf', '<div><dt>Waiting on</dt><dd>Demo CFIM Facilitating Officer</dd></div>'))
  + crHtml(1, 'CR-1', 'Budget request / reimbursement for the general assembly held in the main auditorium with a long title', 'Submitted', meta('UIM Intergration Test', '<div><dt>Assignment</dt><dd>Unassigned</dd></div>'))
  + `<article class="document-card request-card request-workspace-card request-structured-card request-structured-card-dr" aria-labelledby="dr-1"><header class="request-card-header"><div class="request-card-type"><span class="request-type-icon" aria-hidden="true">${svg}</span>Document request</div><div class="request-row-state"><span class="cr-reference cr-token">DR-1</span><span class="request-card-committee">CFIM → CHEAR</span>${badge('is-danger', 'Declined')}</div></header><div class="request-row-main"><h2 class="document-title request-card-title" id="dr-1">Minutes access</h2><p class="request-card-kind">General document access</p><dl class="document-meta request-row-meta"><div><dt>Requester</dt><dd>Ana Reyes</dd></div><div><dt>Submitted</dt><dd><time>Oct 2, 2026</time></dd></div></dl></div><footer class="request-card-footer"><button type="button" class="btn btn-primary btn-sm request-card-detail">Open details${svg}</button></footer></article>`;
const header = `<header class="page-head page-head-editorial"><div class="editorial-header-copy"><div class="page-title-row"><h1 class="page-title">Committee requests</h1><div class="request-workflow-help"><div class="ui-info-popover" data-info-popover><button type="button" class="ui-info-button" data-info-trigger aria-label="About request types" title="About request types" aria-expanded="false" aria-controls="help-1">${svg}</button><div id="help-1" class="ui-info-panel" data-info-panel hidden tabindex="-1"><p>Document requests ask another committee for private document access.</p><p>Committee requests handle funds, assistance and approval tracking.</p><p><a href="#offline" id="help-link">My requests</a></p></div></div></div><div class="page-title-actions" id="start-request"><button type="button" class="btn btn-primary" data-open-modal="committeePickerModal" aria-haspopup="dialog">${svg}Start a request</button></div></div><p class="page-subtitle">Operational submissions routed to all configured committees.</p></div></header>`;
const empty = '<div class="ui-empty ui-empty--section ui-empty--sm" role="status" id="empty"><span class="ui-empty__icon" aria-hidden="true">' + svg + '</span><p class="ui-empty__title">No incoming requests</p><p class="ui-empty__text">Your committee has no incoming document requests to review.</p></div>';
const panel = `<div class="results-panel"><div class="page-search-source" data-page-search-source><form class="header-search" role="search"><label class="visually-hidden" for="q">Search</label><span class="search-wrap"><input id="q" type="search" placeholder="Search committee requests"></span></form></div><section class="request-results is-card-view" data-list-view><div class="document-list-shell"><div class="document-list-head"><p class="list-count" role="status">3 submissions</p><div class="document-list-tools"></div></div><div class="request-list">${cards}</div></div></section></div><div class="results-panel" id="empty-panel"><div class="page-search-source" data-page-search-source><form class="header-search" role="search"><input type="search" aria-label="Search"></form></div><section class="request-results"><div class="document-list-shell">${empty}</div></section></div>`;

const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head><body><div class="layout"><div class="main"><main class="wrap"><div class="stack ui-stack">${header}${panel}</div></main></div></div><script>${read('public/js/pages/info-popover.js')}</script></body></html>`);
  const settle = () => page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))));
  for (const width of [320, 375, 390, 430, 768, 1280]) {
    await page.setViewportSize({ width, height:900 });
    await settle();
    const m = await page.evaluate(() => {
      const box = el => el.getBoundingClientRect();
      const cards = [...document.querySelectorAll('.request-structured-card')].map(card => {
        const c = box(card), meta = card.querySelector('.document-meta'), detail = box(card.querySelector('.request-card-detail'));
        const inside = [...card.querySelectorAll('.cr-reference,.request-card-committee,.status-badge,.document-title,.request-card-kind,.document-meta dd,.request-card-detail')].every(n => { const b = box(n); return b.left >= c.left - 0.5 && b.right <= c.right + 0.5; });
        return { inside, cellBorders: [...meta.children].some(d => getComputedStyle(d).boxShadow !== 'none'), metaBorder: getComputedStyle(meta).borderLeftWidth, separator: getComputedStyle(meta).borderTopWidth, detail: Math.round(detail.height), titleWeight: Number(getComputedStyle(card.querySelector('.document-title')).fontWeight), height: Math.round(c.height) };
      });
      const title = box(document.querySelector('.page-title')), action = box(document.querySelector('.page-title-actions .btn')), info = box(document.querySelector('.ui-info-button'));
      const subtitle = box(document.querySelector('.page-subtitle'));
      return { cards, actionAfterSubtitle: action.top >= subtitle.bottom - 1, actionBeside: Math.abs((title.top + title.bottom) / 2 - (action.top + action.bottom) / 2) < 8 && action.left > title.right, actionBelow: action.top >= title.bottom - 1, actionWidth: action.width, infoBeside: info.left >= title.right - 1, emptyHeight: Math.round(box(document.getElementById('empty')).height), overflowX: document.documentElement.scrollWidth > innerWidth };
    });
    assert.equal(m.overflowX, false, `${width}: no horizontal overflow`);
    for (const [i, c] of m.cards.entries()) {
      assert.equal(c.inside, true, `${width}/card ${i}: content stays inside the card (long titles wrap)`);
      assert.equal(c.cellBorders, false, `${width}/card ${i}: no boxed metadata cells`);
      assert.equal(c.metaBorder, '0px', `${width}/card ${i}: no metadata table frame`);
      assert.equal(c.separator, '1px', `${width}/card ${i}: one subtle separator`);
      assert.ok(c.detail >= 44, `${width}/card ${i}: Open details is a 44px target`);
      assert.ok(c.titleWeight >= 600, `${width}/card ${i}: title is prominent`);
    }
    assert.equal(m.infoBeside, true, `${width}: info button beside the title`);
    if (width >= 640) assert.equal(m.actionBeside, true, `${width}: Start a request on the title row`);
    else { assert.equal(m.actionBelow, true, `${width}: Start a request on its own action row`); assert.equal(m.actionAfterSubtitle, true, `${width}: action row follows the subtitle`); assert.ok(m.actionWidth > width * 0.6, `${width}: mobile action is easy to tap`); }
    assert.ok(m.emptyHeight < 200, `${width}: compact empty state (${m.emptyHeight}px)`);
    if ([390, 1280].includes(width)) await page.screenshot({ path:`/tmp/opencode/request-workspace-${width}.png`, fullPage:true }).catch(() => {});
  }

  // Mobile help: bottom sheet with grip, title, close, backdrop, lock and focus return.
  await page.setViewportSize({ width:390, height:812 });
  await settle();
  await page.click('[data-info-trigger]');
  const sheet = await page.evaluate(() => {
    const p = document.getElementById('help-1'), r = p.getBoundingClientRect(), grip = p.querySelector('.ui-info-sheet-grip');
    return { open: !p.hidden, sheet: p.classList.contains('is-sheet'), bottom: r.bottom, left: r.left, right: r.right, height: r.height, title: p.querySelector('.ui-info-sheet-title')?.textContent, role: p.getAttribute('role'), labelled: !!document.getElementById(p.getAttribute('aria-labelledby')), grip: grip && grip.getBoundingClientRect().width, close: p.querySelector('.ui-info-sheet-close')?.getBoundingClientRect().height, locked: document.documentElement.classList.contains('uim-info-sheet-open') && getComputedStyle(document.body).overflow === 'hidden', backdrop: !document.querySelector('.ui-info-sheet-backdrop').hidden, vw: document.documentElement.clientWidth, overflowX: document.documentElement.scrollWidth > innerWidth };
  });
  await page.screenshot({ path:'/tmp/opencode/request-workspace-help-390.png' }).catch(() => {});
  assert.equal(sheet.open && sheet.sheet, true, 'help opens as a bottom sheet on phones');
  assert.ok(Math.abs(sheet.bottom - 812) < 1 && sheet.left === 0 && Math.abs(sheet.right - sheet.vw) < 1, `sheet flush to the bottom edge (${JSON.stringify(sheet)})`);
  assert.ok(sheet.height <= 812 * 0.9 + 1, 'sheet capped at 90dvh');
  assert.equal(sheet.title, 'About request types', 'visible title');
  assert.equal(sheet.role, 'dialog'); assert.equal(sheet.labelled, true);
  assert.ok(sheet.grip >= 30, 'grab handle'); assert.ok(sheet.close >= 44, '44px close control');
  assert.equal(sheet.locked, true, 'background scroll locked'); assert.equal(sheet.backdrop, true); assert.equal(sheet.overflowX, false);
  await page.keyboard.press('Tab'); await page.keyboard.press('Tab'); await page.keyboard.press('Tab');
  assert.equal(await page.evaluate(() => document.getElementById('help-1').contains(document.activeElement)), true, 'Tab stays inside the sheet');
  await page.keyboard.press('Escape');
  assert.deepEqual(await page.evaluate(() => [document.getElementById('help-1').hidden, document.activeElement.hasAttribute('data-info-trigger'), document.documentElement.classList.contains('uim-info-sheet-open')]), [true, true, false], 'Escape closes, restores focus and unlocks');
  await page.click('[data-info-trigger]');
  await page.mouse.click(195, 40);
  assert.equal(await page.evaluate(() => document.getElementById('help-1').hidden), true, 'backdrop tap closes');
  await page.click('[data-info-trigger]');
  await page.click('.ui-info-sheet-close');
  assert.deepEqual(await page.evaluate(() => [document.getElementById('help-1').hidden, document.activeElement.hasAttribute('data-info-trigger')]), [true, true], 'close button closes and restores focus');

  // Desktop keeps the anchored popover.
  await page.setViewportSize({ width:1280, height:900 });
  await settle();
  await page.click('[data-info-trigger]');
  const pop = await page.evaluate(() => { const p = document.getElementById('help-1'), t = document.querySelector('[data-info-trigger]').getBoundingClientRect(), r = p.getBoundingClientRect(); return { sheet: p.classList.contains('is-sheet'), below: r.top >= t.bottom - 1, headHidden: getComputedStyle(p.querySelector('.ui-info-sheet-head')).display === 'none', locked: document.documentElement.classList.contains('uim-info-sheet-open') }; });
  assert.deepEqual(pop, { sheet:false, below:true, headHidden:true, locked:false }, 'desktop popover anchored below its button, no sheet chrome');
  await page.keyboard.press('Escape');
  assert.equal(requests, 0);
  console.log('PASS: compact request cards (no boxed cells, long titles wrap, 44px Open details), header actions beside the title / own row on phones, compact empty states, info help as a bottom sheet on phones and anchored popover on desktop, at 320/375/390/430/768/1280; zero app/DB/HTTP.');
} finally { await browser.close(); }
