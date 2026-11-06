// Offline source guard; HTTP/JSON rendering requires separately authorized tests.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

test('conflict, oversize and unavailable responses use safe status-specific copy', () => {
  const app = readFileSync(new URL('../../bootstrap/app.php', import.meta.url), 'utf8');
  assert.match(app, /409 => \['Item changed'/);
  assert.match(app, /413 => \['File too large'/);
  assert.match(app, /couldn.t confirm whether the change completed/);
  assert.doesNotMatch(app, /Nothing is lost/);
  assert.equal((app.match(/\], \$code, \$headers\);/g) || []).length, 2, 'HTML and JSON retain status and safe Retry-After');
  assert.match(app, /'message' => \$explanation/);
  assert.doesNotMatch(app, /'message' => \$e->getMessage/);
});

test('committed-pending consumers use the explicit service outcome, not text inference', () => {
  for (const path of ['Admin/MemberAccountController.php', 'Admin/AdministratorController.php', 'Member/ProfileController.php']) {
    const source = readFileSync(new URL(`../../app/Http/Controllers/${path}`, import.meta.url), 'utf8');
    const outcomes = source.match(/->with\('status_outcome', \$pending \? 'committed_pending' : 'saved'\)/g) || [];
    assert.equal(outcomes.length, path.includes('Administrator') ? 1 : 2);
  }
  const toast = readFileSync(new URL('../../resources/views/components/toast.blade.php', import.meta.url), 'utf8');
  assert.match(toast, /session\('status_outcome'\) === 'committed_pending'/);
  assert.match(toast, /data-toast-persistent/);
  assert.match(toast, /Saved — cleanup needs attention\. Do not repeat this change\./);
});

test('B2 consumers opt in to recovery and every editable nonsecret field has a server allowlist entry', () => {
  const middleware = readFileSync(new URL('../../app/Http/Middleware/RestoreFormContext.php', import.meta.url), 'utf8');
  const allowed = new Set([...middleware.match(/FIELDS = \[([\s\S]*?)\];/)[1].matchAll(/'([^']+)'/g)].map(match => match[1]));
  for (const path of ['documents/_detail-modal', 'documents/_folder-modals', 'documents/_upload-modal', 'requests/_detail-modal', 'committee-requests/_details', 'committee-requests/_actions', 'guest-requests/_details', 'member/profile']) {
    const view = readFileSync(new URL(`../../resources/views/${path}.blade.php`, import.meta.url), 'utf8');
    if (path !== 'committee-requests/_actions') assert.match(view, /data-form-recovery-scope/, path);
    for (const match of view.matchAll(/<(?:input|select|textarea)\b[^>]*\bname="([^"]+)"[^>]*>/g)) {
      if (/type="(?:hidden|password|file)"/.test(match[0]) || /password/.test(match[1]) || match[1] === 'confirmed') continue;
      assert.ok(allowed.has(match[1].replace(/\[\]$/, '')), `${path}: ${match[1]} must be recoverable`);
    }
  }
  const runtime = readFileSync(new URL('../../public/js/pages/form-errors.js', import.meta.url), 'utf8');
  assert.doesNotMatch(runtime, /requestSubmit|submit-safe-to-retry|\.submit\(/, 'recovery never dispatches or settles a write');
});
