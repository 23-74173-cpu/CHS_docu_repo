// Guards the required final persisted completion step in every committee journey.
// Text-only; never boots the browser harness or touches a database.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const workflow = readFileSync(new URL('./all-committee-workflow.mjs', import.meta.url), 'utf8');

test('every committee journey reaches persisted completion after its FO approval', () => {
  assert.match(workflow, /async function completeRequest\(page, committee\)/);
  assert.match(workflow, /Mark completed/);
  assert.match(workflow, /Mark request completed\?/);
  assert.match(workflow, /completion persists after reloading the detail page/);
  const decideLoop = workflow.indexOf('for (const committee of COMMITTEES) {\n    await decide(approver, committee);');
  const completionLoop = workflow.indexOf('for (const committee of COMMITTEES) {\n    await completeRequest(submitter, committee);');
  assert.ok(decideLoop >= 0 && completionLoop > decideLoop, 'completion follows approval for the full committee set');
});
