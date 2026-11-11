// Source/sandbox guard: the PHPUnit QA runner relocates ALL Laravel storage to its
// disposable /tmp tree before Laravel boots, and its cleanup can only remove that tree.
// Runs only the storage block in bash; no database, artisan, PHPUnit or secrets.
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { test } from 'node:test';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const runner = source('scripts/qa/test-phpunit.sh');
const at = needle => {
  const index = runner.indexOf(needle);
  assert.notEqual(index, -1, `runner contains ${needle}`);
  return index;
};

test('storage relocation is exported before the first Laravel process and after the containment guard', () => {
  const mktemp = at('mktemp -d /tmp/uim-qa-uat.XXXXXXXXXX');
  const guard = at("fail 'temporary QA storage is not an isolated /tmp directory'");
  const trap = at("trap 'rm -rf -- \"$UIM_QA_UAT_STORAGE_PATH\"' EXIT");
  const exported = at('export LARAVEL_STORAGE_PATH="$UIM_QA_UAT_STORAGE_PATH"');
  const views = at('export VIEW_COMPILED_PATH="$UIM_QA_UAT_STORAGE_PATH/framework/views"');
  const migrate = at('php artisan migrate:fresh');
  const phpunit = at('vendor/bin/phpunit "$@"');
  assert.ok(mktemp < guard && guard < trap, 'refuse before the cleanup trap can exist');
  assert.ok(trap < exported && exported < migrate && views < migrate && exported < phpunit, 'exported before Laravel boots');
  assert.ok(at('"$ROOT/scripts/qa/preflight.sh"') < mktemp, 'preflight still precedes any storage or database work');
  const removals = runner.split('\n').filter(line => !/^\s*#/.test(line) && /\brm\s+-/.test(line));
  assert.deepEqual(removals.map(line => line.trim()), ["trap 'rm -rf -- \"$UIM_QA_UAT_STORAGE_PATH\"' EXIT"], 'single cleanup, scoped to the mktemp variable');
  assert.match(source('bootstrap/app.php'), /Env::get\('LARAVEL_STORAGE_PATH'\)[\s\S]*useStoragePath\(\$storagePath\)/);
  assert.doesNotMatch(source('phpunit.xml'), /LARAVEL_STORAGE_PATH|VIEW_COMPILED_PATH/, 'phpunit.xml must not override the runner');
  for (const directory of ['app/public', 'framework/cache/data', 'framework/cache/locks', 'framework/sessions', 'framework/views', 'logs']) {
    assert.ok(runner.includes(directory), `creates ${directory}`);
  }
});

// The exact runner lines from mktemp through the exports, executed alone.
const block = runner.slice(runner.indexOf('export UIM_QA_UAT_STORAGE_PATH='), runner.indexOf('export VIEW_COMPILED_PATH=')).concat(
  runner.slice(runner.indexOf('export VIEW_COMPILED_PATH='), runner.indexOf('\n', runner.indexOf('export VIEW_COMPILED_PATH=')) + 1));

test('sandboxed storage block builds an isolated tree and its trap removes only that tree', () => {
  const script = `set -euo pipefail
fail() { printf 'refused: %s\\n' "$1" >&2; exit 2; }
ROOT=${JSON.stringify(process.cwd())}
${block}
printf '%s\\n' "$LARAVEL_STORAGE_PATH" "$VIEW_COMPILED_PATH"
for d in app/private/documents app/public framework/cache/data framework/cache/locks framework/sessions framework/views logs; do
  [[ -d "$LARAVEL_STORAGE_PATH/$d" ]] || { echo "missing $d"; exit 3; }
done
stat -c '%a' "$LARAVEL_STORAGE_PATH" "$LARAVEL_STORAGE_PATH/logs" "$LARAVEL_STORAGE_PATH/framework/views"
`;
  const out = execFileSync('/bin/bash', ['-c', script], { encoding: 'utf8' }).trim().split('\n');
  const [storage, views, rootMode, logsMode, viewsMode] = out;
  assert.match(storage, /^\/tmp\/uim-qa-uat\.[A-Za-z0-9]{10}$/);
  assert.equal(views, `${storage}/framework/views`);
  assert.deepEqual([rootMode, logsMode, viewsMode], ['700', '700', '700']);
  assert.equal(existsSync(storage), false, 'EXIT trap removed the disposable tree');
  assert.ok(existsSync(new URL('../../storage', import.meta.url)), 'checkout storage/ untouched');
});

test('containment guard refuses a non-/tmp or symlinked path before any trap is installed', () => {
  const guarded = block.replace('"$(mktemp -d /tmp/uim-qa-uat.XXXXXXXXXX)"', '"$UIM_FAKE"');
  for (const fake of [process.cwd() + '/storage', '/tmp']) {
    const script = `set -euo pipefail
fail() { printf 'refused: %s\\n' "$1" >&2; exit 2; }
ROOT=${JSON.stringify(process.cwd())}
UIM_FAKE=${JSON.stringify(fake)}
${guarded}`;
    let status = 0;
    try { execFileSync('/bin/bash', ['-c', script], { stdio: 'pipe' }); } catch (error) { status = error.status; }
    assert.equal(status, 2, `refuses ${fake}`);
    assert.ok(existsSync(fake), `${fake} survives the refusal`);
  }
});
