"""V-1 role-binding regression: synthetic handoffs, mocked preflight/PDO, no live A-1."""
from pathlib import Path
import hashlib
import re
import runpy
import shlex
import unittest


ROOT = Path(__file__).resolve().parents[2]
DOC = ROOT / 'docs/phase8-10-a1-preflight-authorization.md'
ROLE_FIELDS = ('UIM_QA_PHPUNIT_DB', 'UIM_QA_PHPUNIT_USERNAME', 'UIM_QA_PHPUNIT_PASSWORD')
SENTINEL = 'synthetic-private-value-never-output'


class V1BindingTest(unittest.TestCase):
    def test_only_required_binding_and_exact_schema_guard_changed(self):
        script = re.findall(r'```bash\n(.*?)```', DOC.read_text(), re.S)[0]
        added = ('    [[ -n "${UIM_QA_PHPUNIT_DB:-}" && -n "${UIM_QA_PHPUNIT_USERNAME:-}" && -n "${UIM_QA_PHPUNIT_PASSWORD:-}" ]] || exit 3\n'
                 '    export DB_DATABASE="$UIM_QA_PHPUNIT_DB" DB_USERNAME="$UIM_QA_PHPUNIT_USERNAME" DB_PASSWORD="$UIM_QA_PHPUNIT_PASSWORD"\n')
        self.assertEqual(script.count(added), 1)
        original = script.replace(added, '', 1)
        strengthened = ' && "$DB_DATABASE" == test_uim_qa3316_phpunit'
        self.assertEqual(original.count(strengthened), 1)
        original = original.replace(strengthened, '', 1)
        self.assertEqual(hashlib.sha256(original.encode()).hexdigest(), 'cf025a4a119710412a89a490b80b7a280010a46e550302a8ea13e13335eae3ca')
        for path, expected in [
            ('scripts/qa/preflight.sh', '1b2a6cddec7d77e5843557ef6973ceea057b62d3a12ba1fca36ba4528031007e'),
            ('scripts/qa/qa3316-a1-check.php', 'a1891d31a2e4ce299c4850018bcc3bb8c9c422b042fa0d480f587b884ae62214'),
        ]:
            self.assertEqual(hashlib.sha256((ROOT / path).read_bytes()).hexdigest(), expected, path)

    def fixture(self, changes=None, missing=None, inherited=False, preflight_status=0, query_status=0):
        case = runpy.run_path(str(ROOT / 'tests/Unit/a1_evidence_test.py'))['EvidenceTest']()
        case.setUp()
        self.addCleanup(case.doCleanups)
        directory = Path(case.tmp.name)
        handoff = directory / 'synthetic-handoff.sh'
        calls = directory / 'mock-calls.txt'
        values = dict(APP_ENV='testing', DB_CONNECTION='mysql', DB_HOST='127.0.0.1', DB_PORT='3316',
                      UIM_QA_EXPECTED_PORT='3316', UIM_QA_PHPUNIT_DB='test_uim_qa3316_phpunit',
                      UIM_QA_PHPUNIT_USERNAME='uim_qa_phpunit', UIM_QA_PHPUNIT_PASSWORD=SENTINEL)
        values.update(changes or {})
        if missing:
            values.pop(missing)
        handoff.write_text(''.join(f'{key}={shlex.quote(value)}\n' for key, value in values.items()))
        handoff.chmod(0o600)
        for name, status in [('preflight', preflight_status), ('pdo', query_status)]:
            mock = directory / ('mock-' + name + '.sh')
            mock.write_text('#!/bin/bash\nset -euo pipefail\n'
                            '[[ "$DB_DATABASE" == test_uim_qa3316_phpunit && "$DB_USERNAME" == uim_qa_phpunit ]] || exit 41\n'
                            f'[[ "$DB_PASSWORD" == {shlex.quote(SENTINEL)} ]] || exit 42\n'
                            '[[ "$UIM_TEST_DISPOSABLE_DB" == "$DB_DATABASE" && "$UIM_QA_EXPECTED_CURRENT_USER" == uim_qa_phpunit@% ]] || exit 43\n'
                            '[[ "$UIM_QA_ROLE" == phpunit && "$UIM_QA_PORT" == 3316 ]] || exit 44\n'
                            f'echo {name} >> "$FIXTURE_CALLS"\nexit {status}\n')
            mock.chmod(0o700)
        script = re.findall(r'```bash\n(.*?)```', DOC.read_text(), re.S)[0]
        fragment = script.split('V1_OUT="$(', 1)[1].split('printf \'%s\\n\' "$V1_OUT"', 1)[0]
        fragment = 'V1_OUT="$(' + fragment
        self.assertEqual(fragment.count('. "$SECRETS/credentials.env"'), 1)
        fragment = fragment.replace('. "$SECRETS/credentials.env"', '. "$FIXTURE_HANDOFF"')
        self.assertEqual(fragment.count('scripts/qa/preflight.sh >&2 || exit 3'), 1)
        fragment = fragment.replace('scripts/qa/preflight.sh >&2 || exit 3', '"$FIXTURE_PREFLIGHT" >&2 || exit 3')
        fragment, replacements = re.subn(r'V1_SQL="\$V1_SQL" VIEW_SQL="\$VIEW_SQL" /usr/bin/php[\s\S]*?exit\(4\); }\'', '"$FIXTURE_PDO"', fragment)
        self.assertEqual(replacements, 1)
        self.assertNotIn('/usr/bin/php', fragment)
        self.assertNotIn('new PDO', fragment)
        prefix = 'refuse() { printf "A-1 REFUSED [%s]: fixture refusal\\n" "$1" >&2; exit 2; }\n'
        for name, value in dict(FIXTURE_HANDOFF=str(handoff), FIXTURE_CALLS=str(calls),
                                FIXTURE_PREFLIGHT=str(directory / 'mock-preflight.sh'),
                                FIXTURE_PDO=str(directory / 'mock-pdo.sh')).items():
            prefix += f'export {name}={shlex.quote(value)}\n'
        if inherited:
            prefix += 'export DB_DATABASE=test_uim_wrong DB_USERNAME=wrong_account DB_PASSWORD=synthetic-wrong-secret\n'
        rc = case.run_body(prefix + fragment)
        log = (case.ev / 'a1.txt').read_text()
        self.assertNotIn(SENTINEL, log + case.output.getvalue())
        self.assertNotIn('synthetic-wrong-secret', log + case.output.getvalue())
        self.assertNotIn('[REDACTED]', log, 'binding validation must not emit secret-bearing diagnostics')
        receipt = (case.ev / 'result.txt').read_text()
        observed = calls.read_text().splitlines() if calls.exists() else []
        return rc, observed, log, receipt

    def test_provisioning_shaped_handoff_binds_before_both_mocked_connections(self):
        rc, calls, log, receipt = self.fixture()
        self.assertEqual(rc, 0)
        self.assertEqual(calls, ['preflight', 'pdo'])
        self.assertIn('checks-passed', receipt)

    def test_inherited_generic_values_are_replaced_by_selected_role(self):
        rc, calls, log, receipt = self.fixture(inherited=True)
        self.assertEqual(rc, 0)
        self.assertEqual(calls, ['preflight', 'pdo'])

    def test_missing_role_fields_refuse_before_either_mock(self):
        for field in ROLE_FIELDS:
            with self.subTest(field=field):
                rc, calls, log, receipt = self.fixture(missing=field)
                self.assertEqual(rc, 2)
                self.assertEqual(calls, [])
                self.assertIn('V-1-connection', log)
                self.assertIn('refused', receipt)

    def test_empty_role_fields_refuse_before_either_mock(self):
        for field in ROLE_FIELDS:
            with self.subTest(field=field):
                rc, calls, log, receipt = self.fixture(changes={field: ''})
                self.assertEqual(rc, 2)
                self.assertEqual(calls, [])
                self.assertIn('refused', receipt)

    def test_wrong_host_port_username_or_schema_refuses_before_either_mock(self):
        for field, value in [('DB_HOST', '192.0.2.1'), ('DB_PORT', '3315'),
                             ('UIM_QA_PHPUNIT_USERNAME', 'wrong_account'),
                             ('UIM_QA_PHPUNIT_DB', 'test_uim_qa3316_browser')]:
            with self.subTest(field=field):
                rc, calls, log, receipt = self.fixture(changes={field: value})
                self.assertEqual(rc, 2)
                self.assertEqual(calls, [])
                self.assertIn('refused', receipt)

    def test_preflight_refusal_stops_mocked_pdo_even_in_caller_or_list(self):
        rc, calls, log, receipt = self.fixture(preflight_status=17)
        self.assertEqual(rc, 2)
        self.assertEqual(calls, ['preflight'])
        self.assertIn('refused', receipt)

    def test_mocked_query_failure_remains_a_standardized_refusal(self):
        rc, calls, log, receipt = self.fixture(query_status=4)
        self.assertEqual(rc, 2)
        self.assertEqual(calls, ['preflight', 'pdo'])
        self.assertIn('V-1-connection', log)
        self.assertIn('refused', receipt)


if __name__ == '__main__':
    unittest.main()
