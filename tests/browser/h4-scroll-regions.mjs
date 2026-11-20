// Bounded page regions, real production styles/runtime; zero app/DB/network.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g,'0');
const styles = ['ui','documents-workspace-v2','workspace-reference','mobile-bottom-sheets','scroll-discovery'].map(n => read(`public/css/${n}.css`)).join('\n');
const browser = await chromium.launch({headless:true});
try {
  const context = await browser.newContext({viewport:{width:1440,height:900},reducedMotion:'reduce'});
  const page = await context.newPage();
  let network = 0;
  await page.route('**/*', route => { network++; return route.abort(); });
  const content = '<p>Additional authorized content</p>'.repeat(60);
  await page.setContent(`<html lang="en" data-uim-shell="workspace"><head><title>Scroll regions</title><style>${legacy}${styles}</style></head><body><main><h1>Region fixture</h1><section class="folder-workspace" id="files" data-scroll-discovery data-scroll-reserves-space data-scroll-label="More files below"><aside class="folder-locations">Locations</aside><div class="folder-main" data-scroll-region>${content}</div></section><section id="preview" class="cr-preview" data-scroll-discovery data-scroll-label="More preview below"><div class="cr-preview-scroll" data-scroll-region><div style="height:1200px">Preview content</div></div></section><div data-info-popover><button data-info-trigger aria-controls="guidance" aria-label="Workload help" aria-expanded="false">Help</button><div id="guidance" class="ui-info-panel" data-info-panel data-scroll-discovery data-scroll-reserves-space data-scroll-label="More guidance below" hidden tabindex="-1"><div class="ui-info-scroll-content" data-scroll-region>${content}</div></div></div><section id="ordinary">${content}</section></main></body></html>`);
  await page.addScriptTag({content:read('public/js/pages/scroll-discovery.js')});
  await page.addScriptTag({content:read('public/js/pages/info-popover.js')});
  const settle = () => page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
  await settle();
  const filesGeometry = await page.locator('#files').evaluate(root => {
    const viewport = root.querySelector('[data-scroll-region]').getBoundingClientRect();
    const rail = root.querySelector('.ui-scroll-discovery').getBoundingClientRect();
    return {viewportBottom:viewport.bottom,railTop:rail.top,railBottom:rail.bottom,bottom:root.getBoundingClientRect().bottom};
  });
  assert.ok(filesGeometry.railTop >= filesGeometry.viewportBottom - 1,'Files cue occupies a separate row');
  assert.ok(filesGeometry.railBottom <= filesGeometry.bottom + 1,'Files cue stays inside its bounded workspace');
  for (const id of ['files','preview']) {
    const hint = page.locator(`#${id}>.ui-scroll-discovery button`);
    assert.equal(await hint.isVisible(),true,`${id}: independently scrolling content gets a cue`);
    const target = await hint.getAttribute('aria-controls');
    await hint.click();
    await settle();
    assert.ok(await page.locator(`#${target}`).evaluate(el => el.scrollTop > 0));
    await page.locator(`#${target}`).evaluate(el => { el.scrollTop = el.scrollHeight; });
    await settle();
    assert.equal(await hint.isVisible(),false,'bottom hides only the indicator');
  }
  await page.getByRole('button',{name:'Workload help'}).click();
  await settle();
  assert.equal(await page.locator('#guidance [data-scroll-more]').isVisible(),true,'opening long dashboard help initializes bounded guidance');
  const axe = await new AxeBuilder({page}).include('.ui-scroll-discovery').withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();
  assert.deepEqual(axe.violations.map(v => v.id),[]);
  await page.keyboard.press('Escape');
  await page.setViewportSize({width:390,height:812});
  await settle();
  assert.equal(await page.locator('#files [data-scroll-more]').isVisible(),false,'mobile Files is ordinary page flow');
  assert.equal(await page.locator('#ordinary [data-scroll-more]').count(),0);
  await page.locator('#preview [data-scroll-region]>div').evaluate(el => { el.style.height='1px'; });
  await page.waitForFunction(() => document.querySelector('#preview [data-scroll-more]').hidden);
  assert.equal(await page.locator('#preview [data-scroll-more]').isVisible(),false,'fitting content removes cue');
  await page.locator('#preview [data-scroll-region]').evaluate(el => { el.style.height='140px'; el.firstElementChild.style.height='170px'; });
  await page.waitForFunction(() => !document.querySelector('#preview [data-scroll-more]').hidden);
  await settle();
  assert.equal(await page.locator('#preview [data-scroll-more]').isVisible(),true,'30px natural overflow is not confused with a non-shrinking sibling rail');
  await page.locator('#preview [data-scroll-region]').evaluate(el => { el.firstElementChild.style.height='160px'; });
  await page.waitForFunction(() => document.querySelector('#preview [data-scroll-more]').hidden);
  await page.emulateMedia({reducedMotion:'no-preference'});
  await page.evaluate(() => { UIMScrollDiscovery.destroy(document.querySelector('#preview')); document.querySelector('#preview [data-scroll-region]>div').style.height='1200px'; UIMScrollDiscovery.init(document.querySelector('#preview')); });
  await settle();
  const animation = await page.locator('#preview [data-scroll-more] svg').evaluate(el => ({name:getComputedStyle(el).animationName,repeat:getComputedStyle(el).animationIterationCount}));
  assert.equal(animation.name,'uim-scroll-hint');
  assert.equal(animation.repeat,'1');
  assert.equal(network,0);
  console.log('PASS H4 placement: desktop Files/mobile page-flow exclusion, workflow preview, bounded dashboard help, bottom/fit/dynamic states, finite motion and scoped axe; zero network');
} finally {await browser.close();}
