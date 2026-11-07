import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('dashboard workload is bars-only and has no committee visibility controls', () => {
  const view = read('resources/views/admin/dashboard.blade.php');
  assert.doesNotMatch(view, /data-workload-view-button|data-workload-all-toggle|data-workload-filter|data-workload-view-panel="table"/);
  assert.match(view, /data-workload-range/);
  assert.match(view, /@include\('admin\._workload-bars', \['rows' => \$allWorkloadRows/);
});

test('zero-work committees render visibly and historical storage cannot hide them', () => {
  const bars = read('resources/views/admin/_workload-bars.blade.php');
  assert.match(bars, /@foreach\(\$rows as \$committeeKey => \$row\)/);
  assert.match(bars, /data-workload-open="false">/);
  assert.doesNotMatch(bars, /data-workload-open="false"[^>]*\bhidden\b/);
  const script = read('public/js/pages/dashboard-workload.js');
  assert.doesNotMatch(script, /localStorage|settings\.hidden|settings\.showAll/);
  assert.match(script, /rows\.forEach\(function \(row\) \{ row\.hidden = false; \}\)/);
  assert.match(script, /listeners\.abort\(\)/);
});
