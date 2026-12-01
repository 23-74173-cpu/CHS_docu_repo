import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const launcher = readFileSync('scripts/qa/qa3316-batch-d-functional.py', 'utf8');
const runner = readFileSync('scripts/qa/test-phpunit.sh', 'utf8');

test('owner approval pins the launcher and guarded execution sources before credentials are read', () => {
  assert.ok(launcher.indexOf('def verify_approval') < launcher.indexOf('def launch('));
  assert.match(launcher, /sys\.stdin\.isatty\(\)/);
  assert.match(launcher, /APPROVE CHS BATCH D FUNCTIONAL QA LAUNCHER/);
  assert.match(launcher, /PINNED_SOURCES/);
  assert.match(launcher, /sys\.stdin\.isatty\(\) and sys\.stdout\.isatty\(\)/);
  assert.doesNotMatch(launcher, /open\("\/dev\/tty"/);
  const launch = launcher.slice(launcher.indexOf('def launch('), launcher.indexOf('def main('));
  assert.ok(launch.indexOf('verify_approval()') < launch.indexOf('read_private_file(SECRET_DIR, HANDOFF)'));
  assert.match(launcher, /test-phpunit\.sh/);
  assert.doesNotMatch(launcher, /source .*credentials\.env|\. .*credentials\.env/);
});

test('first owner approval accepts an absent record and rejects only a pre-existing record', () => {
  const approval = launcher.slice(launcher.indexOf('def store_approval'), launcher.indexOf('def approve'));
  assert.match(approval, /except FileNotFoundError:\s*pass/);
  assert.match(approval, /approval record already exists/);
  assert.doesNotMatch(approval, /require\([^\n]*approval[^\n]*exists/i);
});

test('handoff parse refusals name line and category only, never a value', () => {
  assert.match(launcher, /handoff line \{line_number\}: invalid assignment/);
  assert.match(launcher, /handoff line \{line_number\}: duplicate key/);
  assert.match(launcher, /handoff line \{line_number\}: invalid UTF-8/);
  const parser = launcher.slice(launcher.indexOf('def parse_handoff'), launcher.indexOf('def source_fingerprint'));
  assert.doesNotMatch(parser, /raise Refusal\([^\n]*\{value\}/);
});

test('launcher verifies fixed Docker identity and has no H0 candidate launch mode', () => {
  assert.match(launcher, /CONTAINER = "uim-mysql-qa-3316-20261111"/);
  assert.match(launcher, /PORT = "3316"/);
  assert.match(launcher, /DATABASE = "test_uim_qa3316_phpunit"/);
  assert.match(launcher, /"HostIp": "127\.0\.0\.1"/);
  assert.match(launcher, /\{"approve", "context", "session", "functional"\}/);
  assert.doesNotMatch(launcher, /H0_CANDIDATE|H0_INVENTORY|launch_h0|UIM_QA_H0_RUN/);
  assert.match(launcher, /QUEUE_CONNECTION/);
  assert.match(launcher, /UIM_EMAIL_NOTIFICATIONS_ENABLED/);
});

test('guarded runner issues the functional marker only for the whole file or fixed session diagnostic filter', () => {
  const markerLines = runner.split('\n').filter(line => line.includes('UIM_QA_BATCHD_FUNCTIONAL=1'));
  assert.equal(markerLines.length, 2);
  assert.match(runner, /test_revoked_session_does_not_resume_when_a_stale_cached_session_id_exists/);
  assert.match(runner, /test_personal_folder_deletion_is_policy_checked_password_checked_and_audited/);
  assert.match(runner, /flock --exclusive --nonblock/);
  assert.match(runner, /scripts\/qa\/preflight\.sh/);
});
