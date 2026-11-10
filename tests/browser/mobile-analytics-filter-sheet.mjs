// Authored styles, real filter-toggle.js runtime, inert fixtures; zero app/HTTP/DB.
// Covers the 10 November mobile corrections: navbar filter panel as a bottom
// sheet below 640px, grouped analytics period summary, data-sized column
// charts and portal pages without the removed quick-action speed dial. Not authenticated-portal acceptance.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const styles = ['ui','v26','sidebar','selected-reworks','documents-workspace-v2','workspace-reference','modal-reference','mobile-bottom-sheets'].map(name => read(`public/css/${name}.css`)).join('\n');
const filterToggle = read('public/js/pages/filter-toggle.js');
const icon = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 7h10M17 7h4M3 17h4M11 17h10"/></svg>';
const field = (id, label, control) => `<div class="field"><label for="${id}">${label}</label>${control}</div>`;
const filterCard = `<section class="explorer-toolbar ui-filter-card" data-filter-panel data-topbar-control data-topbar-mounted>
  <div class="filter-head"><span class="filters-label" id="fl">FILTERS</span><button type="button" class="filter-eye" data-filter-toggle aria-expanded="false" aria-controls="fl-panel" aria-label="Show options">${icon}</button></div>
  <div class="filter-collapsible" id="fl-panel" data-filter-body>
    <div class="filter-collapsible-inner" data-filter-inner>
      <div class="filter-panel-heading"><strong>Filters</strong><button type="button" aria-label="Close filters" class="icon-btn" data-filter-close>${icon}</button></div>
      <p class="filter-count-summary" data-filter-count hidden></p>
      <form method="GET" class="filter-grid" data-async-filter>
        ${field('status', 'Status', '<select id="status" name="status"><option value="">All statuses</option><option value="pending">Pending</option></select>')}
        ${field('kind', 'Kind', '<select id="kind" name="kind"><option value="">Requests + offers</option></select>')}
        ${field('committee', 'Committee', '<select id="committee" name="committee"><option value="">All committees</option><option value="cads">CADS</option></select>')}
        ${field('date_from', 'From date', '<input id="date_from" type="date" name="date_from" />')}
        ${field('date_to', 'To date', '<input id="date_to" type="date" name="date_to" />')}
        <label class="filter-check"><input type="checkbox" name="overdue" value="1" /> Overdue only</label>
      </form>
      <div class="topbar-sort-slot" data-topbar-sort-slot><div class="topbar-sort-menu" aria-label="Sort requests"><label class="topbar-sort-label" for="request-sort">Sort by</label><select id="request-sort" data-topbar-sort><option value="">Date ↓</option></select></div></div>
      <div class="filter-panel-footer"><a class="btn btn-outline" href="#">Reset</a><button type="button" class="btn btn-primary" data-filter-apply>Apply</button></div>
    </div>
  </div>
</section>`;
const column = (value, label, pct) => `<div class="metric-chart-column"><strong>${value}</strong><span class="metric-chart-column-track"><i style="height:${pct}%"></i></span><span class="metric-chart-label">${label}</span></div>`;
// Mirrors x-ui.metric-chart: columns with <=3 items render the list branch (month | bar | value).
const bar = (value, label, pct) => `<li><span class="metric-chart-row-label">${label}</span><span class="metric-chart-track"><i class="is-neutral" style="width:${pct}%"></i></span><strong>${value}</strong></li>`;
const series = (id, bars) => `<figure class="metric-chart metric-chart--columns metric-chart--compact-series card" id="${id}"><ol class="metric-chart-list metric-chart-list--bars" role="img" aria-label="${id}">${bars}</ol><details class="metric-chart-table"><summary><span class="metric-chart-show-table">View as table</span><span class="metric-chart-show-visual">View as chart</span></summary><div class="table-scroll"><table><tr><th>Period</th><th>Count</th></tr></table></div></details></figure>`;
const chart = (id, cols) => `<figure class="metric-chart metric-chart--columns card" id="${id}"><div class="metric-chart-columns" role="img" aria-label="${id}">${cols}</div><details class="metric-chart-table"><summary><span class="metric-chart-show-table">View as table</span><span class="metric-chart-show-visual">View as chart</span></summary><div class="table-scroll"><table><tr><th>Period</th><th>Count</th></tr></table></div></details></figure>`;
const main = `<div class="admin-analytics admin-redesign ui-stack">
  <div class="analytics-period-row"><p class="analytics-period">Selected period: <strong>Oct 12, 2026 – Nov 10, 2026</strong> · All committees</p><span class="analytics-alert-chip is-info">${icon}20 document activities in range</span></div>
  <div class="analytics-chart-grid">${series('one', bar(2, '2026-10', 100))}${series('two', bar(7, '2026-10', 100) + bar(2, '2026-11', 28.6))}${chart('six', [40,55,70,85,100,60].map((p, i) => column(p, `2026-0${i + 1}`, p)).join(''))}</div>
  <section class="card" id="lastCard"><h2>Active cross-committee shares</h2><p>Grant metadata only.</p></section>
</div>`;
// Shell no longer mounts the speed dial; its unique actions are visible and keep their gates.
assert.doesNotMatch(read('resources/views/components/app-shell.blade.php'), /<x-quick-actions\b/);
const requestsView = read('resources/views/member/requests.blade.php');
assert.match(requestsView, /@push\('quick-actions'\)\s*@can\('createRequest', \\App\\Models\\DocumentRequest::class\)\s*<button type="button" class="qa-item" data-open-modal="newRequestModal">[\s\S]*@can\('createOffer', \\App\\Models\\DocumentRequest::class\)[\s\S]*New offer<\/span><\/a>/, 'New request / New offer in the dial, gated');
const help = read('resources/views/components/request-workflow-help.blade.php');
assert.doesNotMatch(help, /@push|qa-item/);
assert.match(help, /@can\('viewAny', \\App\\Models\\GuestRequest::class\)[\s\S]*Guest requests handle/);
// Page-scoped dial (Requests, Committee Requests): the lane is reserved and sheets hide it.
assert.match(read('public/css/workspace-reference.css'), /html\.qa-on\[data-uim-shell=portal\] body \.layout \.wrap \{ padding-bottom:/, 'quick-action lane reserved');
assert.match(read('public/css/mobile-bottom-sheets.css'), /html:is\(\.uim-filter-sheet-open,\.uim-info-sheet-open\) body \.qa-root \{ display:none; \}/, 'sheets hide the dial');
const metricChart = read('resources/views/components/ui/metric-chart.blade.php');
assert.match(metricChart, /\$compactSeries = \$type === 'columns' && \$items->count\(\) <= 3;/, 'short monthly series threshold');
assert.match(metricChart, /@elseif\(\$type === 'columns' && !\$compactSeries\)/);
assert.match(metricChart, /\$barWidth = \$item\['percent'\] \?\? \(\(\$item\['value'\] \/ \$maxValue\) \* 100\);/, 'bars scale to the largest returned value');
assert.match(metricChart, /<th scope="col">\{\{ \$type === 'columns' \? 'Period' : 'Category' \}\}<\/th>/, 'table keeps the Period column for monthly data');
const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head><body><div class="layout"><aside class="sidebar" style="display:none"></aside><div class="main"><header class="topbar-main"><div class="topbar-contextual" data-topbar-contextual>${filterCard}</div></header><main class="wrap">${main}</main></div></div></body></html>`);
  await page.addScriptTag({ content: filterToggle });
  // Media-query-dependent styles settle a frame after setViewportSize resolves.
  const settle = () => page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
  const toggle = page.locator('[data-filter-toggle]');
  const panelBody = page.locator('[data-filter-body]');
  const geometry = () => page.evaluate(() => {
    const card = document.querySelector('[data-filter-panel]');
    const body = card.querySelector('[data-filter-body]');
    const box = body.getBoundingClientRect();
    const footer = card.querySelector('.filter-panel-footer').getBoundingClientRect();
    const heading = card.querySelector('.filter-panel-heading>strong').getBoundingClientRect();
    const grip = getComputedStyle(body, '::before');
    const backdrop = getComputedStyle(card, '::before');
    return {
      vw: document.documentElement.clientWidth, position: getComputedStyle(body).position, top: box.top, bottom: box.bottom, left: box.left, right: box.right, height: box.height,
      inlineWidth: body.style.width, footerBottom: footer.bottom, footerTop: footer.top, headingTop: heading.top,
      gripWidth: parseFloat(grip.width), gripHeight: parseFloat(grip.height), gripContent: grip.content,
      backdropPosition: backdrop.position, backdropContent: backdrop.content,
      locked: document.documentElement.classList.contains('uim-filter-sheet-open') && getComputedStyle(document.body).overflow === 'hidden',
      scroller: getComputedStyle(card.querySelector('.filter-collapsible-inner')).overflowY,
      overflowX: document.documentElement.scrollWidth > window.innerWidth,
      selects: [...card.querySelectorAll('select, input[type=date]')].map(el => Math.round(el.getBoundingClientRect().height)),
      close: Math.round(card.querySelector('[data-filter-close]').getBoundingClientRect().height),
    };
  });
  for (const width of [320, 375, 390, 430]) {
    await page.setViewportSize({ width, height:812 });
    await page.evaluate(() => window.scrollTo(0, 0));
    await settle();
    const layout = await page.evaluate(() => {
      const rect = s => document.querySelector(s).getBoundingClientRect();
      const row = rect('.analytics-period-row'), chip = rect('.analytics-alert-chip'), period = rect('.analytics-period strong');
      const tracks = id => [...document.querySelectorAll(`#${id} .metric-chart-column-track`)].map(t => t.getBoundingClientRect());
      const listChart = id => {
        const list = document.querySelector(`#${id} .metric-chart-list`);
        const rows = [...list.querySelectorAll('li')].map(li => { const [l, t, v] = [li.querySelector('.metric-chart-row-label'), li.querySelector('.metric-chart-track'), li.querySelector('strong')].map(n => n.getBoundingClientRect()); const fill = li.querySelector('.metric-chart-track i').getBoundingClientRect(); return { oneLine: Math.abs((l.top + l.bottom) / 2 - (v.top + v.bottom) / 2) < 3 && Math.abs((t.top + t.bottom) / 2 - (v.top + v.bottom) / 2) < 3, track: t.width, fill: fill.width, value: li.querySelector('strong').textContent, color: getComputedStyle(li.querySelector('.metric-chart-track i')).backgroundColor }; });
        return { height: list.getBoundingClientRect().height, rows };
      };
      const canvas = id => document.querySelector(`#${id} .metric-chart-columns`).getBoundingClientRect().height;
      const wrap = getComputedStyle(document.querySelector('.wrap'));
      return {
        overflowX: document.documentElement.scrollWidth > window.innerWidth,
        chipInside: chip.left >= row.left && chip.right <= row.right && chip.top >= row.top && chip.bottom <= row.bottom,
        periodLines: Math.round(period.height / 18),
        one: listChart('one'), two: listChart('two'),
        six: { canvas: canvas('six'), track: tracks('six').map(t => Math.round(t.width)), oneRow: new Set(tracks('six').map(t => Math.round(t.top))).size === 1 },
        wrapBottomPad: parseFloat(wrap.paddingBottom), fab: document.querySelectorAll('[data-qa-root]').length,
      };
    });
    assert.equal(layout.overflowX, false, `${width}: no horizontal page overflow`);
    assert.equal(layout.chipInside, true, `${width}: activity chip sits inside the period summary`);
    assert.equal(layout.periodLines, 1, `${width}: date range stays on one line`);
    assert.ok(layout.one.height < 40 && layout.two.height < 70, `${width}: short series are compact (${layout.one.height}/${layout.two.height}px)`);
    for (const row of [...layout.one.rows, ...layout.two.rows]) assert.equal(row.oneLine, true, `${width}: month, bar and value share one line`);
    assert.deepEqual(layout.two.rows.map(r => r.value), ['7', '2'], 'exact values shown');
    assert.ok(Math.abs(layout.two.rows[1].fill / layout.two.rows[0].fill - 2 / 7) < 0.02, `${width}: bars scale to the real largest value`);
    assert.ok(layout.one.rows[0].track >= 120, `${width}: bar has a readable length (${layout.one.rows[0].track}px)`);
    assert.equal(layout.one.rows[0].color, layout.two.rows[0].color, 'consistent series colour');
    assert.notEqual(layout.one.rows[0].color, 'rgba(0, 0, 0, 0)');
    assert.ok(layout.six.oneRow && layout.six.canvas < 200 && layout.six.track.every(w => w >= 28), `${width}: six bars share one row (${layout.six.track}, ${layout.six.canvas}px)`);
    assert.equal(layout.fab, 0, `${width}: no floating quick-action button`);
    assert.ok(layout.wrapBottomPad <= 40, `${width}: no leftover FAB bottom padding (${layout.wrapBottomPad}px)`);

    await toggle.click();
    await settle();
    await page.selectOption('#committee', 'cads');
    const open = await geometry();
    assert.equal(open.position, 'fixed');
    assert.equal(open.inlineWidth, '', `${width}: popover inline geometry cleared`);
    assert.ok(Math.abs(open.bottom - 812) < 1 && open.left === 0 && Math.abs(open.right - open.vw) < 1, `${width}: sheet flush to the bottom and both edges (bottom ${open.bottom}, right ${open.right}/${open.vw})`);
    assert.ok(open.height <= 730.8 + 1, `${width}: sheet capped at 90dvh (${open.height})`);
    assert.ok(open.footerBottom <= 812 && open.footerTop > open.top && open.headingTop >= open.top, `${width}: header and Reset/Apply visible without scrolling`);
    assert.equal(open.gripContent, '""'); assert.ok(Math.abs(open.gripWidth - 38) < 1 && Math.abs(open.gripHeight - 4) < 1, 'visible grip');
    assert.equal(open.backdropPosition, 'fixed'); assert.equal(open.backdropContent, '""', 'backdrop present');
    assert.equal(open.locked, true, `${width}: background scroll locked`);
    assert.equal(open.scroller, 'auto', 'fields scroll between the fixed header and footer');
    assert.equal(open.overflowX, false);
    assert.ok(open.selects.every(h => h >= 44) && open.close >= 44, `${width}: touch targets (${open.selects}, close ${open.close})`);

    await page.keyboard.press('Escape');
    assert.equal(await panelBody.evaluate(node => node.closest('[data-filter-panel]').hasAttribute('data-collapsed')), true, 'Escape closes');
    assert.equal(await page.evaluate(() => document.documentElement.classList.contains('uim-filter-sheet-open')), false, 'lock released');
    assert.equal(await page.evaluate(() => document.activeElement.hasAttribute('data-filter-toggle')), true, 'focus returns to the toggle');
    assert.equal(await page.inputValue('#committee'), 'cads', 'values survive closing');

    await toggle.click();
    await page.mouse.click(width / 2, 30);
    assert.equal(await panelBody.evaluate(node => node.closest('[data-filter-panel]').hasAttribute('data-collapsed')), true, `${width}: backdrop tap closes`);
    assert.equal(await page.inputValue('#committee'), 'cads');
    await page.evaluate(() => { document.querySelector('#committee').value = ''; });
  }
  for (const width of [768, 1280]) {
    await page.setViewportSize({ width, height:900 });
    await settle();
    await toggle.click();
    await settle();
    const open = await geometry();
    assert.notEqual(open.inlineWidth, '', `${width}: desktop popover keeps JS geometry`);
    assert.ok(open.bottom < 900 - 40 && open.right <= width - 12, `${width}: popover anchored, not a sheet`);
    assert.equal(open.backdropContent, 'none', `${width}: no backdrop`);
    assert.equal(open.gripContent, 'none', `${width}: no grip`);
    assert.equal(open.locked, false);
    const desktopTrack = await page.locator('#six .metric-chart-column-track').first().evaluate(node => Math.round(node.getBoundingClientRect().height));
    assert.equal(desktopTrack, 120, `${width}: desktop chart canvas unchanged (${desktopTrack})`);
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth), false);
    await page.keyboard.press('Escape');
  }
  // Non-async forms (Members, Analytics, My Requests, Search, Guest Requests, Roster):
  // mobile waits for Apply; desktop keeps submit-on-change.
  await page.evaluate(() => {
    const form = document.querySelector('[data-filter-panel] form');
    form.removeAttribute('data-async-filter');
    window.submits = [];
    form.addEventListener('submit', event => { event.preventDefault(); window.submits.push(new URLSearchParams(new FormData(form)).toString()); });
  });
  for (const [width, mobile] of [[320, true], [390, true], [430, true], [768, false], [1280, false]]) {
    await page.setViewportSize({ width, height:812 });
    await settle();
    await page.evaluate(() => { window.submits = []; });
    await toggle.click();
    await settle();
    await page.selectOption('#status', 'pending');
    await page.selectOption('#committee', 'cads');
    await page.locator('[name=overdue]').check();
    await page.fill('#date_from', '2026-10-01');
    const before = await page.evaluate(() => window.submits.length);
    if (mobile) {
      assert.equal(before, 0, `${width}: multiple selections do not submit`);
      assert.equal(await panelBody.evaluate(node => node.closest('[data-filter-panel]').hasAttribute('data-collapsed')), false, `${width}: sheet stays open while choosing`);
      await page.locator('[data-filter-apply]').click();
      const sent = await page.evaluate(() => window.submits);
      assert.equal(sent.length, 1, `${width}: Apply submits exactly once`);
      assert.match(sent[0], /status=pending/); assert.match(sent[0], /committee=cads/); assert.match(sent[0], /overdue=1/); assert.match(sent[0], /date_from=2026-10-01/);
    } else {
      assert.ok(before >= 3, `${width}: desktop still submits on change (${before})`);
    }
    await page.evaluate(() => { const f = document.querySelector('[data-filter-panel] form'); f.reset(); });
    await page.keyboard.press('Escape');
  }
  assert.equal(await page.locator('.filter-panel-footer .btn-outline').getAttribute('href'), '#', 'Reset link unchanged');
  assert.equal(requests, 0);
  console.log('PASS: filter panel is a bottom sheet at 320/375/390/430 (flush, 90dvh cap, grip, backdrop, sticky header/footer, scroll lock, Escape/backdrop dismissal, values kept) and a popover at 768/1280; grouped period summary; 1–2 month series as labelled horizontal bars, 6-month columns; no floating quick-action button or reserved lane; non-async forms defer to one Apply submission on mobile and keep submit-on-change at 768/1280; zero app/DB/HTTP.');
} finally { await browser.close(); }
