// Synthetic presentation fixture using authored CSS and existing sidebar runtime.
// No Laravel boot, credentials, application HTTP, or business writes.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const icon = '<svg class="icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="4" y="5" width="16" height="14" rx="3"/></svg>';
const help = '<div class="ui-info-popover"><button class="ui-info-button" aria-label="About this metric">i</button></div>';
const stat = label => `<div class="stat-card"><a class="stat-card-content" href="#offline"><span class="stat-card-icon">${icon}</span><strong class="stat-card-number">0</strong><span class="stat-card-label">${label}</span></a>${help}</div>`;
const grid = labels => `<div class="stat-grid ui-stat-grid" data-kpi-row>${labels.map(stat).join('')}</div>`;
const card = (title, body, id = '') => `<section class="card ui-card" ${id ? `id="${id}"` : ''}><div class="card-header"><div><span class="section-kicker">${title === 'Recent activity' ? 'Audit trail' : 'Operations'}</span><h2>${title}</h2></div></div>${body}</section>`;
const header = '<header class="page-head page-head-editorial"><div class="editorial-header-copy"><h1 class="page-title">Admin workspace</h1><p class="page-subtitle">An overview of your council’s work and priorities.</p></div></header>';
const sidebar = `<aside class="sidebar" id="appSidebar"><div class="sidebar-head"><a class="brand" href="#offline">CHS SC · UIM</a><button id="sidebarClose" class="sidebar-close" aria-label="Close navigation">×</button></div><nav class="side-links"><p class="nav-section-label">Overview</p><a class="side-link active" href="#offline">${icon}<span class="side-label">Dashboard</span></a><a class="side-link" href="#offline">${icon}<span class="side-label">Documents</span></a></nav></aside><div id="sidebarBackdrop" class="sidebar-backdrop" hidden></div>`;
const topbar = '<header class="topbar-main"><div class="topbar-left"><button class="icon-btn" id="sidebarToggle" aria-controls="appSidebar">☰</button><a class="topbar-brand" href="#offline"><span class="topbar-logo">◉</span><span>CHS SC · UIM</span></a></div><div class="topbar-right"><button class="icon-btn" aria-label="Filters">☷</button><button class="icon-btn" aria-label="Notifications">♧</button><button class="profile-chip" aria-label="Account"><span class="avatar avatar-sm">A</span></button></div></header>';
const rows = ['CFIM', 'CHEAR', 'CADS', 'DEMO / UNVERIFIED committee with a long name'].map(label => `<div class="dashboard-workload-row"><strong class="dashboard-workload-name">${label}</strong><div class="dashboard-workload-stack"></div><strong class="dashboard-workload-total">0</strong></div>`).join('');
const workload = card('Committee workload', `<div class="dashboard-workload-summary"><div><strong>0</strong><span>Open requests</span></div><div><strong>0</strong><span>Active committees</span></div><div><strong>0</strong><span>Overdue</span></div></div><div class="dashboard-workload-legend">Pending · Assigned · Awaiting completion · Overdue</div><div class="dashboard-workload-bars">${rows}</div>`);
const activity = card('Recent activity', '<ul class="dashboard-activity"><li><span class="dashboard-activity-dot"></span><p><strong>Offline layout fixture</strong><span>A document with a lengthy title to check readable content wrapping</span></p><time>11:11 AM PHT</time></li></ul>');
const dashboard = `<div class="ui-stack admin-dashboard">${header}<div class="v26-dashboard-overview"><span class="section-kicker">Council at a glance</span>${grid(['Documents', 'Member accounts', 'Committees'])}</div>${card('Needs your action', grid(['Unassigned requests', 'Pending committee requests', 'Pending document access', 'Overdue requests', 'Shares expiring soon']), 'pending-work')}<div class="v26-dashboard-columns">${workload}<div class="dashboard-two-column is-single">${activity}</div></div></div>`;
const file = `<article class="docs-card docs-card--file"><span class="docs-card-icon">${icon}</span><div class="docs-card-body"><h3 class="docs-card-name">${'LongFilename'.repeat(9)}.pdf</h3><span class="docs-file-summary">PDF · 1 KB</span><div class="docs-card-badges"><span class="status-badge">Awaiting review</span></div></div><details class="document-item-menu"><summary aria-label="File actions">⋯</summary><div class="document-item-menu-popover"><button>Information</button></div></details></article>`;
const documents = `<div class="documents-page"><div class="folder-workspace"><details class="folder-locations" open><summary class="folder-locations-summary">Files</summary><nav class="folder-sidebar"><a class="folder-root-link" href="#offline">Home</a></nav></details><div class="folder-main"><div class="explorer-address"><div class="explorer-path-bar"><ol class="folder-breadcrumbs-list"><li><a href="#offline">Home</a></li><li aria-current="page">Committee files</li></ol></div><div class="explorer-toolbar-actions"><div class="explorer-view-controls"><button class="explorer-view-toggle is-active">Grid</button><button class="explorer-view-toggle">List</button></div></div></div><div class="docs-results"><div class="docs-content"><div class="docs-grid">${file.repeat(4)}</div><div class="docs-list" hidden><div class="docs-list__row"><div class="docs-list__nameCell"><span class="docs-list__name">${'LongFilename'.repeat(9)}.pdf</span></div><span class="docs-list__type">PDF</span><span class="docs-list__size">1 KB</span><span class="docs-list__modified">Today</span><button class="icon-btn docs-list__actions">⋯</button></div></div></div></div></div></div></div>`;

const browser = await chromium.launch({ headless:true });
try {
  for (const shell of ['portal', 'workspace']) {
    const page = await browser.newPage();
    // Chromium applies media/selector-dependent styles a frame after viewport or class changes.
    const settle = () => page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    let requests = 0;
    await page.route('**/*', route => { requests++; return route.abort(); });
    const mark = `data:image/webp;base64,${readFileSync(new URL('../../public/assets/logos/chs-sc-logo.webp', import.meta.url)).toString('base64')}`;
    const styles = ['ui', ...(shell === 'portal' ? ['v26'] : []), 'sidebar', 'selected-reworks', ...(shell === 'workspace' ? ['documents-workspace-v2'] : []), 'workspace-reference', 'modal-reference'].map(name => read(`public/css/${name}.css`)).join('\n').replaceAll('/assets/logos/chs-sc-logo.webp', mark);
    await page.setContent(`<html data-uim-shell="${shell}"><head><style>${legacy}\n${styles}</style></head><body><div class="layout ${shell === 'workspace' ? 'layout--workspace' : ''}">${shell === 'portal' ? sidebar : ''}<div class="main">${topbar}<main class="wrap ${shell === 'workspace' ? 'workspace-wrap' : 'admin-wrap'}">${shell === 'portal' ? dashboard : documents}</main></div></div></body></html>`);
    if (shell === 'workspace') await page.locator('.docs-list').evaluate(node => { node.style.display = 'none'; });
    if (shell === 'portal') await page.addScriptTag({ content:read('public/js/sidebar.js') });
    for (const width of [1440, 1024, 900, 768, 390, 375, 320]) {
      await page.setViewportSize({ width, height:1000 });
      await page.emulateMedia({ reducedMotion:'reduce' });
      await settle();
      const metrics = await page.evaluate(() => ({ overflow:document.documentElement.scrollWidth > innerWidth, overview:document.querySelector('.v26-dashboard-overview .ui-stat-grid') && getComputedStyle(document.querySelector('.v26-dashboard-overview .ui-stat-grid')).gridTemplateColumns.split(' ').length, attention:document.querySelector('#pending-work .ui-stat-grid') && getComputedStyle(document.querySelector('#pending-work .ui-stat-grid')).gridTemplateColumns.split(' ').length }));
      assert.equal(metrics.overflow, false, `${shell} ${width}: no horizontal overflow`);
      if (shell === 'portal' && width <= 720) {
        assert.equal(metrics.overview, 1, `${width}: vertically stacked totals`);
        assert.equal(metrics.attention, width <= 360 ? 1 : 2, `${width}: attention columns`);
        await page.locator('#sidebarToggle').click();
        assert.equal(await page.getAttribute('#sidebarToggle','aria-expanded'), 'true');
        await page.keyboard.press('Escape');
        assert.equal(await page.getAttribute('#sidebarToggle','aria-expanded'), 'false');
        assert.equal(await page.evaluate(() => document.activeElement.id), 'sidebarToggle');
      }
      if (shell === 'workspace') {
        await page.locator('.docs-grid').evaluate(node => { node.hidden = true; node.style.display = 'none'; });
        await page.locator('.docs-list').evaluate(node => { node.hidden = false; node.style.display = ''; });
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, `${width}: long filenames fit list`);
        await page.locator('.docs-list').evaluate(node => { node.hidden = true; node.style.display = 'none'; });
        await page.locator('.docs-grid').evaluate(node => { node.hidden = false; node.style.display = ''; });
      }
      await page.screenshot({ path:`/tmp/opencode/workspace-reference-${shell}-${width}.png`, fullPage:true });
    }
    await page.setViewportSize({ width:1440, height:900 });
    await settle();
    if (shell === 'portal') {
      for (const section of ['admin-analytics', 'member-tasks-page', 'members-page', 'requests-page', 'profile-page', 'committees-page', 'notifications-page', 'cms-editor-page']) {
        await page.locator('.admin-dashboard, [data-theme-section]').evaluate((node, section) => {
          node.className = `ui-stack ${section}`;
          node.setAttribute('data-theme-section', section);
        }, section);
        await settle();
        const headerStyle = await page.locator('.page-head-editorial').evaluate(node => ({ background:getComputedStyle(node).backgroundColor, border:getComputedStyle(node).borderTopWidth }));
        assert.equal(headerStyle.background, 'rgba(0, 0, 0, 0)', `${section}: shared unboxed heading`);
        assert.equal(headerStyle.border, '0px', `${section}: no old header border`);
      }
    }
    await page.evaluate(() => {
      const spacer = document.createElement('div');
      spacer.style.height = '1600px';
      spacer.style.flex = 'none';
      document.querySelector('.main').append(spacer);
      scrollTo(0, 500);
    });
    const branding = await page.evaluate(() => {
      const style = getComputedStyle(document.querySelector('.layout>.main'), '::before');
      return { position:style.position, top:style.top, events:style.pointerEvents, image:style.backgroundImage, scroll:scrollY };
    });
    assert.ok(branding.scroll >= 400, `${shell}: fixture really scrolled`);
    assert.equal(branding.position, 'fixed', `${shell}: mark remains viewport-pinned after scroll`);
    assert.equal(branding.events, 'none', `${shell}: branding cannot intercept controls`);
    assert.match(branding.image, /data:image\/webp/, `${shell}: shared mark remains mounted`);
    await page.screenshot({ path:`/tmp/opencode/workspace-reference-${shell}-scrolled.png` });
    assert.equal(requests, 0, 'fixture makes no network requests');
    await page.close();
  }
  console.log('PASS: 14 offline portal/Files layouts; stacked totals, attention columns, sidebar Escape/focus, Grid/List long filenames; eight shared section-header variants and viewport-pinned branding after scroll in both shells. No app/DB/network.');
} finally { await browser.close(); }
