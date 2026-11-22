"""Focused source/refusal checks only: no app, Docker, SQL or browser startup."""
import importlib.util
from pathlib import Path
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]


class H5BrowserPreparationTest(unittest.TestCase):
    def test_u17_only_requires_every_other_pass_before_any_resource_access(self):
        spec = importlib.util.spec_from_file_location('h5_u17_only', ROOT / 'scripts/qa/h5-browser-uat.py')
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        prior = {'groups': {f'U{i:02d}': {'status': 'PASS', 'assertions': i} for i in range(1, 19)}}
        prior['groups']['U17']['status'] = 'FAIL'
        args = ['continue', '--approved', '--until', '1970-01-01T00:30:00Z', '--groups', 'U17', '--evidence', '/tmp/opencode/h5-uat-contpszd4k4m']
        for failed in [None, *[g for g in prior['groups'] if g != 'U17']]:
            evidence = module.json.loads(module.json.dumps(prior))
            if failed:
                evidence['groups'][failed]['status'] = 'FAIL'
            with self.subTest(failed=failed), patch.object(module.time, 'time', return_value=0), patch.object(Path, 'read_text', return_value=module.json.dumps(evidence)), patch.object(module.os, 'open', side_effect=RuntimeError('offline lock boundary')) as lock, patch.object(module.QA, 'docker') as docker, patch.object(module.RETAINED, 'verified_container') as inspect:
                with self.assertRaisesRegex(RuntimeError, f'Unselected {failed} has no prior PASS' if failed else 'offline lock boundary'):
                    module.run_continuation(args)
                if failed:
                    lock.assert_not_called()
                else:
                    lock.assert_called_once()
                docker.assert_not_called()
                inspect.assert_not_called()

    def test_final_three_refuses_excess_window_or_wrong_scope_before_resources(self):
        spec = importlib.util.spec_from_file_location('h5_final_three', ROOT / 'scripts/qa/h5-browser-uat.py')
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        cases = [
            (['--until', '2999-01-01T00:00:00Z'], 'exceeds 120 minutes'),
            (['--groups', 'U14,U16'], 'exact final-three'),
            (['--groups', 'U14,U15,U17'], 'requires --until'),
            (['--unknown'], 'Unknown or incomplete'),
        ]
        for args, reason in cases:
            with self.subTest(args=args), patch.object(module.QA, 'docker') as docker, patch.object(module.RETAINED, 'verified_container') as inspect:
                with self.assertRaisesRegex(RuntimeError, reason):
                    module.run_continuation(['continue', '--approved', *args])
                docker.assert_not_called()
                inspect.assert_not_called()

    def test_bootstrap_is_isolated_and_does_not_add_http_routes(self):
        path = ROOT / 'scripts/qa/h5-browser-app.php'
        self.assertTrue(path.exists(), 'H5-only bootstrap not implemented')
        source = path.read_text()
        for required in ["'driver' => 'mariadb'", "'host' => '127.0.0.1'", "'port' => '3317'", "'test_uim_h5_simple_phpunit'", "'uim_h5_simple_browser'", 'useEnvironmentPath($runtime)', 'useStoragePath($runtime)', 'SHOW GRANTS FOR CURRENT_USER()', 'getRan()']:
            self.assertIn(required, source)
        for forbidden in ['Route::', 'migrate:fresh', 'TRUNCATE', 'db:seed', 'disableMiddleware']:
            self.assertNotIn(forbidden, source)

    def test_launcher_refuses_without_approval_before_docker(self):
        path = ROOT / 'scripts/qa/h5-browser-uat.py'
        self.assertTrue(path.exists(), 'H5-only launcher not implemented')
        spec = importlib.util.spec_from_file_location('h5_browser', path)
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        with patch.object(module.sys, 'argv', ['qa']), patch.object(module.QA, 'docker') as docker:
            with self.assertRaisesRegex(RuntimeError, 'explicit owner approval'):
                module.run()
            docker.assert_not_called()

    def test_browser_batch_is_fixed_serial_and_does_not_use_mysql_bootstrap(self):
        path = ROOT / 'tests/browser/h5-authenticated-uat.mjs'
        self.assertTrue(path.exists(), 'H5 browser batch not implemented')
        source = path.read_text()
        self.assertNotIn('bootApp', source)
        self.assertNotIn('pw123456', source)
        self.assertIn("from 'playwright'", source)
        self.assertIn("from '@axe-core/playwright'", source)
        self.assertIn('browser.close()', source)
        for number in range(2, 19):
            self.assertIn(f"group('U{number:02d}'", source)
        for forbidden in ['form.submit()', 'removeAttribute(\'data-confirm\')', 'storageState(']:
            self.assertNotIn(forbidden, source)

    def test_continuation_deadline_refuses_before_resource_access(self):
        spec = importlib.util.spec_from_file_location('h5_browser_continue', ROOT / 'scripts/qa/h5-browser-uat.py')
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        with patch.object(module.sys, 'argv', ['qa', 'continue', '--approved', '--until', '2000-01-01T00:00:00Z']), patch.object(module.QA, 'docker') as docker:
            with self.assertRaisesRegex(RuntimeError, 'Continuation deadline'):
                module.run()
            docker.assert_not_called()

    def test_resume_reuses_only_existing_users_and_missing_synthetic_content(self):
        source = (ROOT / 'scripts/qa/h5-browser-app.php').read_text()
        self.assertIn('public static function resume(array $input): array', source)
        resume = source.split('public static function resume(array $input): array', 1)[1].split('public static function snapshot()', 1)[0]
        self.assertIn("$user->password = $input['passwords'][$key]", resume)
        self.assertIn("SiteContent::create", resume)
        self.assertIn("$existing->draft === $payload && $existing->published === $payload", resume)
        self.assertIn("'committees'", resume)
        self.assertIn("'council'", resume)
        self.assertIn("'leaders'", resume)
        self.assertNotIn('User::create', resume)
        self.assertNotIn('delete(', resume)
        launcher = (ROOT / 'scripts/qa/h5-browser-uat.py').read_text()
        self.assertIn('h5-browser-uat-u04-continuation-intent.json', launcher)
        self.assertIn("ALTER USER 'uim_h5_simple_browser'@'%'", launcher)
        self.assertIn('"resumeFrom": "U04"', launcher)
        browser = (ROOT / 'tests/browser/h5-authenticated-uat.mjs').read_text()
        self.assertNotIn('meta[name="csrf-token"]', browser)
        self.assertIn("authenticatedFormPost(page, route, fields)", browser)
        self.assertIn("continuation && ['U02', 'U03'].includes(id)", browser)


if __name__ == '__main__':
    unittest.main()
