// Member account card footer: authored portal styles and markup mirroring
// admin/members.blade.php + member-assignment-list (part="card"). Zero app/HTTP/DB.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

const view = read('resources/views/admin/members.blade.php');
assert.match(view, /<x-member-assignment-list part="card" :assignments="\$assignments"/, 'cards use the card variant');
assert.match(view, /<x-member-assignment-list :assignments="\$assignments" :committee-abbr="\$committeeAbbr" :leadership-positions="\$leadershipPositions" part="committees"|<x-member-assignment-list :assignments/, 'table usages unchanged');
const list = read('resources/views/components/member-assignment-list.blade.php');
assert.match(list, /@if\(\$part === 'card'\)[\s\S]*\$committeeAbbr\[\$assignment->committee_key\] \?\? \$assignment->committee_key[\s\S]*\{\{ \$assignment->position \}\}[\s\S]*@continue/, 'committee and role come from the assignment, not hardcoded');
assert.match(list, /\$assignments->take\(3\)/, 'three-visible limit and "more" disclosure kept');

const base = read('resources/views/layouts/base.blade.php').replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
const legacy = [...base.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n').replace(/\{\{[\s\S]*?\}\}/g, '0');
const styles = ['ui', 'v26', 'sidebar', 'selected-reworks', 'workspace-reference', 'modal-reference', 'mobile-bottom-sheets'].map(n => read(`public/css/${n}.css`)).join('\n');
const assignment = (committee, role, tone) => `<span class="member-assignment member-assignment--card"><strong class="member-assignment-committee">${committee}<span class="member-assignment-sep" aria-hidden="true">&nbsp;·</span></strong><span class="member-assignment-role"><span class="member-assignment-badge ${tone}">${role}</span></span></span>`;
const cardHtml = (id, name, email, inner) => `<article class="document-card member-card person-card" id="${id}" aria-labelledby="${id}-name"><header class="person-card-header"><span class="section-kicker">Member account</span></header><div class="person-card-identity"><span class="avatar avatar-md">A</span><div class="member-card-body"><h2 class="member-card-name" id="${id}-name">${name}</h2><span class="member-card-email">${email}</span></div></div><footer class="person-card-footer"><div class="member-table-assignments" aria-label="Active committee assignments">${inner}</div><a class="btn btn-outline member-card-action" href="#offline" aria-label="Edit ${name}">Edit</a></footer></article>`;
const cards = [
  cardHtml('single', 'Ana Reyes', 'ana.reyes@example.test', assignment('CFIM', 'Project Head', 'is-leadership')),
  cardHtml('long', 'Ben Cruz', 'ben.cruz@example.test', assignment('CAMS — DEMO / UNVERIFIED committee slot 04 with a long name', 'Facilitating Officer', 'is-leadership')),
  cardHtml('multi', 'Cara Lim', 'cara.lim@example.test', assignment('CFIM', 'Project Head', 'is-leadership') + assignment('CHEAR', 'Member', 'is-member') + assignment('CADS', 'Secretary', 'is-other') + '<details class="member-assignment-more"><summary>1 more assignment</summary><ul><li>Member · CAMS</li></ul></details>'),
  cardHtml('none', 'Dan Uy', 'dan.uy@example.test', '<span class="member-unassigned-badge">Unassigned</span>'),
].join('');

const browser = await chromium.launch({ headless:true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.setContent(`<html data-uim-shell="portal"><head><style>${legacy}\n${styles}</style></head><body><div class="layout"><div class="main"><main class="wrap"><div class="stack admin-members admin-redesign ui-stack"><section data-list-view class="is-card-view"><div class="member-card-list">${cards}</div></section></div></main></div></div></body></html>`);
  const settle = () => page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))));
  for (const width of [320, 375, 390, 430, 768, 1280]) {
    await page.setViewportSize({ width, height:900 });
    await settle();
    const m = await page.evaluate(() => [...document.querySelectorAll('.person-card')].map(card => {
      const box = el => el.getBoundingClientRect();
      const footer = card.querySelector('.person-card-footer'), edit = box(card.querySelector('.member-card-action')), group = box(card.querySelector('.member-table-assignments'));
      const rows = [...card.querySelectorAll('.member-assignment--card')].map(row => {
        const c = box(row.querySelector('.member-assignment-committee')), b = box(row.querySelector('.member-assignment-badge'));
        const s = box(row.querySelector('.member-assignment-sep'));
        return { sepOrphan: s.bottom > c.bottom + 1 || s.left < c.left - 1, gap: b.left - c.right, sameLine: Math.abs((c.top + c.bottom) / 2 - (b.top + b.bottom) / 2) < 4, top: box(row).top, bottom: box(row).bottom, badgeFont: parseFloat(getComputedStyle(row.querySelector('.member-assignment-badge')).fontSize), inside: box(row).right <= group.right + 1 };
      });
      return {
        id: card.id, rows,
        editOverlap: !(edit.left >= group.right || edit.bottom <= group.top || edit.top >= group.bottom),
        editCentered: Math.abs((edit.top + edit.bottom) / 2 - (group.top + group.bottom) / 2) < 3,
        editSize: [Math.round(edit.width), Math.round(edit.height)],
        inCard: edit.right <= box(card).right + 1 && group.left >= box(card).left,
        footerHeight: Math.round(box(footer).height),
        overflowX: document.documentElement.scrollWidth > innerWidth,
      };
    }));
    for (const c of m) {
      assert.equal(c.overflowX, false, `${width}: no horizontal overflow`);
      assert.equal(c.editOverlap, false, `${width}/${c.id}: Edit never overlaps committee information`);
      assert.equal(c.editCentered, true, `${width}/${c.id}: Edit vertically centred with the assignment group`);
      assert.ok(c.editSize[1] >= 44, `${width}/${c.id}: Edit is a 44px target (${c.editSize})`);
      assert.equal(c.inCard, true, `${width}/${c.id}: footer content inside the card`);
      for (const [i, r] of c.rows.entries()) {
        assert.equal(r.inside, true, `${width}/${c.id}: assignment ${i} wraps inside its column`);
        assert.equal(r.sepOrphan, false, `${width}/${c.id}: separator stays on the committee's last line`);
        assert.ok(r.badgeFont >= 11, `${width}/${c.id}: readable role badge`);
        if (r.sameLine) assert.ok(r.gap <= 20, `${width}/${c.id}: committee and role sit together (${r.gap.toFixed(1)}px)`);
        if (i) assert.ok(r.top >= c.rows[i - 1].bottom - 0.5, `${width}/${c.id}: assignments never overlap`);
      }
    }
    assert.equal(m.find(c => c.id === 'single').rows[0].sameLine, true, `${width}: short assignment reads on one line`);
    assert.ok(m.find(c => c.id === 'single').footerHeight <= 72, `${width}: compact footer (${m.find(c => c.id === 'single').footerHeight}px)`);
    if (width === 390) await page.screenshot({ path:'/tmp/opencode/member-card-assignments-390.png', fullPage:true }).catch(() => {});
  }
  assert.equal(requests, 0);
  console.log('PASS: member card assignments at 320/375/390/430/768/1280 — committee · role grouped, long names wrap, multiple assignments stack without overlap, Edit centred, 44px and never overlapping; zero app/DB/HTTP.');
} finally { await browser.close(); }
