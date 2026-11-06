// Source-only guard for B6 effect ordering. The database-backed Feature tests
// supply behavioral coverage; this verifies the contract without a database.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = (path) => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('copy eligibility is rechecked under lock before any upload effect', () => {
  const workflow = read('app/Services/DocumentWorkflow.php');
  const start = workflow.indexOf('public static function uploadDraft');
  const upload = workflow.slice(start, workflow.indexOf('public const TRANSITIONS', start));

  const lock = upload.indexOf('Document::visibleTo($actor)->lockForUpdate()->findOrFail($copySource->getKey())');
  const policy = upload.indexOf("authorize('copyFromRejected', $source)");
  const committee = upload.indexOf('abort_unless($source->committee_key === $committee');
  const store = upload.indexOf('$file->storeAs(');

  assert.ok(lock > 0, 'the source must be re-read under the upload transaction');
  assert.ok(policy > lock, 'source policy must be rechecked after locking');
  assert.ok(committee > policy, 'same-committee check must follow the policy check');
  assert.ok(store > committee, 'no file may be stored before the source is authorized');
});

test('copy audit commits with the draft and notification failures cannot trigger cleanup', () => {
  const workflow = read('app/Services/DocumentWorkflow.php');
  const start = workflow.indexOf('public static function uploadDraft');
  const upload = workflow.slice(start, workflow.indexOf('public const TRANSITIONS', start));

  const audit = upload.indexOf('self::writeCopyAudit($actor, $doc, $copiedFrom)');
  const returnDoc = upload.indexOf('return $doc;', audit);
  const defer = upload.indexOf('$connection->afterCommit(');
  const notify = upload.indexOf("notify(new DocumentWorkflowUpdated($doc->id, $doc->title, 'copied'))");

  assert.ok(audit > upload.indexOf('$file->storeAs('), 'the copy link must be written with the draft');
  assert.ok(returnDoc > audit, 'the audit must be inside the transaction return');
  assert.ok(defer > audit && defer < returnDoc, 'register delivery on the owning outermost commit');
  assert.ok(notify > defer, 'only the after-commit callback may notify');
  assert.ok(upload.indexOf('report($e)', notify) > notify, 'notification failure must not fail a committed draft');

  const helper = workflow.slice(workflow.indexOf('private static function writeCopyAudit'));
  assert.ok(helper.includes('DocumentActivity::COPIED'));
  assert.equal(workflow.indexOf('public static function recordCopy'), -1, 'no second non-atomic audit path');
});

test('cleanup requires a callback failure and confirmed rollback on the original PDO', () => {
  const workflow = read('app/Services/DocumentWorkflow.php');
  const start = workflow.indexOf('public static function uploadDraft');
  const upload = workflow.slice(start, workflow.indexOf('public const TRANSITIONS', start));
  const cleanup = upload.indexOf("Storage::disk('documents')->delete($stored)");
  for (const check of [
    '$callbackFailure === $e',
    '$connection->transactionLevel() === 0',
    '$connection->getRawPdo() === $pdo',
    '! $pdo->inTransaction()',
  ]) {
    assert.ok(upload.indexOf(check) > 0 && upload.indexOf(check) < cleanup, check);
  }
  assert.match(upload, /if \(\$rolledBack\)/, 'ambiguous commit or rollback must preserve bytes');
  assert.match(upload, /\}, 1\)/, 'no automatic replay of the upload transaction');
});

test('account-create retry guidance asks for reconciliation, not a blind retry', () => {
  const modal = read('resources/views/admin/member-modal.blade.php');
  assert.match(modal, /refresh Members before retrying/i);
  assert.match(modal, /account may already exist/i);
});
