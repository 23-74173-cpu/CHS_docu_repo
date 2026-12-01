import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('request overview stays compact and full details remain on the Option A workspace', () => {
  const overview = read('resources/views/committee-requests/_overview.blade.php');
  const view = read('resources/views/member/committee-requests/show.blade.php');
  assert.match(overview, /x-request\.overview/);
  assert.match(overview, /:details-url=/);
  assert.doesNotMatch(overview, /data-print-target|data-doc-tabs|<form/);
  assert.match(view, /id="cr-print-summary" data-print-root aria-hidden="true"/);
  assert.match(read('public/css/modal-reference.css'), /uim-modal-panel:is\(\.folder-info-modal-panel,\.cr-modal-panel\)/);
  assert.match(read('public/css/request-workspace.css'), /request-workspace-layout/);
  assert.match(read('public/css/modal-reference.css'), /width:20px!important;height:20px!important/);
});

test('help center uses progressive topic disclosure and preserves complete print output', () => {
  const help = read('resources/views/components/help-center.blade.php');
  for (const topic of ['getting-started', 'documents', 'requests', 'terminology', 'handover', 'printable']) {
    assert.match(help, new RegExp(`\\['${topic}',`));
    assert.match(help, new RegExp(`data-help-panel="${topic}" hidden`));
  }
  assert.match(help, /data-help-back/);
  assert.match(help, /data-print-target="uim-help-guide"/);
  assert.match(read('public/js/pages/convenience.js'), /data-help-topic/);
});

test('modal hierarchy is scoped and keeps touch/focus affordances', () => {
  const css = read('public/css/modal-reference.css');
  assert.match(css, /\.uim-modal-head\{[\s\S]*?border-bottom:1px solid var\(--modal-border\);background:#fff/);
  assert.match(css, /\.uim-modal-foot\{[\s\S]*?border-top:1px solid var\(--modal-border\);background:#fff/);
  assert.match(css, /uim-confirm-panel/);
  assert.match(read('public/css/convenience.css'), /min-height:44px/);
  assert.match(read('resources/views/components/ui/copy-reference.blade.php'), /aria-label="Copy \{\{ \$label \}\}"/);
});

test('Committee Request details use the full workspace instead of modal tabs', () => {
  for (const portal of ['member', 'admin']) {
    const view = read(`resources/views/${portal}/committee-requests/show.blade.php`);
    assert.match(view, /cr-workspace/);
    assert.match(view, /Progress/);
    assert.match(view, /Submitted details/);
    assert.match(view, /Supporting files/);
    assert.match(view, /Activity history/);
    assert.doesNotMatch(view, /data-doc-tabs|role="tablist"/);
  }
});

test('workspace keeps the approval path primary and related linking secondary', () => {
  const details = read('resources/views/member/committee-requests/show.blade.php');
  const actions = read('resources/views/committee-requests/_actions.blade.php');
  assert.match(details, /cr-workflow-section/);
  assert.match(details, /class="cr-workspace-sidebar"/);
  assert.match(details, /class="cr-sidebar-related"/);
  assert.match(details, /Existing document request ID/);
  assert.doesNotMatch(details, /Optional document fulfillment/);
  assert.match(actions, /class="cr-comment-section"/);
  assert.match(read('public/css/modal-reference.css'), /cr-stepper/);
});
