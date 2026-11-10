// Documents grid cards (11 November): real Files-shell stylesheet stack and a fixture
// mirroring folder-card / _card / file-icon / status-badge markup. Zero app/HTTP/DB.
// Not authenticated-portal acceptance.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
import { documentsShell, documentsPage } from './lib/documents-grid-fixture.mjs';

const card = readFileSync(new URL('../../resources/views/components/documents/folder-card.blade.php', import.meta.url), 'utf8');
assert.match(card, /\$folder->isShared\(\) \? ' docs-card--shared'/, 'Council Shared folders are marked from the model');
assert.match(card, /CommitteeRegistry::isDemo\(\$folder->committee_key\) \? ' docs-card--demo'/, 'demo slots are marked from the registry');
assert.match(card, /auth\(\)->user\(\)->can\('manage', \$folder\)/, 'folder move permission unchanged');

const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(documentsShell(documentsPage()));
  const settle = () => page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
  for (const width of [320, 375, 390, 430, 768, 1280]) {
    await page.setViewportSize({ width, height:900 });
    await settle();
    const m = await page.evaluate(() => {
      const box = el => el.getBoundingClientRect();
      const tile = el => getComputedStyle(el.querySelector('.docs-file-icon')).backgroundColor;
      const overlaps = (a, b) => !(a.right <= b.left || b.right <= a.left || a.bottom <= b.top || b.bottom <= a.top);
      const cards = [...document.querySelectorAll('.docs-card')];
      return {
        overflowX: document.documentElement.scrollWidth > innerWidth,
        nameHitsMenu: cards.some(c => overlaps(box(c.querySelector('.docs-card-name')), box(c.querySelector('.document-item-menu>summary')))),
        escapes: cards.some(c => { const r = box(c); return [...c.querySelectorAll('.docs-card-name,.docs-folder-meta,.docs-card-badges')].some(n => { const b = box(n); return b.left < r.left - 1 || b.right > r.right + 1; }); }),
        demoMeta: (() => { const n = document.querySelector('.docs-card--demo .docs-folder-meta'); return { text:n.innerText, clipped:n.scrollWidth > n.clientWidth + 1 || getComputedStyle(n.firstElementChild).textOverflow === 'ellipsis' }; })(),
        demoBorder: getComputedStyle(document.querySelector('.docs-card--demo')).borderTopStyle,
        folderTiles: [...document.querySelectorAll('.docs-card--folder')].map(tile),
        fileTiles: [...document.querySelectorAll('.docs-card--file')].map(tile),
        fileHeights: [...document.querySelectorAll('.docs-card--file')].map(c => Math.round(box(c).height)),
        rowHeights: Object.values([...document.querySelectorAll('.docs-card--file')].reduce((rows, c) => { const r = box(c); (rows[Math.round(r.top)] ||= []).push(Math.round(r.height)); return rows; }, {})),
        badgesVisible: [...document.querySelectorAll('.docs-card--file .status-badge')].every(b => b.offsetParent && box(b).width > 0),
        menuSize: (() => { const s = box(document.querySelector('.docs-card--file .document-item-menu>summary')); return [Math.round(s.width), Math.round(s.height)]; })(),
        nameColor: getComputedStyle(document.querySelector('.docs-card--folder .docs-card-name')).color,
      };
    });
    assert.equal(m.overflowX, false, `${width}: no horizontal overflow`);
    assert.equal(m.nameHitsMenu, false, `${width}: names never run under the actions menu`);
    assert.equal(m.escapes, false, `${width}: card text stays inside its card`);
    assert.match(m.demoMeta.text, /DEMO \/ UNVERIFIED/, `${width}: demo label rendered`);
    assert.equal(m.demoMeta.clipped, false, `${width}: demo label never truncated`);
    assert.equal(m.demoBorder, 'dashed', `${width}: demo slot visually distinct`);
    assert.equal(new Set(m.folderTiles).size, 3, `${width}: committee, Council Shared and demo folders are distinguishable (${m.folderTiles})`);
    assert.equal(new Set(m.fileTiles).size, 4, `${width}: pdf/docx/xlsx/png type tiles differ (${m.fileTiles})`);
    assert.equal(m.badgesVisible, true, `${width}: every status badge visible`);
    assert.equal(m.nameColor, 'rgb(23, 33, 29)', `${width}: names use charcoal text`);
    if (width < 640) assert.ok(m.fileHeights.every(h => h <= 150), `${width}: compact mobile file rows, below the old 190px floor (${m.fileHeights})`);
    else assert.ok(m.rowHeights.every(row => new Set(row).size === 1), `${width}: file cards in each row share one height (${JSON.stringify(m.rowHeights)})`);
    assert.ok(m.menuSize[0] >= 24 && m.menuSize[1] >= 24, `${width}: actions control reachable (${m.menuSize})`);
  }
  assert.equal(requests, 0);
  console.log('PASS: Documents cards at 320/375/390/430/768/1280 — no overflow or menu collisions, demo label always visible and dashed, distinct folder kinds and file types, all status badges shown, compact mobile rows, equal-height desktop rows; zero app/DB/HTTP.');
} finally { await browser.close(); }
