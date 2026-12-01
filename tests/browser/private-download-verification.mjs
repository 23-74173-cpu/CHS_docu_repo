// Authorized single-use private-download verification. Never opens /admin.
// Verifies: seeded runtime storage, authorized CHEAR download (bytes + hash),
// CADS denial, and captures incremental browser states. Prints no file contents.
import { createHash } from 'node:crypto';
import { mkdirSync, readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { bootApp, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const output = process.env.UIM_SCREENSHOT_OUTPUT_DIR || '/home/joed/chs-uim-qa-screenshots';
const memberDir = path.join(output, '02-member-portal');
mkdirSync(memberDir, { recursive: true, mode: 0o700 });

const password = process.env.UAT_PASSWORD;
if (!password) throw new Error('UAT_PASSWORD must come from the private guarded QA handoff.');
const secretDir = process.env.UIM_QA_SECRET_DIR;
if (!secretDir) throw new Error('UIM_QA_SECRET_DIR must come from the private guarded QA handoff.');

const documentId = process.env.UIM_DOCUMENT_ID || '1';
if (!/^\d+$/.test(documentId)) throw new Error('UIM_DOCUMENT_ID must be a stable numeric document ID.');
const expectedHash = process.env.UIM_DOCUMENT_HASH;
if (!expectedHash || !/^[a-f0-9]{64}$/.test(expectedHash)) throw new Error('UIM_DOCUMENT_HASH must be the protected seeded version SHA-256 from a read-only precheck.');
const expectedSize = Number(process.env.UIM_DOCUMENT_SIZE);
if (!Number.isInteger(expectedSize) || expectedSize < 1) throw new Error('UIM_DOCUMENT_SIZE must be the protected seeded version byte size from a read-only precheck.');

const accounts = {
  chear: 'uat.chear.member@example.test',
  cads: 'uat.cads.member@example.test',
};

const startedAt = Date.now();
const captures = [];
const evidence = {
  documentId: Number(documentId),
  authorized: {},
  unauthorized: {},
  storage: {},
  captured: [],
};

function treeDigest(root) {
  const hash = createHash('sha256');
  let files = 0;
  const walk = (directory, prefix) => {
    for (const entry of readdirSync(directory).sort()) {
      const next = path.join(directory, entry);
      const stat = statSync(next);
      if (stat.isDirectory()) {
        walk(next, `${prefix}${entry}/`);
      } else if (stat.isFile()) {
        hash.update(`${prefix}${entry}\0`);
        hash.update(readFileSync(next));
        files++;
      }
    }
  };
  walk(root, '');
  return { files, digest: hash.digest('hex') };
}

function findRuntimeScratch() {
  const candidates = readdirSync(os.tmpdir())
    .filter((name) => name.startsWith('uim-browser-'))
    .map((name) => path.join(os.tmpdir(), name))
    .filter((candidate) => {
      const stat = statSync(candidate);
      return stat.isDirectory() && stat.mtimeMs >= startedAt - 2000;
    });
  if (candidates.length !== 1) throw new Error(`Expected exactly one run-scoped runtime tree, found ${candidates.length}.`);
  return candidates[0];
}

async function shot(page, name, width) {
  await page.setViewportSize({ width, height: width === 390 ? 844 : 900 });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(150);
  const file = path.join(memberDir, `download-verify-${name}-${width}.png`);
  await page.screenshot({ path: file, fullPage: true, animations: 'disabled' });
  captures.push(file);
  evidence.captured.push(path.basename(file));
  writeFileSync(path.join(output, 'download-verification.json'), JSON.stringify(evidence, null, 2), { mode: 0o600 });
}

async function login(page, email) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.locator('#email').fill(email);
  await page.locator('#password').fill(password);
  await page.getByRole('button', { name: /sign in|log in/i }).click();
  await page.waitForURL((url) => url.pathname.startsWith('/member/'));
}

const chromium = await importPlaywright();
const { base, stop } = await bootApp({ uatPassword: password });
const browser = await launchBrowser(chromium);
try {
  const scratch = findRuntimeScratch();
  const runtimeDocs = path.join(scratch, 'storage', 'app', 'private', 'documents');
  const seedDocs = path.join(secretDir, 'browser-write-storage', 'app', 'private', 'documents');
  const runtimeTree = treeDigest(runtimeDocs);
  const seedTree = treeDigest(seedDocs);
  if (runtimeTree.files < 1) throw new Error('Seeded runtime document storage is empty before download.');
  if (runtimeTree.files !== seedTree.files || runtimeTree.digest !== seedTree.digest) {
    throw new Error('Seeded runtime document storage does not match the protected seed tree.');
  }
  evidence.storage = { seededFiles: runtimeTree.files, runtimeMatchesSeed: true };

  const chear = await browser.newPage();
  await login(chear, accounts.chear);
  await chear.goto(`${base}/member/documents?tab=shared`, { waitUntil: 'networkidle' });
  const sharedCard = chear.locator(`[data-explorer-item][data-document-id="${documentId}"]`);
  if (await sharedCard.count() !== 1) throw new Error(`CHEAR shared listing does not expose document ${documentId}.`);
  const title = (await sharedCard.getAttribute('data-document-title')) ?? '(title unavailable)';
  await shot(chear, 'chear-shared-document', 1440);

  const downloadUrl = `${base}/member/documents/${documentId}/download`;
  const authorized = await chear.request.get(downloadUrl, { maxRedirects: 0 });
  const authorizedBody = await authorized.body();
  const authorizedHash = createHash('sha256').update(authorizedBody).digest('hex');
  // The DB `hash` column is a fixture identity marker, so the expected digest comes
  // from the protected seeded bytes of the approved version (read-only precheck).
  evidence.authorized = {
    status: authorized.status(),
    size: authorizedBody.length,
    hashMatchesSeededVersion: authorizedHash === expectedHash,
    sizeMatchesSeededVersion: authorizedBody.length === expectedSize,
    contentDispositionAttachment: /attachment/i.test(authorized.headers()['content-disposition'] ?? ''),
    nosniff: (authorized.headers()['x-content-type-options'] ?? '').toLowerCase() === 'nosniff',
  };
  if (authorized.status() !== 200) throw new Error(`Authorized download returned HTTP ${authorized.status()}.`);
  if (!evidence.authorized.hashMatchesSeededVersion || !evidence.authorized.sizeMatchesSeededVersion) {
    throw new Error('Authorized download bytes do not match the protected seeded version bytes.');
  }
  if (!evidence.authorized.contentDispositionAttachment || !evidence.authorized.nosniff) {
    throw new Error('Authorized download is missing required attachment/nosniff headers.');
  }

  await chear.goto(`${base}/member/documents?tab=shared`, { waitUntil: 'networkidle' });
  await shot(chear, 'chear-authorized-download-state', 390);

  const cads = await browser.newPage();
  await login(cads, accounts.cads);
  await cads.goto(`${base}/member/documents?tab=shared`, { waitUntil: 'networkidle' });
  const cadsCard = cads.locator(`[data-explorer-item][data-document-id="${documentId}"]`);
  evidence.unauthorized.listedForCads = (await cadsCard.count()) !== 0;
  const denied = await cads.request.get(downloadUrl, { maxRedirects: 0 });
  evidence.unauthorized.status = denied.status();
  if (![403, 404].includes(denied.status())) throw new Error(`Unauthorized download returned HTTP ${denied.status()}.`);
  const deniedPage = await cads.goto(downloadUrl, { waitUntil: 'networkidle' });
  evidence.unauthorized.navigationStatus = deniedPage?.status() ?? null;
  if (![403, 404].includes(deniedPage?.status() ?? 0)) throw new Error(`Unauthorized download navigation returned HTTP ${deniedPage?.status()}.`);
  await shot(cads, 'cads-unauthorized-download-denied', 390);
  await cads.close();

  await chear.close();
  writeFileSync(path.join(output, 'download-verification.json'), JSON.stringify(evidence, null, 2), { mode: 0o600 });
  console.log(JSON.stringify({
    captured: captures.length,
    documentId: evidence.documentId,
    titleLength: title.length,
    authorizedStatus: evidence.authorized.status,
    hashMatch: evidence.authorized.hashMatchesSeededVersion,
    sizeMatch: evidence.authorized.sizeMatchesSeededVersion,
    unauthorizedStatus: evidence.unauthorized.status,
    cadsListed: evidence.unauthorized.listedForCads,
    seededFiles: evidence.storage.seededFiles,
  }));
} finally {
  await browser.close();
  await stop();
}
