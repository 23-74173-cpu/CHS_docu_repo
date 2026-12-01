// Authored styles and real shared modal runtime; inert fixtures, zero app/HTTP/DB.
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const sheetCss = existsSync(new URL('../../public/css/mobile-bottom-sheets.css', import.meta.url)) ? read('public/css/mobile-bottom-sheets.css') : '';
const styles = ['ui','v26','sidebar','selected-reworks','documents-workspace-v2','workspace-reference','modal-reference'].map(name => read(`public/css/${name}.css`)).join('\n') + sheetCss + read('public/css/scroll-discovery.css');
let confirm = read('resources/views/components/confirm-modal.blade.php');
confirm = confirm.slice(confirm.indexOf('<div\n')).replace(/\{\{[^}]*\}\}/g, '').replace(/<x-icon[^>]*\/>/g, '<span aria-hidden="true">i</span>');
const configs = [
  ['memberModal','member-editor-modal member-create-reference', 'nested'],
  ['newRequestModal','request-create-modal', 'nested'],
  ['uploadModal','', 'nested'],
  ['councilRosterModal','', 'direct'],
  ['folderCreateModal','', 'nested'],
  ['requestOverview','request-overview-modal', 'overview'],
  ['docDetails','document-modal-panel', 'document'],
  ['folderInfoModal','folder-info-modal-panel', 'folder'],
];
const footer = id => `<div class="uim-modal-foot"><button type="button" data-close-modal class="btn btn-quiet">Cancel</button><button type="submit" form="${id}-form" name="intent" value="save" class="btn btn-primary">Save</button></div>`;
const heading = (id, type) => `<header class="${type === 'document' ? 'document-modal-head' : type === 'folder' ? 'folder-info-modal-head' : 'uim-modal-head'}"><h2 class="${type === 'document' ? 'document-modal-title' : 'uim-modal-title'}" id="${id}-title">${id} long-content form</h2><button type="button" class="uim-modal-close" data-close-modal aria-label="Close">×</button></header>`;
const fields = id => `<label>Name<input id="${id}-name" name="name" required></label>${Array.from({length:12}, (_, i) => `<p>Section ${i + 1}: existing content, validation and workflows stay in their owning form.</p>`).join('')}<label>Notes<textarea name="notes"></textarea></label>`;
const tabMarkup = (id, type) => {
  const names = type === 'document' ? ['details','properties','sharing','activity'] : [];
  const labels = { details:'Details', properties:'Properties', sharing:'Sharing', activity:'Activity' };
  if (type === 'overview') return `<section class="request-overview-sheet"><p>DR-42 · Document request</p><h3>Compact request overview</h3><dl class="request-overview-facts"><div><dt>Status</dt><dd>Pending</dd></div><div><dt>Requester</dt><dd>Synthetic member</dd></div></dl><p class="request-overview-summary">Read-only summary. Full details and authorized actions are on the request page.</p><a href="#request-detail">View full details</a></section>`;
  const tabs = names.map((name, index) => `<button type="button" role="tab" data-doc-tab="${name}" aria-selected="${index === 0}" aria-controls="${id}-${name}">${labels[name]}</button>`).join('');
  const panels = names.map((name, index) => `<div id="${id}-${name}" class="document-modal-panel-content" role="tabpanel" data-doc-panel="${name}"${index ? ' hidden' : ''}>${index === 0 ? `<form id="${id}-form" method="post">${fields(id)}</form>` : `Section content for ${labels[name]}. ${fields(id)}`}</div>`).join('');
  if (type === 'document') return `<div class="document-modal" data-doc-tabs>${heading(id,type)}<div class="document-modal-tabs" role="tablist">${tabs}</div>${panels}</div>`;
  if (type === 'folder') return `<div class="folder-info-modal">${heading(id,type)}<div class="folder-info-modal-content"><form id="${id}-form" method="post">${fields(id)}</form></div></div>`;
  return `<form id="${id}-form" method="post">${fields(id)}${type === 'nested' ? footer(id) : ''}</form>`;
};
const markup = configs.map(([id, cls, type]) => `<div class="uim-modal" id="${id}" role="dialog" aria-modal="true" aria-labelledby="${id}-title"${type === 'overview' ? ' data-request-overview-modal' : ''} hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel uim-modal-size-${type === 'overview' ? 'default' : 'large'} ${cls}">${['document','folder'].includes(type) ? '' : heading(id,type)}<div class="uim-modal-body ${type === 'document' ? 'document-modal-body' : type === 'folder' ? 'folder-info-modal-body' : ''}">${tabMarkup(id,type)}</div>${type === 'nested' ? '' : type === 'overview' ? '<div class="uim-modal-foot"><button type="button" class="btn btn-outline" data-close-modal>Close</button><a class="btn btn-primary" href="#request-detail">View full details</a></div>' : footer(id)}</div></div>`).join('');
// Mirrors components/ui/list-view-toggle.blade.php: icon-only buttons (no text baseline).
const icon = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1"/></svg>';
const toggle = `<div class="list-view-toggle" role="group" aria-label="View"><button type="button" data-list-view-button="cards" aria-label="Card view" title="Card view" aria-pressed="false">${icon}</button><button type="button" data-list-view-button="table" aria-label="Table view" title="Table view" aria-pressed="true">${icon}</button></div>`;
// Real toolbar shapes: roster/guest (toggle only), requests (sort + toggle),
// members (toggle + primary action), my-requests (toggle outside tools).
const toolbars = [
  ['toolbarRoster', `<p class="list-count" role="status">12 entries</p><div class="document-list-tools">${toggle}</div>`],
  ['toolbarRequests', `<p class="list-count" role="status">12 items</p><div class="document-list-tools"><div class="topbar-sort-menu" data-topbar-control aria-label="Sort requests"><label class="topbar-sort-label" for="request-sort">Sort by</label><select id="request-sort" data-topbar-sort aria-label="Sort requests"><option>Date</option></select></div>${toggle}</div>`],
  ['toolbarMembers', `<p class="list-count" role="status">12 members</p><div class="document-list-tools">${toggle}<button class="btn btn-primary" type="button">Add member</button></div>`],
  ['toolbarMyRequests', `<p class="list-count" role="status">12 requests</p>${toggle}`],
];
const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head><body><div class="layout"><aside class="sidebar"></aside><div class="main"><header class="topbar-main">Toolbar</header><main class="wrap"><button id="opener">Open</button>${toolbars.map(([id, inner]) => `<div class="document-list-head" id="${id}">${inner}</div>`).join('')}${markup}<div class="uim-modal" id="workspaceNavModal" hidden><div class="uim-modal-panel workspace-nav-panel">Navigation</div></div></main></div></div>${confirm}</body></html>`);
  await page.evaluate(() => {
    const viewport = new EventTarget();
    Object.assign(viewport, { height:812, offsetTop:0 });
    Object.defineProperty(window, 'visualViewport', { configurable:true, value:viewport });
    document.addEventListener('submit', event => { event.preventDefault(); window.offlineSubmit = { form:event.target.id, intent:event.submitter?.value }; });
  });
  await page.addScriptTag({ content:read('public/js/uim-confirm.js') });
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.addScriptTag({ content:read('public/js/pages/editor-tabs.js') });
  await page.addScriptTag({ content:read('public/js/pages/scroll-discovery.js') });
  for (const width of [320,375,390,430]) {
    await page.setViewportSize({ width, height:812 });
    await page.evaluate(() => { visualViewport.height = 812; visualViewport.offsetTop = 0; visualViewport.dispatchEvent(new Event('resize')); });
    for (const [id] of toolbars) {
      const align = await page.locator(`#${id}`).evaluate(node => {
        const count = node.querySelector('.list-count').getBoundingClientRect();
        const view = node.querySelector('.list-view-toggle').getBoundingClientRect();
        const extras = [...node.querySelectorAll('.document-list-tools>:not(.list-view-toggle)')].map(el => el.getBoundingClientRect());
        const firstTop = Math.min(view.top, ...extras.map(box => box.top));
        return {
          delta: Math.abs((count.top + count.bottom) / 2 - (view.top + view.bottom) / 2),
          viewRight: view.right, countRight: count.right,
          // Taller neighbours (sort label + select) may overhang the first line.
          firstRow: view.top - firstTop < 12,
          overflowX: document.documentElement.scrollWidth > window.innerWidth,
        };
      });
      assert.ok(align.delta < 2, `${width}/${id}: Grid/List centres on the count text (${align.delta.toFixed(2)}px)`);
      assert.ok(align.viewRight > align.countRight, `${width}/${id}: view toggle sits opposite the count`);
      assert.equal(align.firstRow, true, `${width}/${id}: toggle stays on the toolbar's first row`);
      assert.equal(align.overflowX, false, `${width}/${id}: toolbar does not overflow`);
    }
    for (const [id] of configs) {
      await page.evaluate(id => window.UIMModal.open(id, { trigger:document.querySelector('#opener') }), id);
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
      if (id !== 'requestOverview') {
        const more = page.locator(`#${id} [data-scroll-more]`);
        assert.equal(await more.isVisible(), true, `${width}/${id}: long content has scroll guidance`);
        const scrollId = await more.getAttribute('aria-controls');
        await more.click();
        await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
        assert.ok(await page.locator(`[id="${scrollId}"]`).evaluate(node => node.scrollTop > 0), `${id}: hint scrolls real content`);
      }
      const bounds = await page.locator(`#${id}`).evaluate(root => {
        const panel = root.querySelector('.uim-modal-panel');
        const box = panel.getBoundingClientRect();
        const body = root.querySelector('.uim-modal-body');
        const footer = root.querySelector('.uim-modal-foot').getBoundingClientRect();
        const activePanel = root.querySelector('[data-doc-panel]:not([hidden]), .folder-info-modal-content');
        const scrollHost = activePanel || body;
        const handle = root.querySelector('[data-uim-sheet-grabber]');
        const handleStyle = getComputedStyle(handle, '::before');
        return { bottom:box.bottom, top:box.top, height:box.height, left:box.left, right:box.right, image:getComputedStyle(panel).backgroundImage, scroll:getComputedStyle(scrollHost).overflowY, footerBottom:footer.bottom, footerTop:footer.top, locked:document.body.classList.contains('uim-locked'), form:root.querySelector('button[type=submit]')?.form?.id ?? null, bodyFits:body.scrollWidth <= body.clientWidth + 1, handleWidth:parseFloat(handleStyle.width), handleHeight:parseFloat(handleStyle.height), handleContent:handleStyle.content };
      });
      assert.ok(Math.abs(bounds.bottom - 812) < 2, `${width}/${id}: flush to screen bottom (${bounds.bottom})`);
       if (id === 'requestOverview') assert.ok(bounds.height < 730.8, `${width}/${id}: overview sheet is content-sized`);
       else assert.ok(Math.abs(bounds.height - 730.8) < 2, `${width}/${id}: fixed 90dvh sheet height (${bounds.height})`);
      assert.equal(bounds.image, 'none', 'no mobile corner graphics');
      assert.equal(bounds.handleContent, '""', 'decorative grabber is visible');
      assert.ok(Math.abs(bounds.handleWidth - 38) < 1 && Math.abs(bounds.handleHeight - 4) < 1, 'grabber dimensions');
      assert.ok(bounds.top >= 0 && bounds.left >= 0 && bounds.right <= width, `${id}: fits viewport`);
      assert.ok(bounds.footerBottom <= 812 && bounds.footerTop >= bounds.top, `${id}: actions visible without scrolling`);
      assert.equal(bounds.scroll, 'auto', `${width}/${id}: content viewport scrolls independently`);
      assert.equal(bounds.bodyFits, true);
      assert.equal(bounds.locked, true);
       if (id === 'requestOverview') {
         assert.equal(bounds.form, null, 'overview contains no submit form');
         assert.equal(await page.locator(`#${id} form, #${id} [role="tablist"], #${id} iframe`).count(), 0, 'overview is compact and read-only');
       } else {
         assert.equal(bounds.form, `${id}-form`, 'native form ownership retained');
       }
       if (id === 'docDetails') {
        const before = await page.locator(`#${id} .uim-modal-panel`).boundingBox();
        const tabs = page.locator(`#${id} [data-doc-tab]`);
        const firstName = 'details';
        const firstPanel = page.locator(`#${id} [data-doc-panel="${firstName}"]`);
        await firstPanel.evaluate(node => { node.scrollTop = 100; });
        const valueField = firstPanel.locator('input').first();
        if (await valueField.count()) await valueField.evaluate(node => { node.value = 'Preserved across tabs'; });
        for (let index = 1; index < await tabs.count(); index++) {
          await firstPanel.evaluate(node => { node.scrollTop = 100; });
          await tabs.nth(index).click();
          assert.notEqual(await firstPanel.getAttribute('hidden'), null);
          await tabs.nth(0).click();
          assert.equal(await firstPanel.evaluate(node => node.scrollTop), 0, `${id}: switching tabs resets content scroll`);
        }
        if (await valueField.count()) assert.equal(await valueField.inputValue(), 'Preserved across tabs', `${id}: form values survive tab switching`);
        const after = await page.locator(`#${id} .uim-modal-panel`).boundingBox();
        assert.ok(Math.abs(before.height - after.height) < 1 && Math.abs(before.y - after.y) < 1, `${id}: tab switch preserves sheet geometry`);
      }
      await page.evaluate(() => { visualViewport.height = 400; visualViewport.offsetTop = 56; visualViewport.dispatchEvent(new Event('resize')); });
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
      const keyboard = await page.locator(`#${id} .uim-modal-panel`).boundingBox();
      assert.ok(keyboard.y >= 56 && keyboard.y + keyboard.height <= 457, `${id}: fits constrained visual viewport (y=${keyboard.y}, height=${keyboard.height})`);
      await page.evaluate(() => { visualViewport.height = 812; visualViewport.offsetTop = 0; visualViewport.dispatchEvent(new Event('resize')); });
      await page.keyboard.press('Escape');
      assert.equal(await page.locator(`#${id}`).evaluate(node => node.hidden), true);
      assert.equal(await page.evaluate(() => document.activeElement.id), 'opener');
    }
  }
  await page.setViewportSize({ width:390, height:812 });
  await page.evaluate(() => window.UIMModal.open('docDetails', { trigger:document.querySelector('#opener') }));
  const pullTab = page.locator('#docDetails [data-uim-sheet-grabber]');
  assert.equal(await pullTab.count(), 1, 'mobile pull tab is an operable control');
  const pullBounds = await pullTab.boundingBox();
  await page.mouse.move(pullBounds.x + pullBounds.width / 2, pullBounds.y + pullBounds.height / 2);
  await page.mouse.down();
  await page.mouse.move(pullBounds.x + pullBounds.width / 2, pullBounds.y + pullBounds.height / 2 + 140, { steps:8 });
  await page.mouse.up();
  await page.waitForFunction(() => document.querySelector('#docDetails').hidden);
  assert.equal(await page.evaluate(() => document.activeElement.id), 'opener', 'pull dismissal restores focus');

  await page.evaluate(() => window.UIMModal.open('uploadModal', { trigger:document.querySelector('#opener') }));
  await page.locator('#uploadModal-name').fill('Offline edit');
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('#uimConfirmModal').evaluate(node => node.hidden), false, 'dirty dismissal asks before closing');
  const confirmHeight = await page.locator('#uimConfirmModal .uim-modal-panel').evaluate(node => node.getBoundingClientRect().height);
  assert.ok(confirmHeight < 730, 'short confirmation stays compact');
  assert.equal(await page.locator('#uploadModal').evaluate(node => node.hidden), false);
  await page.waitForFunction(() => document.activeElement.id === 'uimConfirmCancel');
  assert.equal(await page.evaluate(() => document.activeElement.id), 'uimConfirmCancel', 'safe default is keep editing');
  await page.locator('#uimConfirmCancel').click();
  assert.equal(await page.inputValue('#uploadModal-name'), 'Offline edit');
  await page.locator('#uploadModal .uim-modal-backdrop').click({ position:{ x:5, y:5 } });
  assert.equal(await page.locator('#uimConfirmModal').evaluate(node => node.hidden), false, 'dirty backdrop dismissal asks before closing');
  await page.locator('#uimConfirmCancel').click();
  assert.equal(await page.evaluate(() => document.activeElement.id), 'uploadModal-name', 'backdrop cancellation restores focus inside the form');
  await page.locator('#uploadModal button[type=submit]').click();
  assert.deepEqual(await page.evaluate(() => window.offlineSubmit), { form:'uploadModal-form', intent:'save' });
  await page.keyboard.press('Escape');
  await page.locator('#uimConfirmGo').click();
  await page.waitForFunction(() => document.querySelector('#uimConfirmModal').hidden);
  assert.equal(await page.locator('#uploadModal').evaluate(node => node.hidden), true);
  assert.equal(await page.evaluate(() => document.activeElement.id), 'opener');
  await page.setViewportSize({ width:1440, height:1000 });
  await page.evaluate(() => { visualViewport.height = 1000; visualViewport.offsetTop = 0; visualViewport.dispatchEvent(new Event('resize')); });
  await page.evaluate(() => window.UIMModal.open('councilRosterModal'));
  const desktop = await page.locator('#councilRosterModal .uim-modal-panel').boundingBox();
  assert.ok(Math.abs(desktop.y + desktop.height / 2 - 500) < 2, 'desktop remains centered');
  assert.equal(requests, 0);
   console.log('PASS: mobile sheet layouts at 320/375/390/430, four result-toolbar shapes, content-sized read-only request overview, document-tab switching/scroll reset/form retention, keyboard-shaped viewport, sticky actions, dismissal/focus and desktop centering; zero app/DB/HTTP.');
} finally { await browser.close(); }
