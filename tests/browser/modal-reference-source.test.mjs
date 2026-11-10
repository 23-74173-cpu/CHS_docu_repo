import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('reference dialog artwork is versioned after shared/Document styles and on public confirmations', () => {
  const base = read('resources/views/layouts/base.blade.php');
  assert.ok(base.indexOf("asset('css/modal-reference.css')") > base.indexOf("asset('css/documents-workspace-v2.css')"));
  for (const path of ['resources/views/layouts/base.blade.php', 'resources/views/uim-alternative.blade.php']) {
    assert.match(read(path), /filemtime\(public_path\('css\/modal-reference\.css'\)\)/);
  }
  const css = read('public/css/modal-reference.css');
  assert.match(css, /modal-corners\.svg/);
  assert.match(css, /workspace-nav-panel/);
  assert.doesNotMatch(css, /(?:^|[;{])\s*order\s*:/);
  assert.match(css, /\.uim-modal \[hidden\]\{display:none!important\}/);
});

test('reference layout covers real member, document-request and folder-information structures', () => {
  const css = read('public/css/modal-reference.css');
  assert.match(css, /member-editor-modal>\.uim-modal-head\{[^}]*text-align:center/);
  assert.match(css, /\.request-detail-modal,\.folder-info-modal-panel/);
  assert.match(css, /\.document-detail-grid dt\{[^}]*font-size:15px/);
  assert.match(css, /\.document-detail-grid dd\{[^}]*font-size:17px/);
  const requests = read('resources/views/requests/_detail-modal.blade.php');
  assert.match(requests, /<x-slot:header>/);
  assert.doesNotMatch(requests, /class="document-section-head"/);
  assert.match(requests, /:label="\$req->lifecycleLabel\(\)"/);
  const member = read('resources/views/admin/member-modal.blade.php');
  assert.match(member, /data-password-target="mm-password"/);
  assert.match(member, /data-password-target="mm-password-confirmation"/);
  assert.doesNotMatch(member, /name="password"[^>]*value=/);
});

test('new-member create composition stays scoped and matches the approved reference', () => {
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
  assert.match(css, /new-member-corners\.svg/);
  assert.match(css, /\.uim-modal#memberModal \.uim-modal-panel\.member-create-reference/);
  assert.match(css, /member-create-reference \.member-form-section-head\{display:grid;grid-template-columns:54px/);
  assert.match(css, /member-create-reference \.member-photo-editor \.picker-preview\{width:148px;height:134px/);
  assert.match(css, /member-create-reference #memberModalForm>\.uim-modal-foot\{justify-content:center/);
  assert.match(css, /member-create-reference #memberModalForm>\.uim-modal-foot>\.btn\{flex:0 0 158px/);
  assert.match(css, /member-create-reference #memberModalForm>\.uim-modal-foot>\.btn-primary\{flex-basis:260px/);
  assert.match(css, /label:not\(\[for\]\)\{position:absolute;width:1px;height:1px/);
  assert.match(css, /data-assignment-removed=true\] \.btn\[data-remove-assignment\]\{width:auto/);
  assert.ok(read('public/assets/new-member-corners.svg').startsWith('<svg'));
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
  const details = read('resources/views/committee-requests/_details.blade.php');
  for (const tab of ['overview', 'attachments', 'workflow', 'activity']) assert.ok(details.includes(`data-doc-tab="${tab}"`));
  assert.match(details, /@elseif\(\$req->status === 'approved'\)\s*<p class="muted">The decision is recorded\. Approved work remains open until it is marked complete\.<\/p>/);
  assert.match(details, /requester_email/);
  assert.match(details, /approvalAssignee/);
  assert.match(details, /@can\('linkFulfillment'/);
  const runtime = read('public/js/uim-confirm.js');
  assert.match(runtime, /state\.risk === 'high' \? '#uimConfirmCancel'/);
  assert.match(runtime, /form\.requestSubmit/);
});
