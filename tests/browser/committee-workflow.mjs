import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const body = `<div class="uim-modal cr-modal is-open"><div class="uim-modal-panel cr-modal-panel"><header class="uim-modal-head"><h2>Budget request</h2></header><div class="uim-modal-body cr-modal-body"><div class="cr-workflow-panel"><div class="cr-tab-panel-heading"><div class="cr-tab-panel-heading-row"><div><span class="cr-tab-panel-kicker">Workflow</span><h3>Approval workflow</h3><p>See the recorded review path, current stage and authorized next actions.</p></div><span class="cr-workflow-status">Current status: <strong>Pending</strong></span></div></div><section class="cr-workflow-section" aria-labelledby="progress"><div class="cr-workflow-section-heading"><div><span class="cr-section-kicker">Progress</span><h3 id="progress">Approval progress</h3></div><span class="cr-workflow-stage">Committee review</span></div><ol class="cr-stepper" aria-label="Recorded approval progress"><li class="is-done"><span class="cr-step-dot" aria-hidden="true">1</span><div class="cr-step-content"><strong>Request submitted</strong><span>Project Head</span><span>Oct 16, 2026</span></div><span class="cr-step-state"><span aria-hidden="true">✓</span>Recorded</span></li><li class="is-current" aria-current="step"><span class="cr-step-dot" aria-hidden="true">2</span><div class="cr-step-content"><strong>Committee review</strong><span>Assigned reviewer</span><span>In progress</span></div><span class="cr-step-state"><span aria-hidden="true">→</span>In progress</span></li><li><span class="cr-step-dot" aria-hidden="true">3</span><div class="cr-step-content"><strong>Final decision</strong><span>Facilitating Officer</span><span>No recorded decision</span></div><span class="cr-step-state"><span aria-hidden="true">·</span>Pending</span></li></ol></section><section class="cr-responsibility-card" aria-labelledby="next"><div><span class="cr-section-kicker">Next action</span><h3 id="next">What happens next?</h3><p>The assigned reviewer is expected to complete the review.</p></div><div class="cr-responsibility-state"><span class="cr-state-label">Your access</span><strong>Read-only at this stage</strong><span>Only authorized actions are shown below.</span></div></section><section class="cr-actions" aria-labelledby="actions"><div class="cr-section-heading"><h3 id="actions">Review actions</h3></div><p class="cr-readonly">No review action is assigned to you at this stage.</p><section class="cr-comment-section" aria-labelledby="comments"><h4 id="comments">Comments</h4><form class="cr-comment-form"><label for="comment">Comment</label><textarea id="comment" maxlength="5000"></textarea><p data-generated-counter>0 / 5000 characters</p><button type="button">Post comment</button></form></section></section><details class="cr-related-request"><summary>Related document request</summary><div class="cr-related-request-body"><p>Linking does not approve or complete either record.</p><label for="related">Existing document request ID</label><input id="related" type="number"></div></details></div></div><footer class="uim-modal-foot">Private committee record</footer></div></div>`;

const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.setContent(`<html lang="en"><head><style>*{box-sizing:border-box}body{margin:0;background:#eef2ed}${read('public/css/ui.css')}${read('public/css/modal-reference.css')}</style></head><body>${body}</body></html>`);
  for (const width of [320, 390, 768, 800, 1024, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    const result = await page.locator('.cr-modal-panel').evaluate(panel => {
      const content = panel.querySelector('.cr-modal-body');
      return { overflow: content.scrollWidth > content.clientWidth + 1, columns: getComputedStyle(panel.querySelector('.cr-stepper')).gridTemplateColumns };
    });
    assert.equal(result.overflow, false, `${width}: workflow has no horizontal overflow`);
    const comment = await page.locator('.cr-comment-form').evaluate(form => ({ textarea: form.querySelector('textarea').getBoundingClientRect().width, content: form.clientWidth - parseFloat(getComputedStyle(form).paddingLeft) - parseFloat(getComputedStyle(form).paddingRight) }));
    assert.ok(comment.textarea >= comment.content - 1, `${width}: comment textarea uses the full form row`);
     if (width <= 800) assert.equal(result.columns.trim().split(/\s+/).length, 1, `${width}: workflow stepper is vertical`);
    else assert.equal(result.columns.trim().split(/\s+/).length, 3, `${width}: workflow stepper is horizontal`);
    const axe = await new AxeBuilder({ page }).include('.cr-workflow-panel').analyze();
    if (axe.violations.length) console.log(`${width}: ${axe.violations.map(violation => `${violation.id} (${violation.nodes.map(node => node.html).join(' | ')})`).join(', ')}`);
    assert.equal(axe.violations.length, 0, `${width}: workflow accessibility violations`);
  }
  const summary = page.locator('.cr-related-request summary');
  await summary.focus();
  await page.keyboard.press('Enter');
  assert.equal(await page.locator('.cr-related-request').evaluate(node => node.open), true, 'related request disclosure opens by keyboard');
  console.log('PASS committee workflow fixture: 320/390/768/1024/1440, overflow, responsive stepper, axe and keyboard disclosure');
} finally {
  await browser.close();
}
