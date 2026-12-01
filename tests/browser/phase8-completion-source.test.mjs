import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = file => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');

test('Metric charts replace their visual with the equivalent table while its disclosure is open', () => {
  const css = source('resources/views/layouts/base.blade.php');
  assert.match(css, /\.metric-chart:has\(>\.metric-chart-table\[open\]\)>:not\(\.metric-chart-table\)\{display:none\}/);
  const component = source('resources/views/components/ui/metric-chart.blade.php');
  assert.match(component, /class="metric-chart-show-table">View as table/);
  assert.match(component, /class="metric-chart-show-visual">View as chart/);
});

test('Member assignment UI uses monotonic indices and explicit undoable persisted removal', () => {
  const modal = source('resources/views/admin/member-modal.blade.php');
  const editor = source('public/js/pages/member-editor.js');
  const row = source('resources/views/admin/_assignment-row.blade.php');
  assert.match(modal, /data-member-editor/);
  assert.match(editor, /let nextAssignmentIndex/);
  assert.match(editor, /const index = nextAssignmentIndex\+\+/);
  assert.doesNotMatch(editor, /if \(rows\.length > 1\)/);
  assert.match(editor, /row\.dataset\.assignmentPersisted === 'true'/);
  assert.match(editor, /Undo removal/);
  assert.match(editor, /control\.disabled = removed/);
  assert.match(row, /data-assignment-index="\{\{ \$index \}\}"/);
  assert.match(row, /data-assignment-persisted/);
  assert.match(row, /data-assignment-removal-status[^>]*role="status"/);
});

test('Committee request overview dialogs live outside the card-only grid and remain shared with table actions', () => {
  const results = source('resources/views/committee-requests/_results.blade.php');
  assert.match(results, /'renderDetails' => false/);
  assert.match(results, /<\/table>[\s\S]*@include\('committee-requests\._overview', \['req' => \$request\]\)/);
  assert.match(source('resources/views/committee-requests/_card.blade.php'), /@if\(\$renderDetails \?\? true\)/);
  assert.match(source('resources/views/committee-requests/_card.blade.php'), /@include\('committee-requests\._overview'\)/);
  // Overview stays read-only while authorized actions remain on the full workspace.
  assert.doesNotMatch(source('resources/views/committee-requests/_overview.blade.php'), /role="tab(?:list|panel)?"|@include\('committee-requests\._actions'\)/);
  for (const portal of ['member', 'admin']) {
    const workspace = source(`resources/views/${portal}/committee-requests/show.blade.php`);
    assert.match(workspace, /cr-workspace/);
    assert.match(workspace, /@include\('committee-requests\._actions', \['workspaceActions' => true\]\)/);
  }
});
