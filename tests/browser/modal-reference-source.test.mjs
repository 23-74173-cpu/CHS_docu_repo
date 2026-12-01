import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('clean shared skin is versioned after shared/Document styles and on public confirmations', () => {
  const base = read('resources/views/layouts/base.blade.php');
  assert.ok(base.indexOf("asset('css/modal-reference.css')") > base.indexOf("asset('css/documents-workspace-v2.css')"));
  for (const path of ['resources/views/layouts/base.blade.php', 'resources/views/uim-alternative.blade.php']) {
    assert.match(read(path), /filemtime\(public_path\('css\/modal-reference\.css'\)\)/);
  }
  const css = read('public/css/modal-reference.css');
  assert.doesNotMatch(css, /modal-corners\.svg|new-member-corners\.svg|(?:linear|radial)-gradient/);
  assert.doesNotMatch(css, /(?:panel|head|body|foot)::(?:before|after)/);
  assert.match(css, /workspace-nav-panel/);
  assert.doesNotMatch(css, /(?:^|[;{])\s*order\s*:/);
  assert.match(css, /\.uim-modal \[hidden\]\{display:none!important\}/);
});

test('reference layout covers real member, document-request and folder-information structures', () => {
  const css = read('public/css/modal-reference.css');
  assert.match(css, /member-editor-modal \.modal-reference-heading\{[^}]*text-align:left/);
  assert.match(css, /\.request-overview-modal/);
  assert.match(css, /\.document-detail-grid dt\{[^}]*font-size:13px/);
  assert.match(css, /\.document-detail-grid dd\{[^}]*font-size:14px/);
  assert.match(css, /\.request-overview-summary\{margin:12px 0 0;padding:12px 14px/);
  const requests = read('resources/views/components/request/overview.blade.php');
  assert.match(requests, /<x-slot:header>/);
  assert.match(requests, /:label="\$statusLabel"/);
  assert.match(requests, /View full details/);
  assert.doesNotMatch(requests, /<form|role="tab|data-doc-tabs/);
  const member = read('resources/views/admin/member-modal.blade.php');
  assert.match(member, /data-password-target="mm-password"/);
  assert.match(member, /data-password-target="mm-password-confirmation"/);
  assert.doesNotMatch(member, /name="password"[^>]*value=/);
});

test('member create/edit keep their fields and compact shared composition', () => {
  const member = read('resources/views/admin/member-modal.blade.php');
  assert.match(member, /:panel-class="\$modalMode === 'create' \? 'member-editor-modal member-create-reference' : 'member-editor-modal'"/);
  assert.match(member, /Create a new account for the member portal/);
  assert.match(member, /class="member-required"/);
  // A directive glued to a word character is left literal while its @endif still
  // compiles, which broke admin/members with an unmatched endif.
  assert.doesNotMatch(member, /[A-Za-z0-9]@(?:if|else|endif)\b/);
  assert.equal((member.match(/member-required/g) || []).length, 4);
  assert.match(member, /:icon="\$modalMode === 'create' \? 'file-image' : 'members'"/);
  assert.match(member, /refresh Members before retrying/);
  const css = read('public/css/modal-reference.css');
  assert.match(css, /\.uim-modal#memberModal \.uim-modal-panel\.member-editor-modal\{width:min\(100%,840px\)/);
  assert.match(css, /member-editor-modal \.member-form-section-head\{display:grid;grid-template-columns:36px/);
  assert.match(css, /member-editor-modal \.picker-preview\{width:120px/);
  assert.match(css, /member-editor-modal #memberModalForm>\.uim-modal-foot\{justify-content:flex-end/);
  assert.match(css, /label:not\(\[for\]\)\{position:absolute;width:1px;height:1px/);
  assert.match(css, /data-assignment-removed=true\] \.btn\[data-remove-assignment\]\{width:auto/);
});

test('shared size tiers, focus rings and mobile-sheet ownership stay explicit', () => {
  const css = read('public/css/modal-reference.css');
  for (const width of ['440', '600', '840']) assert.ok(css.includes(`max-width:${width}px`));
  assert.match(css, /border-radius:16px;background:#fff/);
  assert.match(css, /min-height:44px/);
  assert.match(css, /:focus-visible\{outline:2px solid #175b43/);
  assert.match(css, /@media\(prefers-reduced-motion:reduce\)/);
  const base = read('resources/views/layouts/base.blade.php');
  assert.ok(base.indexOf("asset('css/mobile-bottom-sheets.css')") > base.indexOf("asset('css/modal-reference.css')"));
  const sheets = read('public/css/mobile-bottom-sheets.css');
  assert.match(sheets, /html body \.uim-modal \.uim-sheet-grabber \{ display:none; \}/);
  assert.ok(sheets.indexOf('.uim-sheet-grabber { display:none; }') < sheets.indexOf('@media (max-width:639px)'));
  assert.match(sheets, /\.uim-modal\[data-mobile-sheet\] \.uim-sheet-grabber \{\s*display:flex/);
  const runtime = read('public/js/uim-confirm.js');
  for (const contract of ['function focusBackground', "e.key === 'Escape'", "e.key !== 'Tab'", 'entry.trigger.focus()', 'motionPreference', "classList.contains('uim-modal-backdrop')"]) assert.ok(runtime.includes(contract), contract);
});

test('edit member danger zone keeps its actor-proof form beside readable copy', () => {
  const css = read('public/css/modal-reference.css');
  assert.match(css, /\.member-danger-section\{[^}]*display:grid;grid-template-columns:minmax\(0,1fr\) minmax\(0,340px\)/);
  assert.match(css, /\.member-danger-section form\{display:grid;gap:12px;min-width:0;max-width:100%\}/);
  assert.match(css, /\.member-danger-section>div\{min-width:0\}/);
  const member = read('resources/views/admin/member-modal.blade.php');
  assert.match(member, /<div class="member-danger-section">/);
  assert.match(member, /This permanently removes the member account and revokes its active session/);
  assert.match(member, /data-confirm-risk="high"/);
  assert.match(member, /<x-actor-password \/>/);
});

test('member and request styling preserves security copy, proofs and authoritative data', () => {
  const member = read('resources/views/admin/member-modal.blade.php');
  assert.match(member, /They never grant administrative privileges/);
  assert.match(member, /refresh Members before retrying/);
  assert.match(member, /<x-actor-password/);
  assert.match(member, /data-confirm-risk="high"/);
  assert.match(member, /id="memberModal-title"/);
  assert.equal((member.match(/class="member-form-icon"/g) || []).length, 4);
  const details = read('resources/views/member/committee-requests/show.blade.php');
  assert.match(details, /cr-workspace/);
  assert.match(details, /@include\('committee-requests\._actions'/);
  assert.match(details, /requesterEmail/);
  assert.match(details, /approvalAssignee/);
  assert.match(details, /@can\('linkFulfillment'/);
  assert.doesNotMatch(details, /data-doc-tabs|role="tablist"/);
  const runtime = read('public/js/uim-confirm.js');
  assert.match(runtime, /state\.risk === 'high' \? '#uimConfirmCancel'/);
  assert.match(runtime, /form\.requestSubmit/);
});
