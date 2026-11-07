// Exercise the production leadership renderer and landing stylesheet with
// synthetic public data and committed public images. No app server or database.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = file => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
const landing = read('resources/views/uim-alternative.blade.php');
const css = landing.slice(landing.indexOf('/* TODO: confirm web-font license */'), landing.indexOf('</style>', landing.indexOf('/* TODO: confirm web-font license */')));
const leadershipStart = landing.indexOf('/* Leadership: one featured adviser, then higher executives. */');
const leadershipEnd = landing.indexOf('/* Request rows', leadershipStart);
assert.ok(leadershipStart >= 0 && leadershipEnd > leadershipStart, 'production leadership renderer exists');
const leadershipRenderer = landing.slice(leadershipStart, leadershipEnd);

const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  const assets = new Set(['committee-canvas.svg', 'committee-portrait-frame.svg', 'people/balboa.webp', 'people/pepino.webp', 'people/villacrusis.webp', 'people/falces.webp']);
  await page.route('**/*', route => {
    const url = new URL(route.request().url());
    const asset = url.pathname.replace(/^\/assets\//, '');
    if (url.origin === 'http://landing.test' && assets.has(asset)) {
      return route.fulfill({ body: readFileSync(new URL(`../../public/assets/${asset}`, import.meta.url)), contentType: asset.endsWith('.svg') ? 'image/svg+xml' : 'image/webp' });
    }
    return route.abort();
  });
  await page.setContent(`<base href="http://landing.test/"><style>${read('public/css/ui.css')}\n${css}\n${read('public/css/landing-reference.css')}</style>
    <section id="leadership"><div class="wrap">
      <div class="section-head"><div><p class="kicker">Leadership</p><h2>Advisers and<br>Higher Executives</h2></div><p class="standfirst">The advisers and higher executives of CHS SC · UIM provide guidance, leadership, and overall direction for the council.</p></div>
      <div class="leader-grid"><div class="adviser" id="adviserBlock"></div><ul class="exec-list" id="execList"></ul></div>
    </div></section>`);
  await page.addScriptTag({ content: `
    const DATA = { leaders: [
      { name: 'Mr. Marvin Paul B. Balboa', role: 'Adviser', contact_id: 'leader-adviser', photo: 'balboa' },
      { name: 'Pepino, Carl Steven, Tengco', role: 'President', contact_id: 'leader-president', photo: 'pepino' },
      { name: 'Villacruz, JC Zylene, Castillo', role: 'VP Internal Affairs', contact_id: 'leader-internal', photo: 'villacrusis' },
      { name: 'Falces, Robbie Andrei, Del Valle', role: 'VP External Affairs', contact_id: 'leader-external', photo: 'falces' }
    ] };
    function esc(value) { return String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch])); }
    function photoFrame(person, cls) { return '<span class="portrait-frame '+cls+'"><img src="/assets/people/'+esc(person.photo)+'.webp" alt="'+esc(person.name)+'" width="600" height="800"></span>'; }
    ${leadershipRenderer}
  ` });
  await page.evaluate(() => Promise.all(Array.from(document.images, image => image.decode())));

  assert.equal(await page.locator('#adviserBlock .leader-card--adviser').count(), 1);
  assert.equal(await page.locator('#execList .leader-card--executive').count(), 3);
  assert.equal(await page.locator('.leader-role').count(), 4);
  assert.deepEqual(await page.locator('[data-contact]').evaluateAll(nodes => nodes.map(node => node.dataset.recipientId)),
    ['leader-adviser', 'leader-president', 'leader-internal', 'leader-external']);
  assert.equal(await page.locator('[data-contact][aria-label]').count(), 4, 'contact controls retain explicit identity names');

  for (const width of [1440, 1024, 768, 390, 320]) {
    await page.setViewportSize({ width, height: 1000 });
    await page.evaluate(() => Promise.all(document.getAnimations().filter(animation => animation.effect?.getTiming().iterations !== Infinity).map(animation => animation.finished.catch(() => {}))));
    const metrics = await page.evaluate(() => {
      const adviser = document.querySelector('.leader-card--adviser').getBoundingClientRect();
      const executives = Array.from(document.querySelectorAll('.leader-card--executive'), node => node.getBoundingClientRect());
      return {
        overflow: document.documentElement.scrollWidth > innerWidth,
        adviser: { left: adviser.left, right: adviser.right, width: adviser.width, height: adviser.height },
        executiveBounds: executives.map(rect => ({ left: rect.left, right: rect.right, width: rect.width, height: rect.height })),
        columns: getComputedStyle(document.querySelector('.leader-grid')).gridTemplateColumns.split(' ').length,
        canvas: getComputedStyle(document.querySelector('#leadership')).backgroundImage,
        frames: Array.from(document.querySelectorAll('.leader-card'), card => getComputedStyle(card, '::before').backgroundImage),
        contactsInFlow: Array.from(document.querySelectorAll('.leader-contact'), node => getComputedStyle(node).position === 'static'),
        rolesClear: Array.from(document.querySelectorAll('.leader-meta'), meta => meta.querySelector('.leader-role').getBoundingClientRect().bottom <= meta.querySelector('.leader-contact').getBoundingClientRect().top + 1),
        targets: Array.from(document.querySelectorAll('.leader-contact'), node => {
          const rect = node.getBoundingClientRect();
          return { width: rect.width, height: rect.height };
        }),
      };
    });
    assert.equal(metrics.overflow, false, `${width}px: no horizontal overflow`);
    assert.ok(metrics.canvas.includes('committee-canvas.svg'), `${width}px: illustrated section canvas`);
    assert.ok(metrics.frames.every(frame => frame.includes('committee-portrait-frame.svg')), `${width}px: foliage and wave frames on every leader card`);
    assert.ok(metrics.contactsInFlow.every(Boolean), `${width}px: contacts do not inherit absolute legacy positioning`);
    assert.ok(metrics.rolesClear.every(Boolean), `${width}px: Contact never obscures the published role`);
    assert.ok(metrics.adviser.left >= 0 && metrics.adviser.right <= width, `${width}px: featured adviser stays in bounds`);
    assert.ok(metrics.executiveBounds.every(card => card.left >= 0 && card.right <= width && card.width > 0), `${width}px: every executive card stays in bounds`);
    assert.ok(metrics.targets.every(target => target.width >= 44 && target.height >= 44), `${width}px: contact buttons remain touch-sized`);
    if (width >= 1100) assert.ok(metrics.adviser.width > metrics.executiveBounds[0].width, 'desktop adviser card is visually featured');
    if (width <= 639) assert.equal(metrics.columns, 1, `${width}px: leadership cards stack for mobile`);
    if (width === 1440 || width === 390) await page.screenshot({ path: `/tmp/opencode/leadership-landing-${width}.png`, fullPage: true });
  }
  assert.deepEqual(errors, []);
  console.log('PASS: featured adviser, three role/contact executive cards, shared illustrated canvas/frames, 1440/1024/768/390/320px layout; committed local images only, no live network or JS errors.');
} finally {
  await browser.close();
}
