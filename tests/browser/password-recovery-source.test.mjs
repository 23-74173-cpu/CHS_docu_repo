import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const routes = read('routes/web.php');
const recovery = read('app/Services/PasswordRecovery.php');
const assisted = read('app/Services/ProtectedAdministration.php');
const config = read('config/password-recovery.php');
const auth = read('config/auth.php');
const migration = read('database/migrations/2026_11_30_120000_allow_email_verified_password_reset_audit.php');
const feature = read('tests/Feature/PasswordRecoveryTest.php');

assert.match(routes, /Route::get\('\/forgot-password'.*name\('password\.request'\)/);
assert.match(routes, /Route::post\('\/forgot-password'.*throttle:5,1.*name\('password\.email'\)/);
assert.match(routes, /Route::get\('\/reset-password\/\{token\}'.*name\('password\.reset'\)/);
assert.match(routes, /Route::post\('\/reset-password\/\{token\}'.*throttle:10,1.*name\('password\.update'\)/);
assert.match(routes, /accounts\/\{account\}\/password.*name\('accounts\.password\.reset'\)/);
assert.match(auth, /'expire'\s*=>\s*30/);
assert.match(config, /env\('UIM_PASSWORD_RECOVERY_ENABLED', false\)/);
assert.match(recovery, /email_verified_at !== null/);
assert.match(recovery, /\$broker->tokenExists\(\$user, \$credentials\['token'\]\)/);
assert.match(recovery, /lockForUpdate\(\)/);
assert.match(recovery, /AccountSession::markRevoked\(\$user\)/);
assert.match(recovery, /CredentialPasswordReset/);
assert.match(assisted, /email_verified_at === null/);
assert.match(assisted, /scope->protect\(SecurityAuditAction::CredentialPasswordReset/);
assert.match(assisted, /AccountSession::markRevoked\(\$account\)/);
assert.match(migration, /email_reset_token/);
assert.match(migration, /DROP CONSTRAINT/);
assert.match(migration, /DROP CHECK/);
assert.match(migration, /function down\(\): void[\s\S]*throw new LogicException/);
assert.match(feature, /Notification::fake\(\)/);
assert.match(feature, /assertStringStartsWith\('revoked:'/);

console.log('PASS: password recovery routes, eligibility, one-use audit, session revocation, admin assistance, disabled switch and fake-mail coverage are source-wired');
