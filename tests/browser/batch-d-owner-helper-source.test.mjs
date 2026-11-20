// Phase 8.10 E2: offline source contract for the Batch D owner helper and its CLIs.
// Reads text only. Never starts the helper, a case, Docker, MySQL, PHPUnit or a lock.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const source = (path) => readFileSync(`${root}${path}`, 'utf8');

const helper = source('scripts/qa/qa3316-batch-d-owner-helper.py');
const wrapper = source('scripts/qa/qa3316-batch-d-owner-helper.sh');
const ownerCli = source('scripts/qa/qa3316-batch-d-owner-cli.php');
const stateCli = source('scripts/qa/qa3316-batch-d-state-cli.php');
const appendCli = source('scripts/qa/qa3316-batch-d-head-append.php');
const bootstrap = source('scripts/qa/qa3316-batch-d-bootstrap.php');
const witnessCli = source('scripts/qa/qa3316-batch-d-witness-cli.php');
const runCli = source('scripts/qa/qa3316-batch-d-run.php');
const token = source('scripts/qa/qa3316-batch-d-owner-token.php');
const preservation = source('scripts/qa/preserve-batch-d-witness.sh');

test('the wrapper is a privileged clean entry point only', () => {
    assert.match(wrapper, /^#!\/bin\/bash -p/m);
    assert.match(wrapper, /\[\[ "\$-" == \*p\* \]\]/);
    assert.match(wrapper, /^PATH=\/usr\/bin:\/bin$/m);
    assert.match(wrapper, /exec \/usr\/bin\/python3 -I /);
    assert.doesNotMatch(wrapper, /--force|--skip|--no-verify/);
});

test('the helper is dry-run capable and never shells out through a string', () => {
    assert.match(helper, /--dry-run/);
    assert.match(helper, /def parse_arguments/);
    assert.doesNotMatch(helper, /shell\s*=\s*True/);
    assert.doesNotMatch(helper, /os\.system\(/);
    assert.doesNotMatch(helper, /--force/);
    assert.doesNotMatch(helper, /DROP DATABASE|TRUNCATE|DELETE FROM/i);
    assert.doesNotMatch(helper, /subprocess\.run\(\[.*mysql/i);
    assert.match(helper, /\[DOCKER, "exec", "-i", self\.config\.container/);
    assert.match(helper, /MYSQL_PWD="\$\(cat \/run\/secrets\/mysql_root_password\)"/);
    assert.match(helper, /-N -B -r/);
    assert.match(helper, /if isinstance\(input, bytes\):\s*\n\s*input = input\.decode\("utf-8"\)/);
    assert.match(helper, /safe_exception_detail/);
    assert.match(helper, /unexpected error \(\{safe_exception_detail\(error\)\}\)/);
});

test('owner, runner and witness commands are dispatched to distinct identities', () => {
    assert.match(helper, /def owner_cli\([\s\S]*?self\.runner\.run\(command, user=user/);
    assert.match(helper, /def state_cli\([\s\S]*?self\.runner\.run\(command, user=self\.config\.runner/);
    assert.match(helper, /def append_cli\([\s\S]*?self\.runner\.run\(command, user=self\.config\.owner/);
    assert.match(helper, /def witness_cli\([\s\S]*?self\.runner\.run\(command, user=self\.config\.owner/);
    assert.match(helper, /SETPRIV = "\/usr\/bin\/setpriv"/);
    assert.match(helper, /--inh-caps=-all/);
    assert.match(helper, /--no-new-privs/);
    assert.match(helper, /--clear-groups/);
});

test('approval tokens are owner-only, single-use and bounded to one hour', () => {
    assert.match(token, /public const KINDS = \['STATE_INIT', 'CASE', 'TRANSITION', 'BASELINE', 'CONTRACT', 'WITNESS', 'PROBE', 'OBSERVE', 'TERMINAL'\]/);
    assert.match(token, /\$fd >= 3/);
    assert.match(token, /\$stat\['uid'\] === \$ownerUid/);
    assert.match(token, /\(\$stat\['mode'\] & 0777\) === 0600/);
    assert.match(token, /\$expiry <= \$issued \+ 3600/);
    assert.match(helper, /def mint_token\([\s\S]*?ttl: int = 3600/);
    assert.match(helper, /write_once\(path, json\.dumps\(token/);
    assert.match(helper, /0o600,\s*\n\s*self\.config\.owner\.uid, self\.config\.owner\.gid/);
});

test('the state transition CLI runs as the runner and refuses root or owner', () => {
    assert.match(stateCli, /posix_geteuid\(\) !== 0 && posix_geteuid\(\) !== \$ownerUid/);
    assert.match(stateCli, /Qa3316BatchDOwnerToken::read/);
    assert.match(stateCli, /\(\?:\[3-9\]\|\[1-9\]\[0-9\]\{1,5\}\)/);
    assert.doesNotMatch(stateCli, /\[3-9\]\[0-9\]\{0,3\}/);
    assert.match(stateCli, /\['kind' => 'TRANSITION', 'transition' => 'created'\]/);
    assert.match(stateCli, /'revoked', 'failed-revoked'/);
    assert.match(stateCli, /\['kind' => 'TERMINAL', 'transition' => \$options\['transition'\]\]/);
    assert.doesNotMatch(stateCli, /DROP DATABASE|TRUNCATE|DELETE FROM/i);
});

test('interrupted cases have an explicit recover path and a resumed pilot uses the journal tail', () => {
    assert.match(helper, /def recover_case/);
    assert.match(helper, /--action=recover/);
    assert.match(helper, /recovery=closed/);
    assert.match(helper, /def state_inspect/);
    assert.match(helper, /--action=inspect/);
    assert.match(helper, /state_inspect\(head\)/);
    assert.match(helper, /resume=tail is not None/);
    assert.match(helper, /interrupted case; run recover-case and stop/);
    assert.match(helper, /entry\["state"\] == "failed"/);
    assert.match(helper, /runner_revoked = self\._grants_match/);
    assert.match(helper, /witness_revoked = self\._grants_match/);
    assert.match(helper, /journal_tail_sequence=/);
    assert.match(stateCli, /inspect/);
    assert.match(stateCli, /recover/);
    assert.match(stateCli, /\['kind' => 'TRANSITION', 'transition' => 'failed'\]/);
    assert.match(ownerCli, /get_class\(\$error\)/);
});

test('every inherited token descriptor accepts descriptors above nine', () => {
    for (const [name, text] of [
        ['head append', appendCli],
        ['bootstrap', bootstrap],
        ['witness CLI', witnessCli],
        ['runner CLI', runCli],
    ]) {
        assert.doesNotMatch(text, /\[3-9\]\[0-9\]\{0,3\}|\[3-9\]\[0-9\]\*/, name);
        assert.match(text, /\[1-9\]\[0-9\]\{1,5\}/, name);
    }
});

test('the owner head journal is append-only and owner-only', () => {
    assert.match(appendCli, /posix_geteuid\(\) === \$ownerUid/);
    assert.match(appendCli, /\$kind = in_array\(\$options\['transition'\], \['revoked', 'failed-revoked'\], true\) \? 'TERMINAL' : 'TRANSITION'/);
    assert.match(appendCli, /\['kind' => \$kind, 'transition' => \$options\['transition'\]/);
    assert.match(appendCli, /fopen\(\$path, 'ab'\)/);
    assert.match(appendCli, /flock\(\$stream, LOCK_EX\)/);
    assert.match(appendCli, /fwrite\(\$stream, \$line\)/);
    assert.doesNotMatch(appendCli, /ftruncate|file_put_contents|unlink\(/);
    assert.match(appendCli, /chmod\(\$path, 0644\)/);
    assert.match(appendCli, /writeDigest/);
});

test('the D-3 baseline accepts exactly the 53 reviewed migrations', () => {
    assert.match(bootstrap, /Qa3316BatchDBaseline::assertAcceptedCount/);
    assert.match(bootstrap, /FreshQaBaseline::review/);
    assert.match(bootstrap, /LEDGER/);
    assert.match(source('scripts/qa/qa3316-batch-d-baseline.php'), /EXPECTED_MIGRATIONS = 53/);
});

test('the witness CLI runs as the owner and never prints credentials', () => {
    assert.match(witnessCli, /posix_geteuid\(\) === \$ownerUid && \$ownerUid !== 0/);
    assert.match(witnessCli, /clearRunnerEnvironment\(\)/);
    assert.match(witnessCli, /Qa3316BatchDWitness::pdoQuery/);
    assert.doesNotMatch(witnessCli, /fwrite\(STDERR, .*password|print_r\(\$handoff|var_dump/);
    assert.doesNotMatch(witnessCli, /witness_password.*fwrite|runner_password.*fwrite/);
});

test('the helper revokes before the probe and witnesses before the witness revoke', () => {
    const caseFlow = helper.slice(helper.indexOf('def case_flow'), helper.indexOf('def preserve'));
    const revoke = caseFlow.indexOf('--kind=revoke');
    const probe = caseFlow.indexOf('mint_token("PROBE"');
    const terminal = caseFlow.indexOf('--command=terminal');
    const witnessRevoke = caseFlow.indexOf('--kind=witness-revoke');
    assert.ok(revoke > 0 && probe > revoke && terminal > probe && witnessRevoke > terminal);
    assert.match(helper, /--kind=observer/);
    assert.match(helper, /validate-witness-observer/);
});

test('a failed case stops the pilot before the next case', () => {
    assert.match(helper, /if status != 0:\s*\n\s*raise HelperError\(f"case \{case\} failed; stop and preserve the run"\)/);
    assert.match(helper, /return head, sequence, previous, from_head, status/);
});

test('preservation copies, never deletes or rewrites the source', () => {
    assert.match(preservation, /set -C/);
    assert.match(preservation, /--apply/);
    assert.match(preservation, /install -d/);
    assert.match(preservation, /SHA256SUMS/);
    assert.doesNotMatch(preservation, /rm -rf|rm -f|mv .*SOURCE_DIR|truncate/);
});

test('the owner CLI never connects to a database or writes a file', () => {
    assert.doesNotMatch(ownerCli, /new PDO|mysqli|docker exec|fopen\([^)]*['"][wa]/);
    assert.match(ownerCli, /journal-tail/);
    assert.match(ownerCli, /posix_geteuid\(\) === \$runnerUid/);
});
