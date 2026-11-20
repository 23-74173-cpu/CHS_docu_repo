import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { chromium } from 'playwright';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
const __dirname = dirname(fileURLToPath(import.meta.url));
const projectRoot = resolve(__dirname, '../..');
const read = path => readFileSync(resolve(projectRoot, path), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const sheetCss = existsSync(resolve(projectRoot, 'public/css/mobile-bottom-sheets.css')) ? read('public/css/mobile-bottom-sheets.css') : '';
const styles = ['ui','v26','sidebar','selected-reworks','documents-workspace-v2','workspace-reference','modal-reference'].map(name => read(`public/css/${name}.css`)).join('\n') + sheetCss;

const kicker = '<p class="modal-reference-kicker">Member request</p>';
const title = '<h2 class="uim-modal-title" id="reqModal-1-title">Very long request title that could potentially overlap the close button if not properly reserved space in the header area</h2>';
const status = '<x-ui.status-badge status="pending_review">Pending Review</x-ui.status-badge>';
const headingIcon = '<span class="modal-heading-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/></svg></span>';
const closeBtn = '<button type="button" class="uim-modal-close" data-close-modal aria-label="Close request details"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg></button>';

const primaryTabs = `
  <nav class="document-modal-tabs" role="tablist" aria-label="Request details">
    <button type="button" role="tab" data-doc-tab="details" aria-selected="true" aria-controls="reqModal-1-details" tabindex="0">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/></svg>
      <span>Details</span>
    </button>
    <button type="button" role="tab" data-doc-tab="attachments" aria-selected="false" aria-controls="reqModal-1-attachments" tabindex="-1">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
      <span>Attachments</span>
    </button>
    <button type="button" role="tab" data-doc-tab="activity" aria-selected="false" aria-controls="reqModal-1-activity" tabindex="-1">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      <span>Activity</span>
    </button>
  </nav>`;

const attachmentTabs = `
  <div class="cr-file-tabs" role="tablist" aria-label="Supporting documents">
    <button type="button" role="tab" data-request-file-tab aria-selected="true" aria-controls="reqModal-1-file-0" tabindex="0">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <span>proposal_v3.pdf</span>
    </button>
    <button type="button" role="tab" data-request-file-tab aria-selected="false" aria-controls="reqModal-1-file-1" tabindex="-1">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <span>supporting_evidence_document_final_version.docx</span>
    </button>
    <button type="button" role="tab" data-request-file-tab aria-selected="false" aria-controls="reqModal-1-file-2" tabindex="-1">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <span>budget_breakdown_q4.xlsx</span>
    </button>
    <button type="button" role="tab" data-request-file-tab aria-selected="false" aria-controls="reqModal-1-file-3" tabindex="-1">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <span>meeting_notes.txt</span>
    </button>
    <button type="button" role="tab" data-request-file-tab aria-selected="false" aria-controls="reqModal-1-file-4" tabindex="-1">
      <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <span>appendix_a.pdf</span>
    </button>
  </div>`;

const modalMarkup = `
<div class="uim-modal" id="reqModal-1" role="dialog" aria-modal="true" aria-labelledby="reqModal-1-title" hidden>
  <div class="uim-modal-backdrop" data-close-modal></div>
  <div class="uim-modal-panel uim-modal-size-large request-detail-modal">
    <header class="uim-modal-head">
      <div class="modal-reference-heading">
        ${headingIcon}
        <div>
          ${kicker}
          ${title}
          ${status}
        </div>
      </div>
      ${closeBtn}
    </header>
    <div class="uim-modal-body document-modal-body">
      <div class="request-detail-tabs" data-doc-tabs>
        ${primaryTabs}
        ${attachmentTabs}
        <div id="reqModal-1-details" role="tabpanel" data-doc-panel="details" tabindex="0">Details content</div>
        <div id="reqModal-1-attachments" role="tabpanel" data-doc-panel="attachments" tabindex="0" hidden>Attachments content</div>
        <div id="reqModal-1-activity" role="tabpanel" data-doc-panel="activity" tabindex="0" hidden>Activity content</div>
      </div>
    </div>
  </div>
</div>`;

const html = `<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head>
<body><div class="layout"><aside class="sidebar"></aside><div class="main"><header class="topbar-main">Toolbar</header><main class="wrap">
${modalMarkup}
</main></div></div></body></html>`;

const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  await page.route('**/*', route => route.abort());
  await page.setContent(html);
  await page.evaluate(() => {
    const viewport = new EventTarget();
    Object.assign(viewport, { height:812, offsetTop:0 });
    Object.defineProperty(window, 'visualViewport', { configurable:true, value:viewport });
    document.addEventListener('submit', event => event.preventDefault());
  });
  await page.addScriptTag({ content:read('public/js/uim-confirm.js') });
  await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
  await page.addScriptTag({ content:read('public/js/pages/editor-tabs.js') });

  for (const width of [320,375,390,430,768,1280]) {
    await page.setViewportSize({ width, height:812 });
    await page.evaluate(() => { visualViewport.height = 812; visualViewport.offsetTop = 0; visualViewport.dispatchEvent(new Event('resize')); });
    if (width <= 639) {
      await page.evaluate(() => document.getElementById('reqModal-1').setAttribute('data-mobile-sheet',''));
    } else {
      await page.evaluate(() => document.getElementById('reqModal-1').removeAttribute('data-mobile-sheet'));
    }
    await page.evaluate(() => window.UIMModal.open('reqModal-1'));
    await page.waitForTimeout(200);

    console.log(`\n=== Width ${width}px ===`);
    
    const closeRect = await page.locator('#reqModal-1 .uim-modal-close').evaluate(el => {
      const r = el.getBoundingClientRect();
      const header = el.closest('.uim-modal-head');
      const hr = header?.getBoundingClientRect();
      return { 
        width: r.width, height: r.height, 
        top: r.top, right: r.right, 
        headerTop: hr?.top, headerRight: hr?.right, headerHeight: hr?.height,
        headerWidth: hr?.width
      };
    });
    const topFromHeaderTop = closeRect.top - closeRect.headerTop;
    const rightFromHeaderRight = closeRect.headerRight - closeRect.right;
    console.log(`Close: size ${closeRect.width.toFixed(0)}x${closeRect.height.toFixed(0)} | top offset ${topFromHeaderTop.toFixed(0)}px (want ~16) | right offset ${rightFromHeaderRight.toFixed(0)}px (want ~16)`);
    assert.ok(closeRect.width >= 44 && closeRect.height >= 44, `Close target >=44px: ${closeRect.width}x${closeRect.height}`);
    assert.ok(topFromHeaderTop >= 14 && topFromHeaderTop <= 18, `Close top offset 14-18px: ${topFromHeaderTop}`);
    assert.ok(rightFromHeaderRight >= 14 && rightFromHeaderRight <= 18, `Close right offset 14-18px: ${rightFromHeaderRight}`);

    const headingRect = await page.locator('#reqModal-1 .modal-reference-heading').evaluate(el => el.getBoundingClientRect());
    const headingRight = headingRect.right;
    const closeLeft = closeRect.right - closeRect.width;
    const gap = closeLeft - headingRight;
    console.log(`Heading right: ${headingRight.toFixed(0)}, Close left: ${closeLeft.toFixed(0)}, gap: ${gap.toFixed(0)}px`);
    assert.ok(gap >= -8, `Heading should not excessively overlap close button (gap ${gap.toFixed(0)}px)`);

    const tabsContainer = page.locator('#reqModal-1 .document-modal-tabs');
    const tabsCount = await tabsContainer.locator('button[role="tab"]').count();
    const tabs = [];
    for (let i = 0; i < tabsCount; i++) {
      const tab = tabsContainer.locator('button[role="tab"]').nth(i);
      const rect = await tab.evaluate(el => el.getBoundingClientRect());
      const iconRect = await tab.locator('.icon').evaluate(el => el.getBoundingClientRect()).catch(()=>null);
      const labelRect = await tab.locator('span').evaluate(el => el.getBoundingClientRect()).catch(()=>null);
      tabs.push({ index:i, rect, iconRect, labelRect });
    }
    console.log(`Primary tabs (${tabsCount}):`);
    tabs.forEach(t => {
      const iconAbove = t.iconRect && t.labelRect ? (t.iconRect.bottom <= t.labelRect.top + 2) : false;
      console.log(`  Tab ${t.index}: ${t.rect.width.toFixed(0)}x${t.rect.height.toFixed(0)} at ${t.rect.x.toFixed(0)},${t.rect.y.toFixed(0)} | iconAboveLabel: ${iconAbove}`);
    });
    const containerRect = await tabsContainer.evaluate(el => el.getBoundingClientRect());
    const maxTabRight = Math.max(...tabs.map(t => t.rect.right));
    const overflow = maxTabRight > containerRect.right + 2;
    console.log(`Container width: ${containerRect.width.toFixed(0)} | Max tab right: ${maxTabRight.toFixed(0)} | Overflow: ${overflow}`);
    assert.ok(!overflow, `Primary tabs should not overflow container at ${width}px`);
    if (width <= 639) {
      tabs.forEach(t => {
        if (t.iconRect && t.labelRect) {
          assert.ok(t.iconRect.bottom <= t.labelRect.top + 2, `Tab ${t.index}: icon above label at ${width}px`);
        }
      });
    }

    const maskImage = await tabsContainer.evaluate(el => window.getComputedStyle(el).maskImage);
    console.log(`Primary tabs mask-image: ${maskImage}`);
    assert.ok(maskImage === 'none' || maskImage === '', `Primary tabs should not have mask/fade: ${maskImage}`);

    const attachContainer = page.locator('#reqModal-1 .cr-file-tabs');
    const attachTabsCount = await attachContainer.locator('button[role="tab"]').count();
    const attachContainerRect = await attachContainer.evaluate(el => el.getBoundingClientRect());
    const attachMaxTabRight = await attachContainer.evaluate(el => {
      const tabs = [...el.querySelectorAll('button[role="tab"]')];
      return Math.max(...tabs.map(t => t.getBoundingClientRect().right));
    });
    const attachOverflow = attachMaxTabRight > attachContainerRect.right + 2;
    console.log(`Attach tabs: ${attachTabsCount}, container width ${attachContainerRect.width.toFixed(0)}, max tab right ${attachMaxTabRight.toFixed(0)}, overflows: ${attachOverflow}`);
    assert.ok(attachOverflow, `Attachment tabs should overflow and be horizontally scrollable at ${width}px`);

    const hasBefore = await attachContainer.evaluate(el => {
      const style = window.getComputedStyle(el, '::before');
      return style.content === '""' && style.width === '28px' && style.position === 'absolute';
    });
    const hasAfter = await attachContainer.evaluate(el => {
      const style = window.getComputedStyle(el, '::after');
      return style.content === '""' && style.width === '28px' && style.position === 'absolute';
    });
    console.log(`Attach edge fades: ::before ${hasBefore}, ::after ${hasAfter}`);
    assert.ok(hasBefore && hasAfter, `Attachment tabs should have visible ::before and ::after edge fades at ${width}px`);

    const attachMaskImage = await attachContainer.evaluate(el => window.getComputedStyle(el).maskImage);
    console.log(`Attach tabs mask-image: ${attachMaskImage}`);
    assert.ok(attachMaskImage === 'none' || attachMaskImage === '', `Attachment tabs should not have mask/fade: ${attachMaskImage}`);

    await page.evaluate(() => window.UIMModal.close('reqModal-1'));
    await page.waitForTimeout(100);
  }
  
  console.log('\n✅ ALL GEOMETRY CHECKS PASSED at 320, 375, 390, 430, 768, 1280');
} finally {
  await browser.close();
}