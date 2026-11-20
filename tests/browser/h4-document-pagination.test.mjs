import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
test('workspace results retain the existing permission-scoped paginator instead of hiding later pages', () => {
  const source = read('resources/views/documents/_results.blade.php');
  assert.doesNotMatch(source, /Showing the first.*Refine search/);
  assert.match(source, /@if\(\$documents->count\(\)\)\s*<div class="document-pagination">\{\{ \$documents->links\(\) \}\}<\/div>/);
  for (const role of ['Admin', 'Member']) {
    assert.match(read(`app/Http/Controllers/${role}/DocumentController.php`), /->paginate\([^\n]*->withQueryString\(\)/);
  }
});
