import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const landing = read('resources/views/uim-alternative.blade.php');
const start = landing.indexOf('function renderCommitteeArticle(');
const end = landing.indexOf('\nfunction renderMainPanels()', start);
const render = landing.slice(start, end);
const css = read('public/css/landing-reference.css');

test('featured landing committees show the complete roster and request action without a disclosure', () => {
  assert.ok(start >= 0 && end > start);
  assert.match(render, /committee-roster-heading/);
  assert.match(render, /sorted\.map\(function\(m\)/);
  assert.match(render, /FORM_DEFS\[c\.form\]\.title/);
  assert.match(render, /data-contact data-recipient-id=/);
  assert.doesNotMatch(render, /<details|<summary|committee-preview/);
  assert.match(render, /esc\(m\.name\)/);
  assert.match(render, /esc\(position\)/);
  assert.match(render, /internalRequestTarget\(c\.id\)/);
});

test('committee panels use open editorial rosters with an alternating dark chapter', () => {
  for (const selector of [
    '.committee-panel>.wrap', '.committee-panel .committee-overview',
    '.committee-panel .comm-head-card', '.committee-roster-heading',
    '.committee-request-strip', '.committee-panel .comm-roster',
    '.committee-panel .member-card',
  ]) assert.ok(css.includes(selector), `Missing landing committee style: ${selector}`);
  assert.match(css, /#mainPanels \.committee-panel \.comm-roster\{grid-template-columns:repeat\(2,minmax\(0,1fr\)\)/);
  assert.match(css, /#mainPanels \.committee-panel:nth-child\(2\)\{[^}]*background-color:#173f33/);
  assert.match(css, /@media\(max-width:899px\)\{[\s\S]*?#mainPanels \.committee-panel \.comm-roster\{grid-template-columns:minmax\(0,1fr\)\}/);
  assert.match(css, /@media\(max-width:639px\)\{[\s\S]*?#mainPanels \.committee-panel \.comm-roster\{grid-template-columns:minmax\(0,1fr\)\}/);
  assert.match(css, /#mainPanels \.committee-panel \.member-card\{[\s\S]*?border:0;[\s\S]*?border-bottom:1px solid/);
  assert.match(css, /prefers-reduced-motion:reduce/);
});

test('committee request action stays before the complete member directory in document order', () => {
  const view = read('resources/views/uim-alternative.blade.php');
  const start = view.indexOf('function renderCommitteeArticle(');
  const end = view.indexOf('\nfunction renderMainPanels()', start);
  const render = view.slice(start, end);
  const top = render.indexOf('<div class="committee-top">');
  const roster = render.indexOf('<div class="committee-roster-heading">');
  const request = render.indexOf('<div class="committee-request-strip">');

  assert.ok(top >= 0 && request > top && request < roster, 'the request action precedes the complete roster');
  assert.match(read('public/css/landing-reference.css'), /#mainPanels \.committee-panel \.committee-top\{grid-template-columns:minmax\(0,1fr\) minmax\(250px,\.46fr\)/);
});

test('all displayed identities keep their existing contact and private-file presentation boundaries', () => {
  assert.match(render, /photoOrInitial\(m, "member-photo"\)/);
  assert.match(render, /data-contact data-recipient-id="'\+esc\(m\.contact_id \|\| ''\)/);
  assert.match(render, /const position = String\(m\.position \|\| 'Member'\)/);
  assert.match(render, /m\.name\+" \("\+position\+"\)/);
  assert.match(render, /data-contact data-recipient-id="'\+esc\(c\.head\.contact_id \|\| ''\)/);
  assert.match(render, /photoOrInitial\(c\.head, "comm-head-photo"\)/);
  assert.doesNotMatch(render, /mailto:|stored_path|temporaryUrl|\.url\(/);
});

test('landing backgrounds use PixelFX grain, an accessible motion fallback, and local contours', () => {
  assert.doesNotMatch(render, /M20 68 140 20l120 48/);
  const hero = landing.slice(landing.indexOf('<section class="hero"'), landing.indexOf('<!-- About -->'));
  assert.match(hero, /<div class="hero-pixel-atmosphere"/);
  assert.match(hero, /chs-pixelfx-contours-static\.png/);
  for (const frame of ['a', 'b', 'c', 'd']) assert.match(hero, new RegExp(`chs-pixelfx-contour-${frame}\\.png`));
  assert.match(css, /\.hero::before\{[^}]*chs-topography\.svg/);
  assert.match(css, /\.hero-pixel-atmosphere\{[^}]*opacity:\.28/);
  const motionStart = css.indexOf('@media(prefers-reduced-motion:no-preference){');
  const motionStyles = css.slice(motionStart, css.indexOf('@media(prefers-reduced-motion:reduce){', motionStart));
  assert.match(motionStyles, /\.hero-pixel-frame--a\{animation:chs-dither-a 2\.4s/);
  assert.match(motionStyles, /@keyframes chs-dither-[a-d][\s\S]*?opacity:/);
  assert.doesNotMatch(motionStyles, /@keyframes chs-dither-[a-d]\{[^}]*\b(?:background|width|height|top|left):/);
  assert.match(css, /\.hero-pixel-atmosphere\{opacity:\.13;mix-blend-mode:soft-light\}/);
  assert.match(css, /\.hero-pixel-atmosphere \.hero-pixel-frame\{display:none;animation:none\}/);
  assert.match(css, /\.hero-pixel-atmosphere \.hero-pixel-still\{display:block;opacity:\.24\}/);
  assert.match(css, /#mainPanels \.committee-panel\{position:relative;background-color:#f5f1e8/);
  assert.match(css, /#mainPanels \.committee-panel:nth-child\(2\)\{background-color:#173f33[^}]*linear-gradient/);
  assert.match(css, /#mainPanels \.committee-panel:nth-child\(3\)\{background-color:#f4f2e9[^}]*linear-gradient/);
  assert.match(css, /#mainPanels \.committee-panel::after\{content:""[^}]*height:96px/);
  assert.match(css, /chs-pixelfx-grain-cfim\.png/);
  assert.match(css, /chs-pixelfx-grain-forest\.png/);
  assert.match(css, /chs-pixelfx-grain-leadership\.png/);
  assert.doesNotMatch(css, /committee-(?:canvas|portrait-frame|request-art)\.svg|committee-art/);
  for (const asset of [
    'chs-topography.svg', 'chs-topography-attribution.txt', 'chs-pixelfx-attribution.txt',
    'chs-pixelfx-contours-static.png', 'chs-pixelfx-contour-a.png', 'chs-pixelfx-contour-b.png',
    'chs-pixelfx-contour-c.png', 'chs-pixelfx-contour-d.png',
    'chs-pixelfx-grain-cfim.png', 'chs-pixelfx-grain-leadership.png', 'chs-pixelfx-grain-forest.png',
  ]) assert.ok(existsSync(new URL(`../../public/assets/${asset}`, import.meta.url)), `Missing local background asset: ${asset}`);
  assert.match(read('public/assets/chs-topography-attribution.txt'), /CC BY 4\.0/);
  assert.match(read('public/assets/chs-topography-attribution.txt'), /Steve Schoger/);
  assert.match(read('public/assets/chs-pixelfx-attribution.txt'), /PixelFX/);
});
