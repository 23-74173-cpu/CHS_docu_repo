import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = (path) => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('CMS cleanup preserves every asset still referenced by draft or published content', () => {
  const content = read('app/Services/UimContent.php');
  const cleanup = content.slice(content.indexOf('public static function deleteStoredFile'));
  assert.match(cleanup, /SiteContent::query\(\)->get\(\['draft', 'published'\]\)/);
  assert.match(cleanup, /referencesMediaPath\(\$content->draft, \$path\)/);
  assert.match(cleanup, /referencesMediaPath\(\$content->published, \$path\)/);
  assert.ok(cleanup.indexOf('referencesMediaPath($content->published, $path)') < cleanup.indexOf("Storage::disk('public')->delete($relative)"));
  assert.ok(cleanup.includes("str_starts_with($path, '/storage/'.self::IMAGE_DIR.'/')"));
});

test('CMS row mutations mark their owning draft dirty and use unsaved wording', () => {
  const members = read('public/js/pages/committee-rows.js');
  const navigation = read('public/js/pages/navigation-rows.js');
  const shared = read('public/js/ui.js');
  for (const source of [members, navigation]) {
    assert.match(source, /dispatchEvent\(new Event\('uim:dirty'/);
    assert.match(source, /markDirty\(\);/);
    assert.match(source, /unsaved draft/);
    assert.match(source, /Undo removal of/);
    assert.match(source, /Undo restores the unsaved row/);
  }
  assert.match(shared, /document\.addEventListener\('uim:dirty'/);
  assert.match(shared, /data-dirty-submitting/);
  assert.doesNotMatch(shared, /setDirty\(form\.hasAttribute\('data-track-dirty'\) \? form : null, false\)/);
});

test('image action responses distinguish draft changes from live publication and cleanup warnings', () => {
  const controller = read('app/Http/Controllers/Admin/ImageController.php');
  assert.match(controller, /Publish separately to update the live site/);
  assert.match(controller, /The previous file could not be cleaned up; do not repeat/);
  assert.ok(controller.includes('catch (\\Throwable $exception)'));
});
