import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = (path) => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('foundation migration exactly matches the approved DDL without foreign keys or destructive down', () => {
    const review = source('docs/phase8-b4-audit-ledger-final-architecture-review.md');
    const expected = review.match(/```sql\n([\s\S]*?)```/)[1].trim();
    const migration = source('database/migrations/2026_11_05_230000_create_security_audit_events_table.php');
    assert.equal(migration.match(/<<<'SQL'\n([\s\S]*?)\nSQL/)[1].trim(), expected);
    assert.match(migration, /8\.0\.16/);
    assert.match(migration, /STRICT_TRANS_TABLES/);
    assert.match(migration, /function down\(\): void[\s\S]*?throw new LogicException/);
    assert.doesNotMatch(migration, /dropIfExists|DROP TABLE|TRUNCATE|FOREIGN KEY|NOT ENFORCED/);
});

test('model binds the dedicated policy and has no live attribution relations or automatic timestamps', () => {
    const model = source('app/Models/SecurityAuditEvent.php');
    assert.match(model, /#\[UsePolicy\(SecurityAuditPolicy::class\)\]/);
    assert.match(model, /\$timestamps = false/);
    assert.doesNotMatch(model, /belongsTo|SoftDeletes|Prunable/);
});

test('foundation never owns required-success commit or queues an audit write', () => {
    const writer = source('app/Services/SecurityAudit.php');
    assert.match(writer, /transactionLevel\(\)/);
    assert.match(writer, /getConnection\(\) !== \$connection/);
    assert.match(writer, /->insert\(/);
    assert.doesNotMatch(writer, /->commit\(|DB::|afterCommit|dispatch\(|insertOrIgnore|upsert|updateOrInsert|Log::/);
});

test('config supplies only nonsecret origin identity, not a bypass or new reader mapping', () => {
    const config = source('config/security-audit.php');
    assert.match(config, /SECURITY_AUDIT_ORIGIN_UUID/);
    assert.doesNotMatch(config, /enabled|bypass|retention|password|reader_roles/);
});

test('no ledger routes or global proof/error wiring are introduced', () => {
    for (const file of ['routes/web.php', 'routes/api.php', 'bootstrap/app.php', 'app/Providers/AppServiceProvider.php']) {
        let contents = source(file);
        if (file === 'bootstrap/app.php') {
            // Batch B requires secret hygiene, not a global verifier/error-audit hook.
            // Permit only these exact mandatory statements; any other occurrence fails.
            for (const statement of [
                "$middleware->trimStrings(except: ['google_form_url', 'actor_password']);",
            ]) {
                assert.equal(contents.split(statement).length - 1, 1);
                contents = contents.replace(statement, '');
            }
            const secretSafeFlash = "$exceptions->dontFlash(['actor_password', 'current_password', 'password', 'password_confirmation', 'token']);";
            assert.equal(contents.split(secretSafeFlash).length - 1, 1);
            contents = contents.replace(secretSafeFlash, '');
        }
        assert.doesNotMatch(contents, /SecurityAudit|security_audit_events|ActorStepUp|actor_password/);
    }
});
