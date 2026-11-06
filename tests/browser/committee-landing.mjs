// Exercise the production committee renderer and landing stylesheet with
// synthetic published data. No app server, database or request endpoints.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = file => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
const landing = read('resources/views/uim-alternative.blade.php');
const css = read('public/css/landing-reference.css');
const inlineStart = landing.indexOf('/* TODO: confirm web-font license */');
const inlineCss = landing.slice(inlineStart, landing.indexOf('</style>', inlineStart));
const start = landing.indexOf('function renderCommitteeArticle(');
const end = landing.indexOf('\nfunction renderMainPanels()', start);
assert.ok(start >= 0 && end > start, 'production committee renderer is available');
const renderer = landing.slice(start, end);

const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.route('**/*', route => route.abort());
  await page.setContent(`<style>${read('public/css/ui.css')}\n${inlineCss}\n${css}</style><div id="mainPanels"></div>`);
  await page.addScriptTag({ content: `
    const IS_AUTHENTICATED = false;
    const FORM_DEFS = { funds: { title: 'Request Funds or Submit Financial Supporting Documents', note: 'Sent directly to all CFIM members.' } };
    function esc(value) { return String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char])); }
    function photoOrInitial(person, className) { return '<span class="portrait-frame '+className+'" aria-hidden="true"><span class="portrait-fallback">'+esc(String(person.name || 'U').slice(0, 1))+'</span></span>'; }
    function formLabel(form) { return form === 'funds' ? 'Fund requests' : 'Info only'; }
    function internalRequestTarget(id) { return '/member/requests/create?committee='+encodeURIComponent(id); }
    ${renderer}
    const committee = {
      id: 'cfim', abbr: 'CFIM', name: 'Committee on Financial Integrity and Management',
      blurb: 'Fund requests and financial support documents.', logo: '/assets/logos/cfim.webp', form: 'funds',
      head: { name: 'Panganiban, Reychelle Claire, Sobrevilla', position: 'CFIM Head', contact_id: 'head-17' },
      members: [
        { name: 'De Ocampo, Alliah Jeanne, Espiritu', position: 'Finance Officer', rank: 1, contact_id: 'member-18' },
        { name: 'Sanchez, Riane Myles, Vivas', position: 'Deputy Finance Officer', rank: 2, contact_id: 'member-19' },
        { name: 'Binauhan, Lhenjamin, Pangindian', position: 'Auditor', rank: 3, contact_id: 'member-20' },
        { name: '<img src=x onerror=alert(1)>', position: 'CFIM Member', rank: 4, contact_id: 'member-21' },
        { name: 'Macalalad, Sairylle, Pedraza', position: 'CFIM Member', rank: 5, contact_id: 'member-22' },
        { name: 'Banaag, Precious, Macalindong', position: 'CFIM Member', rank: 6, contact_id: 'member-23' }
      ]
    };
    document.getElementById('mainPanels').appendChild(renderCommitteeArticle(committee, 0, true));
  ` });

  const article = page.locator('#committee-cfim');
  assert.equal(await article.locator('.committee-overview').count(), 1);
  assert.equal(await article.locator('.comm-head-card').count(), 1);
  assert.equal(await article.locator('.committee-head-badge').innerText(), 'Committee Head');
  assert.equal(await article.locator('.comm-roster .member-card').count(), 6, 'entire member roster is visible');
  assert.equal(await article.locator('details,summary,.committee-preview').count(), 0, 'no hidden roster disclosure or duplicate preview');
  assert.equal(await article.locator('.committee-request-strip a[href="/member/requests/create?committee=cfim"]').count(), 1);
  assert.deepEqual((await article.locator('[data-contact]').evaluateAll(nodes => nodes.map(node => node.dataset.recipientId))).sort(),
    ['head-17', 'member-18', 'member-19', 'member-20', 'member-21', 'member-22', 'member-23'].sort());
  assert.equal(await article.locator('.member-card img').count(), 0, 'untrusted member names remain text, never markup');
  assert.equal(await article.locator('.member-card .mn').filter({ hasText: '<img src=x onerror=alert(1)>' }).count(), 1);

  for (const width of [1440, 1024, 768, 390, 320]) {
    await page.setViewportSize({ width, height: 1100 });
    await page.waitForTimeout(80);
    const layout = await page.evaluate(() => {
      const article = document.querySelector('.committee-panel');
      const roster = article.querySelector('.comm-roster');
      const panel = article.getBoundingClientRect();
      return {
        left: panel.left, right: panel.right,
        columns: getComputedStyle(roster).gridTemplateColumns.split(' ').length,
        scrollWidth: document.documentElement.scrollWidth,
        viewportWidth: innerWidth,
        memberWidths: Array.from(roster.children, card => Math.round(card.getBoundingClientRect().width)),
        requestVisible: article.querySelector('.committee-request-strip').getBoundingClientRect().height > 0,
      };
    });
    assert.ok(layout.left >= 0 && layout.right <= width, `${width}px: panel stays within viewport`);
    assert.equal(layout.scrollWidth <= layout.viewportWidth, true, `${width}px: no horizontal page overflow`);
    assert.equal(layout.columns, width > 1100 ? 3 : width > 900 ? 3 : width > 599 ? 2 : 1);
    assert.ok(layout.memberWidths.every(cardWidth => cardWidth > 0));
    assert.equal(layout.requestVisible, true, 'existing request action remains visible');
    await page.screenshot({ path: `/tmp/opencode/committee-landing-${width}.png` });
    if (width === 1440 || width === 320) {
      await page.emulateMedia({ reducedMotion: 'reduce' });
      const durations = await article.locator('.member-card').first().evaluate(node => getComputedStyle(node).transitionDuration.split(',').map(value => parseFloat(value) * (value.includes('ms') ? 0.001 : 1)));
      assert.ok(durations.every(duration => duration <= 0.1), 'reduced motion keeps only short color transitions');
      await page.screenshot({ path: `/tmp/opencode/committee-landing-${width}-reduced.png` });
      await page.emulateMedia({ reducedMotion: 'no-preference' });
    }
  }
  await page.emulateMedia({ reducedMotion: 'reduce' });
  assert.deepEqual(errors, []);
  console.log('PASS: six visible members, dynamic contact IDs, escaped identities and request link; 1440/1024/768/390/320px responsive layouts; no JavaScript errors/network.');
} finally {
  await browser.close();
}
