import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
test('dashboard guidance uses one consolidated info control, including KPI definitions', () => {
  const view = read('resources/views/admin/dashboard.blade.php');
  assert.match(view, /label="About this dashboard"/);
  assert.equal([...view.matchAll(/<x-ui.info-popover\b/g)].length, 1);
  assert.equal([...view.matchAll(/<x-ui.stat-card\b/g)].length, 11);
  assert.ok([...view.matchAll(/<x-ui.stat-card\b[^>]*\/>/g)].every(match => match[0].includes(':show-info="false"')));
  assert.match(read('resources/views/components/ui/stat-card.blade.php'), /'showInfo' => true/);
  assert.match(view, /Audit trail/);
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
