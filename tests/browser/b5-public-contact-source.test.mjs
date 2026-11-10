import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const landing = read('resources/views/uim-alternative.blade.php');
const block = landing.slice(
  landing.indexOf('/* B5-PUBLIC-FORMS-START */'),
  landing.indexOf('/* B5-PUBLIC-FORMS-END */'),
);

test('public contact dialog has a stable name and queued-not-delivered acknowledgement', () => {
  assert.match(landing, /id="contactModal" role="dialog" aria-modal="true" aria-labelledby="contactDialogLabel"/);
  assert.match(landing, /<span class="visually-hidden" id="contactDialogLabel">Contact the council<\/span>/);
  assert.match(landing, /<h3 id="contactSuccessTitle" tabindex="-1">Message queued<\/h3>/);
  assert.match(landing, /Your message is queued for delivery to the council\. Queuing is not a guarantee of delivery or a reply\./);
  assert.doesNotMatch(landing, /The council will be in touch/);
  assert.match(read('app/Http/Controllers/ContactController.php'), /queued for delivery to the council/);
  assert.doesNotMatch(read('app/Http/Controllers/ContactController.php'), /message was sent/);
});

test('contact lifecycle is one bounded overlay owner with truthful recovery', () => {
  assert.match(landing, /function openOverlay\(el, opener\)\{/);
  assert.match(landing, /function closeOverlay\(el\)\{/);
  assert.match(landing, /window\.UIMPublicOverlay = \{ open: openOverlay, close: closeOverlay, release: releaseForm \};/);
  for (const token of ['inertBackground', 'focusableIn', 'sharedModalOpen', 'visualViewport', '_b5Opener', 'restoreBackground']) {
    assert.ok(block.includes(token), `B5 block must own ${token}`);
  }
  assert.match(block, /event\.defaultPrevented/);
  assert.match(block, /_b5Pending/);
  assert.match(block, /uim:submit-safe-to-retry/);
  assert.match(block, /b5Unknown/);
  assert.match(block, /contact-error-/);
  assert.match(block, /Reload this page/);
  assert.match(landing, /id="contactForm"/);
  assert.doesNotMatch(landing, /id="contactForm"[^>]*novalidate/);
  assert.doesNotMatch(block, /localStorage|sessionStorage/);
});

test('contact visual refresh keeps backend limits, recipient semantics and truthful delivery copy', () => {
  const contact = landing.slice(landing.indexOf('<!-- Contact modal -->'), landing.indexOf('<!-- Request modal -->'));
  const request = read('app/Http/Requests/ContactMessageRequest.php');
  const limit = request.match(/'message' => \[[^\n]*'max:(\d+)'/)?.[1];
  assert.equal(limit, '5000');
  assert.match(contact, new RegExp(`id="cMsg"[^>]*maxlength="${limit}"`));
  assert.match(contact, /id="contactMessageCount"/);
  assert.match(contact, /id="cTo"[^>]*readonly/);
  assert.match(contact, /id="cRecipient" name="recipient_id" type="hidden"/);
  assert.match(contact, /Your message will be queued for delivery\./);
  assert.match(contact, /This does not mean it has already been answered\./);
  assert.match(contact, /data-contact-illustration[^>]*aria-hidden="true"/);
  assert.match(contact, /data-close[^>]*aria-label="Close contact dialog"/);
  assert.match(contact, /data-close[^>]*>Cancel</);
  assert.doesNotMatch(contact, /https?:\/\//);
});

test('contact motion is scoped, reduced-motion safe and inert while closed', () => {
  assert.match(landing, /#contactModal\{[^}]*visibility:hidden/);
  assert.match(landing, /#contactModal\.open\{[^}]*visibility:visible/);
  assert.match(landing, /@media\s*\(prefers-reduced-motion:reduce\)[\s\S]*#contactModal \.contact-panel\{[^}]*transform:none/);
  assert.match(block, /el\.inert = false/);
  assert.match(block, /el\.inert = true/);
  assert.match(block, /contactMessageCount/);
});

test('contact visual coverage includes the current landing stylesheet cascade', () => {
  const fixture = read('tests/browser/b5-contact-visual.mjs');
  assert.ok(landing.indexOf("asset('css/landing-reference.css')") > landing.indexOf('/* Contact visual refresh:'));
  const shared = fixture.indexOf("${read('public/css/ui.css')}");
  const original = fixture.indexOf('${css}');
  const reference = fixture.indexOf("${read('public/css/landing-reference.css')}");
  assert.ok(shared >= 0 && original > shared && reference > original,
    'exercise shared CSS, original page styles and the later landing skin in production order');
});

test('dormant request overlay keeps generated labels associated and is not exposed', () => {
  assert.doesNotMatch(landing, /data-open-request="/, 'no authored request-overlay opener may be revived');
  for (const type of ['text', 'email', 'number', 'textarea', 'select', 'file']) {
    const line = landing.match(new RegExp(`\\b${type}: function\\(f\\)\\{.*`))?.[0] || '';
    assert.match(line, /for="request-field-/, `${type} label must be associated`);
    assert.match(line, /id="request-field-/, `${type} field must expose an id`);
  }
  const confirm = read('public/js/uim-confirm.js');
  assert.match(confirm, /Your entries were not saved; re-enter them and re-attach any files after signing in\./);
  assert.doesNotMatch(confirm, /Your entries are kept\./);
});

test('committee request retry and field messages are truthful and linked', () => {
  const form = read('resources/views/member/committee-request-form.blade.php');
  assert.match(form, /<strong>Nothing was saved\.<\/strong> Check the highlighted fields\./);
  // Since the three-stage workflow this form saves a draft; a Project Head submits later.
  assert.match(form, /data-confirm-action="Save draft" data-confirm-pending="Saving…"/);
  assert.match(form, /Save once; if you are unsure whether it was saved, check Committee Requests before saving again\./);
  assert.match(form, /value="\{\{ old\('submission_key', \$submissionKey\) \}\}"/);
  const fields = [
    'consent', 'org', 'request_type', 'amount', 'description', 'attachment',
    'assistance_type', 'event_date', 'details', 'document_type', 'document_link',
    'project_title', 'position_category', 'specified_position', 'finalization_status',
  ];
  for (const field of fields) {
    assert.match(
      form,
      new RegExp(`@error\\('${field}'\\) aria-invalid="true" aria-describedby="${field.replace(/_/g, '-')}-error" @enderror`),
      `${field} must link its server error`,
    );
    assert.match(
      form,
      new RegExp(`id="${field.replace(/_/g, '-')}-error" role="alert"`),
      `${field} must render a linked error message`,
    );
  }
});
