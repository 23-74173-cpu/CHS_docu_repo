import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const browser = readFileSync('tests/browser/h5-authenticated-uat.mjs', 'utf8');
const launcher = readFileSync('scripts/qa/h5-browser-uat.py', 'utf8');
const u17 = browser.split("await group('U17', async () => {")[1].split("await group('U18'")[0];

test('U17 targets the existing navbar toggle, not a label or hidden close button', () => {
  assert.ok(u17.includes("page.locator('.topbar-contextual [data-filter-panel] [data-filter-toggle]')"));
  assert.ok(!u17.includes('name: /filters/i'));
  assert.ok(u17.includes("currentStep = 'U17 open mobile filter sheet'"));
  const component = readFileSync('resources/views/components/ui/filter-card.blade.php', 'utf8');
  assert.ok(component.includes('data-filter-toggle aria-expanded="false"'));
  assert.ok(component.includes('aria-label="Show options"'));
  assert.ok(u17.includes("document.activeElement?.id === 'uimConfirmCancel'"));
  assert.ok(u17.includes('mobile filter opens as a sheet'));
  assert.ok(u17.includes('Escape closes mobile filter sheet'));
});

test('U17-only selection has a distinct one-shot intent and preserves other groups', () => {
  assert.ok(launcher.includes('selected_groups == ["U17"]'));
  assert.ok(launcher.includes('h5-u17-only-20261122-intent.json'));
  assert.ok(launcher.includes('if g not in selected_groups:'));
  assert.ok(launcher.includes('Unselected {g} has no prior PASS'));
  assert.ok(launcher.includes('result["groups"] = prior_results["groups"].copy()'));
  assert.ok(browser.includes("JSON.stringify(selectedGroups) === JSON.stringify(['U17'])"));
  assert.ok(browser.includes('selectedGroups && !selectedGroups.includes(id)'));
});

test('minimal U17 preparation authenticates only its two actors', () => {
  assert.ok(browser.includes("u17Only ? ['admin', 'cfim.ph'] : Object.keys(accounts)"));
  assert.ok(launcher.includes('if u17_only and key not in ["admin", "cfim.ph"]:'));
  assert.ok(browser.includes("u17Only ? ['cfim'] : ['cfim', 'chear', 'cads']"));
});
