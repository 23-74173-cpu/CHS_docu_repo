// Offline H0 selection guards; no application boot, seeding, storage or network.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('client demo entry is isolated, never production provisioning or a default seeder', () => {
    const entry = source('database/seeders/ClientDemoSeeder.php');
    for (const text of ["app()->environment('testing')", "private const DATABASE = 'uim_client_demo_disposable'", "config('queue.default') !== 'sync'", "config('session.driver') !== 'array'", "config('cache.default') !== 'array'", "config('mail.default') !== 'log'", "Storage::disk('documents')->path('')", 'client-demo-manifest.json']) {
        assert.ok(entry.includes(text), text);
    }
    assert.doesNotMatch(source('database/seeders/DatabaseSeeder.php'), /ClientDemoSeeder/);
    assert.match(entry, /\$this->assertIsolatedTarget\(\);[\s\S]*\$this->call\(DemoDataSeeder::class\)/);
});

test('existing demo targets still need a trusted approval and production stays denied', () => {
    const seeder = source('database/seeders/DemoDataSeeder.php');
    const config = source('config/demo.php');
    assert.match(config, /'existing_target_approval_validated' => false/);
    assert.doesNotMatch(config, /'existing_target_approval_validated' => env\(/);
    assert.match(seeder, /in_array\(\$environment, \['local', 'testing'\], true\)/);
    assert.match(seeder, /config\('demo.existing_target_approval_validated'\) === true/);
    assert.match(source('tests/Feature/DemoDataSeederTest.php'), /assertFalse\(DemoDataSeeder::allowedEnvironment\('local', 'chs_uim'\)\)/);
});

test('demo scenarios retain Project Head submission and an independently assigned reviewer', () => {
    const seeder = source('database/seeders/DemoDataSeeder.php');
    for (const text of ['CommitteeRequests::submitForReview($request, $head, (int) $reviewer->id)', 'CommitteeRequests::completeReview($request, $reviewer, $officer->id', 'DocumentWorkflow::submit($head, $document, (int) $reviewer->id)', 'DocumentWorkflow::forwardToApproval($reviewer, $document', 'DocumentWorkflow::resubmit($head, $document, (int) $reviewer->id)']) {
        assert.ok(seeder.includes(text), text);
    }
    assert.doesNotMatch(seeder, /CommitteeRequests::claimReview\(\$request, \$head\)/);
});

test('demo ownership and storage collisions refuse instead of overwriting unrelated records', () => {
    const seeder = source('database/seeders/DemoDataSeeder.php');
    assert.match(seeder, /\$decoded\['_format'\] \?\? null\) !== 2/);
    assert.match(seeder, /\$decoded\['_database'\] \?\? null\) !== DB::connection\(\)->getDatabaseName\(\)/);
    assert.match(seeder, /\$this->assertOwned\('users', \$existingUser->id\)/);
    assert.match(seeder, /\$this->assertOwned\('documents', \$document->id\)/);
    assert.match(seeder, /exists\(\$document->stored_path\) && ! \$this->fileIsOwned\(\$document->stored_path\)/);
    assert.match(seeder, /finally\s*\{[\s\S]*Carbon::setTestNow\(\$testNow\)/);
});

test('demo removal validates the manifest database and includes retained version records', () => {
    const remove = source('app/Console/Commands/DemoRemove.php');
    const environment = remove.indexOf('DemoDataSeeder::ensureDemoEnvironment()');
    const mutation = remove.indexOf('DB::transaction(');
    assert.ok(environment >= 0 && mutation > environment);
    assert.match(remove, /\$manifest\['_database'\] \?\? null\) !== DB::connection\(\)->getDatabaseName\(\)/);
    assert.match(remove, /\$model\(DocumentVersion::class, 'document_versions'\)/);
    assert.match(remove, /! str_starts_with\(\$table, '_'\)/);
});

test('landing drawer has a distinct close control while keeping inert and focus-return paths', () => {
    const view = source('resources/views/uim-alternative.blade.php');
    assert.match(view, /id="drawerClose" type="button" aria-label="Close navigation"/);
    assert.match(view, /drawerClose.addEventListener\("click", function\(\)\{ closeMenu\(true\); \}\)/);
    assert.match(view, /if\(drawerClose\) drawerClose.focus\(\{ preventScroll: true \}\)/);
    assert.match(view, /querySelectorAll\("\.site-header, #main, \.site-footer, \.utility"\)/);
    assert.match(view, /function setPageInert\(on\)/);
    assert.match(view, /burger.focus\(/);
});

test('newer dashboard and unpinned-share audit fixes survive selection', () => {
    const dashboard = source('app/Http/Controllers/Member/DashboardController.php');
    assert.match(dashboard, /read-only request overview/);
    assert.doesNotMatch(dashboard, /committeeMemberReviewerOptions/);
    assert.match(source('app/Support/ProtectedGrantState.php'), /\$share->document_version_id === null \? null : \(string\) \$share->document_version_id/);
    assert.match(source('app/Enums/SecurityAuditAction.php'), /'version_id' => '\?id'/);
});
