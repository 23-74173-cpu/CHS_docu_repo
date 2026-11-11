// Hosts one allowlisted audit that expects an already-running guarded app. The app is booted
// through bootApp() (same unified-QA target, identity and isolation guards), the audit runs
// against it, and the owned server process group is stopped afterwards.
// Run with: scripts/qa/test-browser.sh tests/browser/with-app.mjs tests/browser/<audit>.mjs
import { spawn } from 'node:child_process';
import { chmodSync, rmSync } from 'node:fs';
import path from 'node:path';
import { REPO, bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const AUDITS = ['accessibility-responsive.mjs', 'responsive-layout.mjs'];
const audit = process.argv[2] ? path.resolve(process.argv[2]) : '';
if (process.env.UIM_UNIFIED_QA !== '1' || process.env.UIM_QA_ROLE !== 'browser-write'
  || !AUDITS.includes(path.basename(audit)) || audit !== path.join(REPO, 'tests', 'browser', path.basename(audit))) {
  throw new Error(`with-app.mjs hosts only ${AUDITS.join(', ')} on the disposable browser-write target.`);
}
if (!process.env.UAT_PASSWORD) throw new Error('UAT_PASSWORD is required for the hosted audit.');
if (!process.env.UIM_QA_EVIDENCE_DIR) throw new Error('UIM_QA_EVIDENCE_DIR (private) is required for hosted audit screenshots.');

const { base, stop } = await bootApp({ uatPassword: process.env.UAT_PASSWORD });
const evidence = process.env.UIM_QA_EVIDENCE_DIR;
// One login per audited role, saved as private storage states the audit reuses (it must not
// log in per viewport: the login route is throttled). The states hold session cookies, so
// they are owner-only and removed when the audit exits.
const states = { UIM_QA_ADMIN_STATE: ['uat.adviser@example.test', 'admin'], UIM_QA_MEMBER_STATE: ['uat.cads.member@example.test', 'member'] };
const statePaths = {};
let code = 1;
try {
  const browser = await launchBrowser(await importPlaywright());
  try {
    for (const [key, [email, portal]] of Object.entries(states)) {
      const context = await browser.newContext();
      const page = await context.newPage();
      await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
      await page.fill('#email', email);
      await page.fill('#password', process.env.UAT_PASSWORD);
      await page.locator('button[type=submit]').click();
      await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
      statePaths[key] = path.join(evidence, `${portal}-state.json`);
      await context.storageState({ path: statePaths[key] });
      chmodSync(statePaths[key], 0o600);
      await context.close();
    }
  } finally {
    await browser.close();
  }
  code = await new Promise((resolve) => {
    const child = spawn(process.execPath, [audit], {
      cwd: REPO,
      stdio: 'inherit',
      // Screenshots stay in the run's private evidence directory, never a shared /tmp path.
      env: { ...process.env, ...statePaths, RESPONSIVE_TEST_SERVER: '1', RESPONSIVE_TEST_BASE_URL: base, UIM_QA_APP_PORT: new URL(base).port,
        SCREENSHOT_DIR: process.env.UIM_QA_EVIDENCE_DIR ? path.join(process.env.UIM_QA_EVIDENCE_DIR, 'responsive-layout') : undefined },
    });
    child.on('error', () => resolve(1));
    child.on('exit', (exitCode) => resolve(exitCode ?? 1));
  });
} finally {
  for (const file of Object.values(statePaths)) rmSync(file, { force: true });
  await stop();
}
process.exitCode = code;
