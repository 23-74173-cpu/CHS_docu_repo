import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
test('workload guidance is behind its own named info control, not repeated inline', () => {
  const view = read('resources/views/admin/dashboard.blade.php');
  assert.match(view, /label="About committee workload"/);
  assert.doesNotMatch(view, /title="Committee workload" subtitle=/);
  assert.doesNotMatch(view, /<x-slot:help>/);
});
test('audit pagination uses its own parameter and preserves dashboard filters', () => {
  assert.match(read('resources/views/admin/dashboard.blade.php'), /\$activityPagination->links\(\)/);
  const metrics = read('app/Services/DashboardMetrics.php');
  assert.match(metrics, /simplePaginate\(6, \['\*'\], 'activity_page'\)/);
  assert.match(metrics, /withQueryString\(\)->fragment\('dashboard-audit-trail'\)/);
  assert.match(metrics, /orderByDesc\('created_at'\)->orderByDesc\('source'\)->orderByDesc\('id'\)/);
});
