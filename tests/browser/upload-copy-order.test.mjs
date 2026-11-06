// Source-only guard; the database-backed feature test supplies behavioral coverage.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

test('member copy authorization and committee check precede draft creation', () => {
  const source = readFileSync(new URL('../../app/Http/Controllers/Member/DocumentController.php', import.meta.url), 'utf8');
  const method = source.slice(source.indexOf('public function store('), source.indexOf('public function transition('));
  const auth = method.indexOf("$this->authorize('copyFromRejected', $original)");
  const check = method.indexOf("abort_unless($original->committee_key === $committeeKey, 422");
  const upload = method.indexOf('DocumentWorkflow::uploadDraft(');
  assert.ok(auth >= 0 && check > auth && upload > check, 'copy authorization and committee check must precede upload');
  assert.ok(method.indexOf('$folder, $original)') > upload, 'the checked source must be passed to the upload transaction');
  assert.equal(method.indexOf('DocumentWorkflow::recordCopy('), -1, 'copy audit must not run outside the upload transaction');
});
