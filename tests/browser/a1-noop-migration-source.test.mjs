// Offline only. Real lock algorithm in a sandbox-only namespace; PHP/preflight
// dispatches are fake. Pure PHP guards never load Laravel or connect to a database.
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { copyFileSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { after, test } from 'node:test';

const root = path.resolve(import.meta.dirname, '../..');
const work = mkdtempSync('/tmp/opencode/a1-noop-offline-');
after(() => rmSync(work, { recursive: true, force: true }));
const mode = '--a1-noop-migration';
const migration = '2026_11_05_220000_create_security_audit_events_mariadb';

function sandbox() {
  const directory = mkdtempSync(path.join(work, 'tree-'));
  mkdirSync(path.join(directory, 'scripts/qa'), { recursive: true });
  mkdirSync(path.join(directory, 'bin'));
  mkdirSync(path.join(directory, 'locks'), { mode: 0o700 });
  for (const name of ['prepare-browser-write.sh', 'a1-noop-migration.php']) {
    copyFileSync(path.join(root, 'scripts/qa', name), path.join(directory, 'scripts/qa', name));
  }
  copyFileSync(path.join(root, 'scripts/qa/qa-instance-lock.py'), path.join(directory, 'scripts/qa/lock-original.py'));
  // Only the storage directory is substituted. Mode/descriptor/device/inode,
  // contention, exec inheritance and no-upgrade/downgrade logic are unchanged.
  writeFileSync(path.join(directory, 'scripts/qa/qa-instance-lock.py'), `import os, runpy, sys
from pathlib import Path
root = Path(__file__).resolve().parents[2]
with open(root / 'calls', 'a') as log:
    log.write('lock ' + ' '.join(sys.argv[1:4]) + '\\n')
scope = runpy.run_path(str(root / 'scripts/qa/lock-original.py'), run_name='offline_lock')
def storage():
    return os.open(root / 'locks', os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
scope['main'].__globals__['storage'] = storage
try:
    scope['main'](sys.argv[1:])
except (OSError, ValueError, KeyError):
    print('Refusing sandbox instance lock', file=sys.stderr)
    sys.exit(2)
`);
  writeFileSync(path.join(directory, 'scripts/qa/preflight.sh'), `#!/bin/bash
echo preflight >> '${directory}/calls'
exit "\${FAKE_PREFLIGHT_STATUS:-0}"
`, { mode: 0o700 });
  writeFileSync(path.join(directory, 'bin/php'), `#!/bin/bash
echo "php $(basename "$1")" >> '${directory}/calls'
/usr/bin/python3 -I '${directory}/scripts/qa/qa-instance-lock.py' verify exclusive 3316 || exit 2
exit "\${FAKE_PHP_STATUS:-0}"
`, { mode: 0o700 });
  return { directory, runner: path.join(directory, 'scripts/qa/prepare-browser-write.sh'), lock: path.join(directory, 'scripts/qa/qa-instance-lock.py') };
}

function environment(box, overrides = {}) {
  return {
    PATH: `${box.directory}/bin:/usr/bin:/bin`,
    APP_ENV: 'testing', DB_CONNECTION: 'mysql', DB_HOST: '127.0.0.1', DB_PORT: '3316',
    BROWSER_DB_HOST: '127.0.0.1', BROWSER_DB_PORT: '3316',
    DB_DATABASE: 'test_uim_qa3316_browser_write', BROWSER_DB_DATABASE: 'test_uim_qa3316_browser_write',
    UIM_QA_BROWSER_WRITE_DB: 'test_uim_qa3316_browser_write', UIM_TEST_DISPOSABLE_DB: 'test_uim_qa3316_browser_write',
    DB_USERNAME: 'uim_qa_browser_write', BROWSER_DB_USERNAME: 'uim_qa_browser_write', UIM_QA_BROWSER_WRITE_USERNAME: 'uim_qa_browser_write',
    DB_PASSWORD: 'synthetic-only', BROWSER_DB_PASSWORD: 'synthetic-only', DB_URL: '', DB_SOCKET: '', DATABASE_URL: '',
    UIM_QA_ROLE: 'browser-write', UIM_UNIFIED_QA: '1', UIM_QA_ALLOW_BROWSER_FIXTURES: '1',
    UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION: '1', UIM_QA_ALLOW_A1_NOOP_MIGRATION: '1',
    UIM_QA_PORT: '3316', UIM_QA_EXPECTED_PORT: '3316', UIM_QA_MYSQL_VERSION: '8.0.45',
    UIM_QA_SERVER_UUID: 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c', UIM_QA_EXPECTED_CURRENT_USER: 'uim_qa_browser_write@%',
    ...overrides,
  };
}

function calls(box) {
  const file = path.join(box.directory, 'calls');
  return existsSync(file) ? readFileSync(file, 'utf8').trim().split('\n') : [];
}

function run(box, overrides = {}, args = [mode]) {
  const result = spawnSync('/bin/bash', [box.runner, ...args], { env: environment(box, overrides), encoding: 'utf8' });
  return { ...result, calls: calls(box) };
}

test('bounded mode acquires exclusive once and verifies it through fake PHP dispatch', () => {
  const box = sandbox();
  const r = run(box);
  assert.equal(r.status, 0, r.stderr);
  assert.deepEqual(r.calls, ['lock acquire exclusive 3316', 'lock verify exclusive 3316', 'preflight',
    'php a1-noop-migration.php', 'lock verify exclusive 3316']);
});

test('an inherited exclusive lock is verified, never acquired again', () => {
  const box = sandbox();
  const r = spawnSync('/usr/bin/python3', ['-I', box.lock, 'acquire', 'exclusive', '3316', '--', '/bin/bash', box.runner, mode],
    { env: environment(box), encoding: 'utf8' });
  assert.equal(r.status, 0, r.stderr);
  assert.equal(calls(box).filter((line) => line.includes('acquire')).length, 1);
  assert.equal(calls(box).includes('preflight'), true);
});

test('an inherited shared lock is refused before preflight; no upgrade occurs', () => {
  const box = sandbox();
  const r = spawnSync('/usr/bin/python3', ['-I', box.lock, 'acquire', 'shared', '3316', '--', '/bin/bash', box.runner, mode],
    { env: environment(box), encoding: 'utf8' });
  assert.equal(r.status, 2);
  assert.deepEqual(calls(box), ['lock acquire shared 3316', 'lock verify exclusive 3316']);
});

for (const holder of ['shared', 'exclusive']) {
  test(`a competing ${holder} holder blocks acquisition before preflight`, () => {
    const box = sandbox();
    const r = spawnSync('/usr/bin/python3', ['-I', box.lock, 'acquire', holder, '3316', '--', '/bin/bash', '-c',
      'unset UIM_QA_INSTANCE_LOCK_FD; exec /bin/bash "$1" "$2"', 'offline', box.runner, mode],
    { env: environment(box), encoding: 'utf8' });
    assert.equal(r.status, 2);
    assert.equal(calls(box).some((line) => /preflight|^php /.test(line)), false);
  });
}

for (const [label, overrides] of Object.entries({
  approval: { UIM_QA_ALLOW_A1_NOOP_MIGRATION: '' },
  migration: { UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION: '' },
  fixtures: { UIM_QA_ALLOW_BROWSER_FIXTURES: '' },
  reset: { UIM_QA_ALLOW_BROWSER_WRITE_RESET: '1' },
  seed: { UIM_QA_ALLOW_BROWSER_WRITE_SEED: '1' },
  role: { UIM_QA_ROLE: 'browser' },
  driver: { DB_CONNECTION: 'mariadb' },
  production: { APP_ENV: 'production' },
  host: { DB_HOST: '192.0.2.1' },
  port: { DB_PORT: '3306', UIM_QA_EXPECTED_PORT: '3306' },
  uuid: { UIM_QA_SERVER_UUID: 'wrong' },
  account: { DB_USERNAME: 'other', BROWSER_DB_USERNAME: 'other', UIM_QA_BROWSER_WRITE_USERNAME: 'other' },
  'protected schema': { DB_DATABASE: 'chs_uim_test', BROWSER_DB_DATABASE: 'chs_uim_test', UIM_QA_BROWSER_WRITE_DB: 'chs_uim_test' },
  'persistent schema': { DB_DATABASE: 'test_uim_qa3316_browser', BROWSER_DB_DATABASE: 'test_uim_qa3316_browser', UIM_QA_BROWSER_WRITE_DB: 'test_uim_qa3316_browser' },
  'disposable marker': { UIM_TEST_DISPOSABLE_DB: 'test_uim_other' },
  'password mismatch': { BROWSER_DB_PASSWORD: 'different-synthetic' },
  'URL override': { DB_URL: 'synthetic-url' },
  'socket override': { DB_SOCKET: '/synthetic-socket' },
  'preflight bypass branch': { UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET: '1' },
})) {
  test(`refuses ${label} before acquiring a lock or dispatching PHP`, () => {
    const r = run(sandbox(), overrides);
    assert.equal(r.status, 2);
    assert.deepEqual(r.calls, []);
  });
}

test('unknown arguments and arbitrary migration paths cannot select a broader path', () => {
  for (const args of [[], ['--path=other.php'], [mode, '--seed'], [mode, '--path=other.php'], ['--a1-noop-migration=other']]) {
    const r = run(sandbox(), {}, args);
    assert.equal(r.status, 2);
    assert.deepEqual(r.calls, []);
  }
});

test('forged lock descriptors and cached config refuse without preflight', () => {
  const box = sandbox();
  let r = run(box, { UIM_QA_INSTANCE_LOCK_FD: '9999' });
  assert.equal(r.status, 2);
  assert.deepEqual(r.calls, ['lock verify exclusive 3316']);
  const cached = sandbox();
  writeFileSync(path.join(cached.directory, 'cached.php'), 'synthetic');
  r = run(cached, { APP_CONFIG_CACHE: path.join(cached.directory, 'cached.php') });
  assert.equal(r.status, 2);
  assert.deepEqual(r.calls, []);
});

test('preflight failure and helper failure never fall back or retry', () => {
  let r = run(sandbox(), { FAKE_PREFLIGHT_STATUS: '2' });
  assert.equal(r.status, 2);
  assert.equal(r.calls.some((line) => line.startsWith('php ')), false);
  r = run(sandbox(), { FAKE_PHP_STATUS: '2' });
  assert.equal(r.status, 2);
  assert.deepEqual(r.calls.filter((line) => line.startsWith('php ')), ['php a1-noop-migration.php']);
});

test('pure guards pin source, exact pending selection, target/grants and post-state', () => {
  const php = `
    require $argv[1];
    $env = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    function rejects($f) {try {$f();} catch (RuntimeException $e) {return;} throw new RuntimeException('Expected refusal');}
    A1NoopMigration::assertEnvironment($env);
    foreach (['DB_DATABASE'=>'chs_uim_test','DB_CONNECTION'=>'mariadb','UIM_QA_ALLOW_BROWSER_WRITE_RESET'=>'1','UIM_QA_ALLOW_BROWSER_WRITE_SEED'=>'1','DB_PASSWORD'=>'','BROWSER_DB_PASSWORD'=>'mismatch'] as $k=>$v) {
      $bad=$env; $bad[$k]=$v; rejects(fn()=>A1NoopMigration::assertEnvironment($bad));
    }
    $name=A1NoopMigration::MIGRATION;
    $history=[['id'=>5,'migration'=>'baseline','batch'=>2]];
    A1NoopMigration::assertPending(['baseline',$name],$history);
    rejects(fn()=>A1NoopMigration::assertPending(['baseline',$name,'unapproved'],$history));
    rejects(fn()=>A1NoopMigration::assertPending(['baseline'],$history));
    rejects(fn()=>A1NoopMigration::assertPending(['baseline',$name],[]));
    rejects(fn()=>A1NoopMigration::assertPending(['baseline',$name],[...$history,['id'=>6,'migration'=>$name,'batch'=>3]]));
    $id=[A1NoopMigration::DATABASE,A1NoopMigration::USERNAME.'@%','8.0.45',A1NoopMigration::UUID];
    $q=chr(96);$account=$q.'uim_qa_browser_write'.$q.'@'.$q.'%'.$q;
    $grants=['GRANT USAGE ON *.* TO '.$account,'GRANT ALL PRIVILEGES ON '.$q.'test_uim_qa3316_browser_write'.$q.'.* TO '.$account];
    $roles=['active'=>'NONE','mandatory'=>'','partial_revokes'=>0];
    A1NoopMigration::assertIdentity($id,$grants,$roles);
    $bad=$id;$bad[0]='chs_uim_test';rejects(fn()=>A1NoopMigration::assertIdentity($bad,$grants,$roles));
    rejects(fn()=>A1NoopMigration::assertIdentity($id,[...$grants,'GRANT ALL ON *.*'],$roles));
    rejects(fn()=>A1NoopMigration::assertIdentity($id,$grants,['active'=>'role','mandatory'=>'','partial_revokes'=>0]));
    $before=['history'=>$history,'ddl'=>['users'=>'DDL','migrations'=>'DDL'],'counts'=>['users'=>3,'migrations'=>1]];
    $after=$before;$after['history'][]=['id'=>9,'migration'=>$name,'batch'=>3];$after['counts']['migrations']=2;
    A1NoopMigration::assertAfter($before,$after);
    $bad=$after;$bad['history'][0]['migration']='rewritten';rejects(fn()=>A1NoopMigration::assertAfter($before,$bad));
    $bad=$after;$bad['history'][1]['migration']='wrong';rejects(fn()=>A1NoopMigration::assertAfter($before,$bad));
    $bad=$after;$bad['ddl']['users']='changed';rejects(fn()=>A1NoopMigration::assertAfter($before,$bad));
    $bad=$after;$bad['counts']['users']=4;rejects(fn()=>A1NoopMigration::assertAfter($before,$bad));
    rejects(fn()=>A1NoopMigration::assertAfter($before,$before));
    A1NoopMigration::assertSource($argv[2]);
    rejects(fn()=>A1NoopMigration::assertSource($argv[3]));
    echo 'pure guards PASS';
  `;
  const altered = path.join(work, migration + '.php');
  writeFileSync(altered, readFileSync(path.join(root, 'database/migrations', migration + '.php'), 'utf8') + '\n// drift\n');
  const r = spawnSync('php', ['-n', '-r', php, path.join(root, 'scripts/qa/a1-noop-migration.php'),
    path.join(root, 'database/migrations', migration + '.php'), altered],
  { env: { PATH: process.env.PATH }, input: JSON.stringify(environment(sandbox())), encoding: 'utf8' });
  assert.equal(r.status, 0, r.stderr);
  assert.equal(r.stdout, 'pure guards PASS');
});

test('the PHP child verifies its inherited descriptor with the real verifier and never upgrades shared', () => {
  const binary = spawnSync('php', ['-n', '-r', 'echo PHP_BINARY;'], { env: { PATH: process.env.PATH }, encoding: 'utf8' });
  assert.equal(binary.status, 0);
  assert.ok(path.isAbsolute(binary.stdout));
  const code = `require $argv[1];
    try {
      (new ReflectionMethod(A1NoopMigration::class, 'verifyLock'))->invoke(null, $argv[2]);
      echo 'verified';
    } catch (Throwable $error) {exit(2);}`;
  for (const mode of ['exclusive', 'shared']) {
    const box = sandbox();
    const r = spawnSync('/usr/bin/python3', ['-I', box.lock, 'acquire', mode, '3316', '--', binary.stdout,
      '-n', '-r', code, path.join(root, 'scripts/qa/a1-noop-migration.php'), box.directory],
    { env: { PATH: '/usr/bin:/bin' }, encoding: 'utf8' });
    assert.equal(r.status, mode === 'exclusive' ? 0 : 2, r.stderr);
    assert.equal(r.stdout, mode === 'exclusive' ? 'verified' : '');
    assert.deepEqual(calls(box), [`lock acquire ${mode} 3316`, 'lock verify exclusive 3316']);
  }
});

test('bounded helper has no application boot, repository installation or arbitrary command fallback', () => {
  const source = readFileSync(path.join(root, 'scripts/qa/a1-noop-migration.php'), 'utf8');
  assert.doesNotMatch(source, /bootstrap\/app\.php|Artisan::|createRepository\(|migrate:fresh|db:seed|schema:load/);
  assert.equal(source.match(/\$migrator->run\(/g).length, 1);
  assert.ok(source.includes("$migrator->run([$path], ['step' => false, 'pretend' => false])"));
  assert.ok(source.includes('Connection loss refuses replay.'));
  assert.ok(source.indexOf('self::verifyLock($root);') < source.indexOf("require $root.'/vendor/autoload.php'"));
  assert.ok(source.indexOf('self::assertPending(') < source.indexOf('$migrator->run('));
  assert.ok(source.includes('self::assertAfter($before, self::snapshot($connection))'));
});
