import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const prune = readFileSync('app/Console/Commands/PruneDocumentOrphans.php', 'utf8');
const housekeeping = readFileSync('app/Console/Commands/StorageHousekeeping.php', 'utf8');

test('both scheduled cleaners refuse destructive operation without coordinated writers', () => {
  for (const source of [prune, housekeeping]) {
    assert.match(source, /if \(! \$this->option\('dry-run'\)\)/);
    assert.match(source, /return self::FAILURE/);
    assert.match(source, /writer coordination/);
    assert.doesNotMatch(source, /->delete\(|@unlink\(/);
  }
});

test('housekeeping never treats private storage or the global temp tree as disposable', () => {
  assert.doesNotMatch(housekeeping, /RecursiveDirectoryIterator|getAbsolutePath|sys_get_temp_dir\(\)|storage_path\('app\/private'\)/);
});

test('both commands use one authoritative, report-only reference inspector', () => {
  for (const source of [prune, housekeeping]) {
    assert.match(source, /DocumentOrphanInspection/);
    assert.match(source, /unreferenced candidate/);
  }
});
