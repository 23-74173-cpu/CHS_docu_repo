import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url),'utf8');
test('page scroll guidance opts in only at the reviewed bounded regions', () => {
  assert.match(read('resources/views/admin/dashboard.blade.php'), /id="dashboard-workload-help" scroll-discovery/);
  assert.match(read('resources/views/components/ui/info-popover.blade.php'), /ui-info-scroll-content" data-scroll-region/);
  assert.match(read('resources/views/documents/_folder-browser.blade.php'), /data-scroll-discovery data-scroll-reserves-space data-scroll-label="More files below"/);
  assert.match(read('resources/views/documents/_folder-browser.blade.php'), /class="folder-main" data-folder-content data-scroll-region/);
  assert.match(read('resources/views/committee-requests/_files.blade.php'), /data-scroll-discovery data-scroll-label="More preview below"/);
  assert.match(read('resources/views/committee-requests/_files.blade.php'), /data-file-scroll data-scroll-region/);
});
test('external sheets reuse the modal stack instead of defining a competing inert owner', () => {
  const modal = read('public/js/uim-confirm.js');
  assert.match(modal, /function adoptOverlay/);
  assert.match(modal, /focusBackground\(modalStack\[modalStack.length - 1\].root\)/);
  assert.match(read('public/js/pages/filter-toggle.js'), /modal.adopt\(body/);
  assert.match(read('public/js/pages/info-popover.js'), /UIMModal\?\.adopt\?\.\(panel/);
  assert.doesNotMatch(read('public/js/pages/filter-toggle.js'), /inertedElements|function restoreBackground|function focusBackground/);
});
