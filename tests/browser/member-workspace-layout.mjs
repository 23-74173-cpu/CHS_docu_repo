// Actual member activity-row markup + production CSS, without app boot or HTTP.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const member = read('resources/views/member/dashboard.blade.php');
const base = read('resources/views/layouts/base.blade.php');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const rowSource = member.match(/<li>[^\n]*\$activity->request\?->subject[^\n]*<\/li>/)?.[0];
assert.ok(rowSource, 'exercise the authored member request activity row');
const row = rowSource.replace(/\{\{([\s\S]*?)\}\}/g, (_, expression) => expression.includes('created_at') ? '2 minutes ago' : expression.includes('subject') ? 'Offline committee document review · Example member' : 'Status changed');
const mark = `data:image/webp;base64,${readFileSync(new URL('../../public/assets/logos/chs-sc-logo.webp', import.meta.url)).toString('base64')}`;
const styles = ['ui','v26','sidebar','selected-reworks','workspace-reference','modal-reference'].map(name => read(`public/css/${name}.css`)).join('\n').replaceAll('/assets/logos/chs-sc-logo-128.png', mark).replaceAll('/assets/logos/chs-sc-logo.webp', mark);
const header = '<header class="page-head page-head-editorial"><div class="editorial-header-copy"><h1 class="page-title">Member workspace</h1><p class="page-subtitle">A clear view of your committee’s documents, requests, and people.</p></div></header>';
const stat = label => `<div class="stat-card"><a href="#offline" class="stat-card-content"><span class="stat-card-icon" aria-hidden="true">▣</span><strong class="stat-card-number">0</strong><span class="stat-card-label">${label}</span></a></div>`;
const summary = `<div class="v26-dashboard-overview"><span class="section-kicker">Committee at a glance</span><div class="ui-stat-grid">${['Committee documents','Shared with us','My uploads'].map(stat).join('')}</div></div><section class="ui-card" id="pending-work"><div class="card-header"><div><span class="section-kicker">Attention</span><h2>Needs your action</h2></div></div><div class="ui-stat-grid">${['Assigned to me','Overdue requests'].map(stat).join('')}</div></section>`;
const roster = '<section class="ui-card"><div class="card-header"><h2>Committee roster</h2></div><p>Existing authorized roster stays available.</p></section>';
const documents = `<div class="member-workspace-columns"><section class="ui-card"><div class="card-header"><h2>Recent documents</h2></div><ul class="doc-list"><li><a href="#offline"><strong>${'LongDocumentTitle'.repeat(8)}</strong></a><span class="muted">1 KB · 2 minutes ago</span></li></ul></section><section class="ui-card"><div class="card-header"><h2>Shared with us</h2></div><p>No documents shared with your committee yet.</p></section></div>`;
const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head><body><div class="layout"><aside class="sidebar"></aside><div class="main"><header class="topbar-main">CHS SC · UIM</header><main class="wrap"><div class="ui-stack member-dashboard">${header}${summary}${documents}<div class="member-workspace-columns"><section class="ui-card"><div class="card-header"><h2>Recent activity</h2></div><ul class="dashboard-activity">${row.repeat(7)}</ul></section>${roster}</div></div></main></div></div></body></html>`);
  for (const width of [1702, 1440, 1024, 768, 390, 375, 320]) {
    await page.setViewportSize({ width, height:1000 });
    const metrics = await page.evaluate(() => {
      const header = document.querySelector('.member-dashboard>.page-head');
      const row = document.querySelector('.dashboard-activity li');
      const copy = row.querySelector('p') || row.firstElementChild;
      const watermark = getComputedStyle(document.querySelector('.layout>.main'), '::before');
      return {
        overflow:document.documentElement.scrollWidth > innerWidth,
        copyWidth:copy.getBoundingClientRect().width,
        rowHeight:row.getBoundingClientRect().height,
        headerBackground:getComputedStyle(header).backgroundColor,
        headerBorder:getComputedStyle(header).borderTopWidth,
        watermark:watermark.backgroundImage,
        watermarkOpacity:Number(watermark.opacity),
        wrapWidth:document.querySelector('.wrap').getBoundingClientRect().width,
        mainWidth:document.querySelector('.main').getBoundingClientRect().width,
      };
    });
    assert.equal(metrics.overflow, false, `${width}: no overflow`);
    assert.ok(metrics.copyWidth > 150, `${width}: activity copy is readable, not the dot column (${metrics.copyWidth}px)`);
    assert.ok(metrics.rowHeight < 160, `${width}: activity rows are bounded (${metrics.rowHeight}px)`);
    if (width > 720) {
      assert.equal(metrics.headerBackground, 'rgba(0, 0, 0, 0)', `${width}: desktop heading is unboxed`);
      assert.equal(metrics.headerBorder, '0px', `${width}: no header card border`);
      assert.match(metrics.watermark, /data:image\/webp/, `${width}: council mark exists`);
      assert.ok(metrics.watermarkOpacity >= .07 && metrics.watermarkOpacity <= .12, 'mark is visible but subdued');
      assert.ok(Math.abs(metrics.wrapWidth - metrics.mainWidth) < 2, 'dashboard uses available main-pane width');
    }
    await page.screenshot({ path:`/tmp/opencode/member-workspace-correction-${width}.png`, fullPage:true });
  }
  assert.equal(requests, 0, 'no HTTP or application requests');
  console.log('PASS: source-derived member activity, readable bounded rows, unboxed desktop heading, visible watermark and full content width at seven viewports; no app/DB/network.');
} finally { await browser.close(); }
