import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('leadership gives the adviser a featured card and keeps executives as role/contact cards', () => {
  const view = read('resources/views/uim-alternative.blade.php');
  const start = view.indexOf('/* Leadership:');
  const end = view.indexOf('/* Request rows', start);
  const render = view.slice(start, end);
  for (const contract of ['leader-card--adviser', 'leader-card--executive', 'leader-role', 'data-contact', 'data-recipient-id']) {
    assert.ok(render.includes(contract), `leadership rendering preserves ${contract}`);
  }
  assert.ok(render.includes('data-to="\'+esc(person.name+" ("+person.role+")")+\'"'), 'contact targets remain escaped from existing leader data');
});

test('leadership design uses a featured-adviser grid and responsive executive cards', () => {
  const css = read('public/css/landing-reference.css');
  assert.match(css, /\.leader-grid\{[^}]*grid-template-columns:minmax\(0,1\.35fr\) repeat\(3,minmax\(0,1fr\)\)/);
  assert.match(css, /\.leader-card--adviser/);
  assert.match(css, /\.leader-card--executive/);
  assert.match(css, /@media\(max-width:639px\)[\s\S]*?\.exec-list\{[^}]*grid-template-columns:minmax\(0,1fr\)/);
});

test('leadership replaces the wireframe with the shared illustrated canvas and framed cards', () => {
  const view = read('resources/views/uim-alternative.blade.php');
  const section = view.slice(view.indexOf('<section class="section" id="leadership"'), view.indexOf('<div id="mainPanels"'));
  assert.doesNotMatch(section, /leadership-campus-art|M20 58 190 16/);
  const css = read('public/css/landing-reference.css');
  assert.match(css, /#leadership\{[^}]*committee-canvas\.svg/);
  assert.match(css, /#leadership \.leader-card--adviser::before,#leadership \.leader-card--executive::before\{[^}]*committee-portrait-frame\.svg/);
});
