import { randomBytes, randomUUID } from 'node:crypto';
import { bootApp, checkCollector } from './lib/app-server.mjs';

const { ok, finish } = checkCollector();
const { chromium } = await import('playwright');
const password = randomBytes(24).toString('hex');
const runId = randomUUID();
const staleRunIds = (process.env.UIM_PHASE7_BROWSER_STALE_RUN_IDS || '')
  .split(',')
  .filter((id) => /^[0-9a-f-]{36}$/.test(id));
const syntheticCount = 5000;
const sampleCount = 7;
const viewports = [
  { label: 'mobile_390', width: 390, height: 844 },
  { label: 'desktop_1440', width: 1440, height: 900 },
];
const accounts = {
  member: { email: `phase7.browser.member.${runId}@example.test`, portal: 'member' },
  admin: { email: `phase7.browser.adviser.${runId}@example.test`, portal: 'admin' },
};
const routes = {
  member_dashboard: { role: 'member', path: '/member/dashboard' },
  member_documents: { role: 'member', path: '/member/documents' },
  admin_dashboard: { role: 'admin', path: '/admin/dashboard' },
  admin_documents: { role: 'admin', path: '/admin/documents' },
};

function percentile(samples, fraction) {
  const sorted = [...samples].sort((a, b) => a - b);
  return sorted[Math.max(0, Math.ceil(fraction * sorted.length) - 1)];
}

async function login(page, account, base) {
  await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await page.fill('#email', account.email);
  await page.fill('#password', password);
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${account.portal}/`));
}

function cleanupCodeFor(id) {
  return String.raw`$emails=['phase7.browser.member.${id}@example.test','phase7.browser.adviser.${id}@example.test'];`
    + `$ids=DB::table('users')->whereIn('email',$emails)->pluck('id')->all();`
    + `$title='Phase 7 Synthetic Browser ${id} %';`
    + `$docs=DB::table('documents')->where('title','like',$title)->pluck('id');`
    + `$documentCount=$docs->count();$userCount=count($ids);`
    + `foreach(['document_status_histories','document_activities','document_shares','document_versions'] as $table){`
    + `DB::table($table)->whereIn('document_id',$docs)->delete();}`
    + `DB::table('documents')->whereIn('id',$docs)->delete();`
    + `DB::table('notifications')->whereIn('notifiable_id',$ids)->delete();`
    + `DB::table('user_committee_assignments')->whereIn('user_id',$ids)->delete();`
    + `DB::table('users')->whereIn('id',$ids)->delete();`
    + `if(DB::table('users')->whereIn('email',$emails)->exists()||DB::table('documents')->where('title','like',$title)->exists()){throw new RuntimeException('Synthetic browser fixture cleanup incomplete.');}`
    + `echo 'PHASE7_BROWSER_CLEANUP '.json_encode(['users_deleted'=>$userCount,'documents_deleted'=>$documentCount],JSON_THROW_ON_ERROR);`;
}

const browser = await chromium.launch();
let app;
let artisan;
let base;

try {
  app = await bootApp({
    seeds: [
      {
        name: 'Phase 7 Synthetic Browser Member',
        email: accounts.member.email,
        password,
        role: 'member',
        committee: 'cfim',
      },
      {
        name: 'Phase 7 Synthetic Browser Adviser',
        email: accounts.admin.email,
        password,
        role: 'admin',
        admin_role: 'adviser',
      },
    ],
  });
  ({ base, artisan } = app);
  for (const staleRunId of staleRunIds) {
    artisan(['tinker', '--execute', cleanupCodeFor(staleRunId)]);
  }
  const seedCode = String.raw`$u=DB::table('users')->where('email','${accounts.member.email}')->first();`
    + `$now=now()->toDateTimeString();`
    + `for($start=1;$start<=${syntheticCount};$start+=500){$rows=[];`
    + `for($n=$start;$n<min($start+500,${syntheticCount}+1);$n++){$rows[]=[`
    + `'committee_key'=>'cfim','folder_id'=>null,'uploaded_by'=>$u->id,`
    + `'title'=>sprintf('Phase 7 Synthetic Browser ${runId} %05d',$n),`
    + `'description'=>'Synthetic browser performance fixture.',`
    + `'original_name'=>sprintf('phase7-browser-${runId}-%05d.pdf',$n),`
    + `'stored_path'=>sprintf('phase7/browser-${runId}/%05d.pdf',$n),`
    + `'mime_type'=>'application/pdf','size'=>1024,`
    + `'hash'=>hash('sha256','phase7-browser-${runId}-'.$n),`
    + `'restricted'=>false,'archived_by'=>null,'archive_reason'=>null,`
    + `'status'=>'approved','created_at'=>$now,'updated_at'=>$now,'deleted_at'=>null];}`
    + `DB::table('documents')->insert($rows);}`;
  artisan(['tinker', '--execute', seedCode]);

  const results = [];
  for (const viewport of viewports) {
    for (const role of ['member', 'admin']) {
      const page = await browser.newPage({ viewport: { width: viewport.width, height: viewport.height } });
      const browserErrors = [];
      page.on('pageerror', (error) => browserErrors.push(error.message));
      await login(page, accounts[role], base);

      for (const [name, route] of Object.entries(routes).filter(([, value]) => value.role === role)) {
        const warmup = await page.goto(`${base}${route.path}`, { waitUntil: 'networkidle' });
        ok(warmup?.status() === 200, `${viewport.label} ${name} warmup returned HTTP 200`);
        ok(await page.locator('main').isVisible(), `${viewport.label} ${name} rendered main content`);

        const samples = [];
        for (let sample = 0; sample < sampleCount; sample++) {
          const response = await page.goto(`${base}${route.path}`, { waitUntil: 'networkidle' });
          ok(response?.status() === 200, `${viewport.label} ${name} sample ${sample + 1} returned HTTP 200`);
          const timing = await page.evaluate(() => {
            const navigation = performance.getEntriesByType('navigation')[0];

            return {
              response_start_ms: navigation.responseStart,
              dom_content_loaded_ms: navigation.domContentLoadedEventEnd,
              load_event_end_ms: navigation.loadEventEnd,
              transfer_bytes: navigation.transferSize,
              horizontal_overflow_px: Math.max(
                document.documentElement.scrollWidth,
                document.body.scrollWidth,
              ) - window.innerWidth,
            };
          });
          samples.push(timing);
        }

        results.push({
          viewport: viewport.label,
          width: viewport.width,
          height: viewport.height,
          route: name,
          samples,
          median_load_event_end_ms: percentile(samples.map((sample) => sample.load_event_end_ms), 0.5),
          p95_load_event_end_ms: percentile(samples.map((sample) => sample.load_event_end_ms), 0.95),
          median_response_start_ms: percentile(samples.map((sample) => sample.response_start_ms), 0.5),
          p95_response_start_ms: percentile(samples.map((sample) => sample.response_start_ms), 0.95),
          max_horizontal_overflow_px: Math.max(...samples.map((sample) => sample.horizontal_overflow_px)),
        });
      }

      ok(browserErrors.length === 0, `${viewport.label} ${role} pages had no uncaught browser errors`);
      await page.close();
    }
  }

  console.log(`PHASE7_BROWSER_PERFORMANCE ${JSON.stringify({
    environment: {
      browser: browser.version(),
      dataset_documents: syntheticCount,
      samples_per_route_viewport: sampleCount,
      warmup_samples_per_route_viewport: 1,
      wait_until: 'networkidle',
      browser_cache: 'enabled after warmup',
      routes: Object.keys(routes),
      viewports,
    },
    measurements: results,
  })}`);
  finish('Phase 7 authenticated browser performance');
} finally {
  try {
    if (artisan) {
      artisan(['tinker', '--execute', cleanupCodeFor(runId)]);
    }
  } finally {
    await browser.close();
    await app?.stop();
  }
}
