import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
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

test('committee panels use overview/head, section header/request and responsive person-card regions', () => {
  for (const selector of [
    '.committee-panel>.wrap', '.committee-panel .committee-overview',
    '.committee-panel .comm-head-card', '.committee-roster-heading',
    '.committee-request-strip', '.committee-panel .comm-roster',
    '.committee-panel .member-card',
  ]) assert.ok(css.includes(selector), `Missing landing committee style: ${selector}`);
  assert.match(css, /\.committee-panel \.comm-roster\{[^}]*grid-template-columns:repeat\(3,minmax\(0,1fr\)\)/);
  assert.match(css, /@media\(max-width:900px\)\{[\s\S]*?\.committee-panel \.comm-roster\{grid-template-columns:repeat\(2,minmax\(0,1fr\)\)/);
  assert.match(css, /@media\(max-width:599px\)\{[\s\S]*?\.committee-panel \.comm-roster\{grid-template-columns:minmax\(0,1fr\)[^}]*\}/);
  assert.match(css, /prefers-reduced-motion:reduce/);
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
