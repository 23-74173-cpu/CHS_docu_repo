import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read = p => readFileSync(new URL(`../../${p}`, import.meta.url), 'utf8');
test('help is shared centrally and contains real guide and transition content', () => {
  const help = read('resources/views/components/help-center.blade.php');
  assert.match(read('resources/views/layouts/base.blade.php'), /@auth\s+<x-help-center/);
  assert.match(read('resources/views/components/topbar.blade.php'), /data-open-modal="uimHelpCenter"/);
  for (const phrase of ['Member getting started','isExecutiveAdmin','System terminology','Officer handover','transition checklist','data-print-target','Do not hand over passwords']) assert.ok(help.includes(phrase));
  assert.doesNotMatch(help, /mailto:|https?:/);
});
test('branding uses existing logo, real context and reduced-motion-safe ring', () => {
  const lazy = read('resources/views/components/ui/lazy-section.blade.php');
  assert.match(lazy, /chs-loader/);
  assert.match(lazy, /chs-sc-logo.webp/);
  assert.match(lazy, /Preparing.*lcfirst\(\$label\)/);
  assert.match(read('public/css/convenience.css'), /prefers-reduced-motion:reduce/);
  const workspace = read('public/css/workspace-reference.css');
  assert.match(workspace, /radial-gradient/);
  assert.match(workspace, /chs-sc-logo.webp/);
});
test('conveniences do not persist forms, send requests or override submit ownership', () => {
  const js = read('public/js/pages/convenience.js');
  assert.doesNotMatch(js, /sessionStorage|localStorage|fetch\(|XMLHttpRequest|addEventListener\('submit'|innerHTML|document.write/);
  assert.match(js, /getModifierState\('CapsLock'\)/);
  assert.match(js, /Could not copy/);
  assert.match(js, /afterprint/);
  assert.match(js, /destroy\(scope\)/);
  assert.match(read('public/js/ui.js'), /convenience.js.*UIMConvenience/);
});
test('print and copy use existing authorized references and distinct receipt status', () => {
  const guest = read('resources/views/guest-requests/_workspace-main.blade.php');
  assert.match(guest, /x-ui.copy-reference :value="\$guest->tracking_number"/);
  assert.match(guest, /\$guest->fulfilled_at \? 'Print recorded receipt' : 'Print tracking summary'/);
  for (const path of [
    'resources/views/member/committee-requests/show.blade.php',
    'resources/views/admin/committee-requests/show.blade.php',
  ]) {
    const request = read(path);
    assert.match(request, /x-ui.copy-reference :value="\$req->reference\(\)"/);
    assert.match(request, /Asia\/Manila/);
    assert.match(request, /data-print-target="cr-print-summary-/);
    const summary = request.match(/<div id="cr-print-summary-[^"]+" hidden>([\s\S]*?)<\/div>/)?.[1] || '';
    assert.match(summary, /Reference[\s\S]*Committee[\s\S]*Status[\s\S]*Workflow stage[\s\S]*Submitted/);
    assert.doesNotMatch(summary, /<form|href=|email|attachment|signed|token/i);
  }
  assert.match(read('resources/views/components/ui/copy-reference.blade.php'), /data-copy-text="\{\{ \$value \}\}"/);
});
test('form hints align with existing limits; folder and filename help are explicit', () => {
  assert.match(read('app/Http/Requests/CommitteeRequest/StoreCommitteeRequest.php'), /max:10240/);
  assert.match(read('resources/views/member/committee-request-form.blade.php'), /up to 10 MB/);
  assert.match(read('resources/views/documents/_folder-modals.blade.php'), /does not grant access/);
  assert.match(read('resources/views/documents/_detail-modal.blade.php'), /Full filename and mobile download help/);
  assert.match(read('resources/views/components/ui/expiry.blade.php'), /copy\(\)->timezone\('Asia\/Manila'\)/);
});
