import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('leadership features the adviser and renders executives as an open role-and-contact register', () => {
  const view = read('resources/views/uim-alternative.blade.php');
  const start = view.indexOf('/* Leadership:');
  const end = view.indexOf('/* Request rows', start);
  const render = view.slice(start, end);
  for (const contract of ['leader-card--adviser', 'leader-card--executive', 'leader-role', 'data-contact', 'data-recipient-id']) {
    assert.ok(render.includes(contract), `leadership rendering preserves ${contract}`);
  }
  assert.ok(render.includes('data-to="\'+esc(person.name+" ("+person.role+")")+\'"'), 'contact targets remain escaped from existing leader data');
});

test('leadership uses an asymmetric portrait and executive register that stacks on phones', () => {
  const css = read('public/css/landing-reference.css');
  assert.match(css, /#leadership \.leader-grid\{grid-template-columns:minmax\(260px,\.78fr\) minmax\(0,1\.22fr\)/);
  assert.match(css, /\.leader-card--adviser/);
  assert.match(css, /#leadership \.exec-list\{display:grid;grid-template-columns:minmax\(0,1fr\);gap:0/);
  assert.match(css, /#leadership \.exec-list \.leader-card--executive\{[\s\S]*?border-bottom:1px solid/);
  assert.match(css, /@media\(max-width:639px\)\{[\s\S]*?#leadership \.leader-grid\{grid-template-columns:minmax\(0,1fr\)/);
});

test('leadership uses a solid paper background without decorative portrait-card frames', () => {
  const view = read('resources/views/uim-alternative.blade.php');
  const section = view.slice(view.indexOf('<section class="section" id="leadership"'), view.indexOf('<div id="mainPanels"'));
  assert.doesNotMatch(section, /leadership-campus-art|M20 58 190 16/);
  const css = read('public/css/landing-reference.css');
  assert.match(css, /#leadership\{padding-block:[^}]*background-color:#f0f2e9;background-image:linear-gradient/);
  assert.match(css, /#leadership::before\{content:""[^}]*chs-topography\.svg/);
  assert.match(css, /#leadership::before\{[^}]*chs-pixelfx-grain-leadership\.png/);
  assert.match(css, /#leadership \.leader-card--adviser::before,#leadership \.leader-card--executive::before\{content:none\}/);
});
