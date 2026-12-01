// Actual shared dialog/confirmation/tab runtime, authored styles, synthetic records.
// No application bootstrap, server, credentials or real requests.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const paths = new Map(Array.from(read('resources/views/components/icon.blade.php').matchAll(/'([^']+)'\s*=>\s*'([^']*)'/g), match => [match[1], match[2]]));
const icon = name => `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">${paths.get(name) || paths.get('info')}</svg>`;
const icons = markup => markup.replace(/<x-icon name="([^"]+)"\s*\/>/g, (_, name) => icon(name));
let confirm = read('resources/views/components/confirm-modal.blade.php');
confirm = icons(confirm.slice(confirm.indexOf('<div\n')).replace(/{{[^}]*}}/g, ''));
function modal(id, panel, heading, body, extra = '', mode = 'create') {
  let header = `<div class="modal-reference-heading"><span class="modal-heading-icon">${icon('file-text')}</span><h2 class="uim-modal-title" id="${id}-title">${heading}</h2></div><button type="button" class="uim-modal-close" data-close-modal aria-label="Close dialog">${icon('x')}</button>`;
  if (id === 'memberModal') {
    const source = read('resources/views/admin/member-modal.blade.php');
    header = icons(source.slice(source.indexOf('<x-slot:header>') + '<x-slot:header>'.length, source.indexOf('</x-slot:header>')))
      .replaceAll("{{ $modalMode === 'edit' ? 'Edit member' : 'New member' }}", mode === 'edit' ? 'Edit member' : 'New member');
  }
  if (id === 'document-request' || id === 'committee-overview') {
    const source = read('resources/views/components/request/overview.blade.php');
    header = icons(source.slice(source.indexOf('<x-slot:header>') + '<x-slot:header>'.length, source.indexOf('</x-slot:header>')))
      .replaceAll('{{ $eyebrow }}', 'Document request')
      .replaceAll('{{ $reference }}', 'DR-42')
      .replaceAll('{{ $title }}', heading)
      .replaceAll('{{ $id }}-title', `${id}-title`)
      .replace('<x-ui.status-badge :status="$status" :label="$statusLabel" />', `<span class="status-badge is-danger">${icon('x-circle')}Declined</span>`);
  }
  assert.doesNotMatch(header, /\{\{|<x-/);
  const size = ['document-request', 'committee-overview'].includes(id) ? 'default' : 'large';
  const marker = ['document-request', 'committee-overview'].includes(id) ? ' data-request-overview-modal' : '';
  return `<div class="uim-modal ${extra}" id="${id}" role="dialog" aria-modal="true" aria-labelledby="${id === 'folder' ? 'folderInfoModal-title' : `${id}-title`}"${marker} hidden><div class="uim-modal-backdrop" data-close-modal></div><div class="uim-modal-panel uim-modal-size-${size} ${panel}" role="document">${id === 'folder' ? '' : `<header class="uim-modal-head ${extra ? 'cr-modal-head' : ''}">${header}</header>`}<div class="uim-modal-body ${id === 'folder' ? 'folder-info-modal-body' : ''}">${body}</div></div></div>`;
}
// Create-mode markup mirrors resources/views/admin/member-modal.blade.php and
// _assignment-row / image-picker so the approved composition is measured as authored.
const required = '<span class="member-required" aria-hidden="true"> *</span>';
const sections = [
  ['members', 'Member details', 'Used for sign-in and account records.', `<div class="grid2"><div class="field"><label for="mm-name">Name${required}</label><input id="mm-name" type="text" name="name" required maxlength="120"></div><div class="field"><label for="mm-email">Email${required}</label><input id="mm-email" type="email" name="email" required maxlength="255"></div></div>`],
  ['layers', 'Committee assignments', 'Positions describe a member only. They never grant administrative privileges.', `<div class="field"><label>Committee assignments</label><p class="muted">One account may represent multiple committees. Inactive assignments are retained in account history.</p><div id="memberAssignments"><div class="member-assignment-row" data-assignment-row data-assignment-index="0" data-assignment-persisted="false" data-assignment-removed="false"><div class="field"><label for="assignment-0-committee">Committee</label><select id="assignment-0-committee" name="assignments[0][committee_key]"><option value="">Select committee</option><option>CFIM</option></select></div><div class="field"><label for="assignment-0-position-preset">Position</label><select id="assignment-0-position-preset" name="assignments[0][position_preset]" data-position-preset><option>Member</option><option>Other</option></select><div class="position-other" data-position-other hidden><label for="assignment-0-position-other">Custom position</label><input id="assignment-0-position-other" type="text" name="assignments[0][position_other]" disabled></div></div><button type="button" class="btn btn-danger btn-small" data-remove-assignment aria-pressed="false">Remove</button><p class="muted" data-assignment-removal-status role="status" hidden>Pending removal. This assignment will be removed only when you save. Choose Undo removal to keep it.</p></div></div><button type="button" class="btn btn-quiet btn-small" id="addMemberAssignment">${icon('plus')}Add assignment</button></div>`],
  ['file-image', 'Profile photo', 'JPG, PNG, or WebP up to 4 MB.', `<div class="member-photo-editor"><div class="image-picker image-picker-portrait image-picker-inline" data-image-picker data-max-kb="4096"><div class="picker-preview" data-picker-preview-wrap><p class="picker-empty" data-picker-empty>${icon('file-image')}<span>No image</span></p><img data-picker-preview hidden alt="" width="300" height="400"></div><div class="picker-body"><span class="picker-field-label">Replace photo</span><p class="picker-status" data-picker-status role="status">No file selected.</p><div class="picker-controls"><label class="btn btn-outline btn-small picker-browse" for="mm-photo-input">Choose image</label><input class="picker-native" id="mm-photo-input" type="file" accept=".jpg,.jpeg,.png,.webp"><button type="button" class="btn btn-quiet btn-small picker-clear" data-picker-clear hidden>Clear selection</button></div><p class="muted picker-hint">Choose an image, then save the member changes. Portrait photos (3:4) work best.</p></div></div></div>`],
  ['lock', 'Password', 'Passwords are stored hashed.', `<div class="grid2"><div class="field"><label for="mm-password">Password${required}</label><div class="modal-password-field"><input id="mm-password" type="password" name="password" required autocomplete="new-password"><button type="button" data-password-toggle data-password-target="mm-password" aria-label="Show new password" aria-controls="mm-password" aria-pressed="false">Show</button></div></div><div class="field"><label for="mm-password-confirmation">Confirm password${required}</label><div class="modal-password-field"><input id="mm-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password"><button type="button" data-password-toggle data-password-target="mm-password-confirmation" aria-label="Show password confirmation" aria-controls="mm-password-confirmation" aria-pressed="false">Show</button></div></div></div>`],
];
const memberBody = `<p class="muted modal-reference-intro">Create a new account for the member portal. Passwords are stored hashed. If the response is lost, refresh Members before retrying; the account may already exist.</p><form id="memberModalForm" data-member-editor>${sections.map(([symbol, title, note, fields]) => `<div class="member-form-section"><div class="member-form-section-head"><span class="member-form-icon">${icon(symbol)}</span><div><h3>${title}</h3></div><p class="muted">${note}</p></div>${fields}</div>`).join('')}<div class="uim-modal-foot"><button class="btn btn-quiet" type="button" data-close-modal>Cancel</button><button class="btn btn-primary" type="submit">${icon('user-plus')}Create member</button></div></form>`;
const dataCards = entries => entries.map(([label, value]) => `<div><dt>${label}</dt><dd>${value}</dd></div>`).join('');
const committeeOverviewBody = `<dl class="request-overview-facts">${dataCards([['Requester', 'Synthetic member'], ['Submitted', 'Nov 7, 2026 · 3:02 PM'], ['Committee', 'CFIM · Funds'], ['Workflow', 'Awaiting review']])}</dl><p class="request-overview-summary">What happens next: the configured Project Head review comes first; the assigned Facilitating Officer then makes the final decision. Approved requests remain open until the work is marked complete.</p><footer class="uim-modal-foot"><button class="btn btn-outline" type="button" data-close-modal>Close</button><a class="btn btn-primary" href="#committee-request-detail">View full details</a></footer>`;
const documentRequestBody = `<dl class="request-overview-facts">${dataCards([['Requester', 'Synthetic member'], ['Submitted', 'Nov 7, 2026'], ['Direction', 'CFIM → CHEAR'], ['Requested item', 'General document access'], ['Reference number', 'SYNTHETIC-42']])}</dl><p class="request-overview-summary">Synthetic request purpose retained in full.</p><footer class="uim-modal-foot"><button class="btn btn-outline" type="button" data-close-modal>Close</button><a class="btn btn-primary" href="#document-request-detail">View full details</a></footer>`;
const folderSource = read('resources/views/documents/_folder-info-modal.blade.php');
const folderBody = icons(folderSource.slice(folderSource.indexOf('  <div class="folder-info-modal"'), folderSource.lastIndexOf('</x-modal>')))
  .replace(/@csrf|@method\('DELETE'\)/g, '')
  .replace('<x-actor-password />', '<input type="password" name="actor_password" aria-label="Current actor password">')
  .replace('Folder information</h2>', 'CADS — Committee Files</h2>')
  .replace('Loading folder path…', 'Home / CADS — Committee Files')
  .replace('<dl class="document-detail-grid" data-folder-info-details></dl>', `<dl class="document-detail-grid" data-folder-info-details>${dataCards([['Name', 'CADS — Committee Files'], ['Location', 'Home'], ['Owner', '—'], ['Access', 'Committee'], ['Created', '1 week ago'], ['Last modified', '1 week ago'], ['Items', '1 folder, 2 files'], ['Total size', '77 B']])}</dl>`)
  .replace('Loading activity…', 'No recent activity')
  .replace('<div class="folder-info-actions" data-folder-info-actions></div>', '<div class="folder-info-actions" data-folder-info-actions><button type="button" class="btn btn-primary">Open</button><button type="button" class="btn btn-outline">Copy link</button></div>');
const actorField = '<div class="field"><label>Your current UIM password<input type="password" name="actor_password"></label><p class="muted">Required for protected changes. Accounts without a usable local password cannot perform protected changes.</p></div>';
const editBody = `<p class="muted modal-reference-intro">Changes apply immediately.</p><form id="memberModalForm">${sections.map(([symbol, title, note, fields]) => `<div class="member-form-section"><div class="member-form-section-head"><span class="member-form-icon">${icon(symbol)}</span><div><h3>${title}</h3></div><p class="muted">${note}</p></div>${fields}</div>`).join('').replaceAll('mm-', 'em-').replaceAll(required, '')}${actorField}<p class="muted">Your password is required for assignment, sign-in email, credential changes or replacement/removal of a managed photo. Old-photo cleanup runs only after a successful save; do not repeat a committed save if cleanup needs attention.</p><div class="uim-modal-foot"><button class="btn btn-quiet" type="button" data-close-modal>Cancel</button><button class="btn btn-primary" type="submit">Save changes</button></div></form><div class="member-danger-section"><div><span class="section-kicker">Danger zone</span><h3>Delete account</h3><p class="muted">This permanently removes the member account and revokes its active session.</p></div><form>${actorField}<button class="btn btn-danger" type="submit">Delete this account</button></form></div>`;
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  const errors = [];
  let forbiddenRequests = 0;
  page.on('pageerror', error => errors.push(error.message));
  await page.route('**/*', route => {
    forbiddenRequests++;
    return route.abort();
  });
  // Include the real legacy inline rules to detect specificity regressions.
  const base = read('resources/views/layouts/base.blade.php');
  const scriptEnabledBase = base.replace(/<noscript>[\s\S]*?<\/noscript>/g, '');
  const styles = Array.from(scriptEnabledBase.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g), match => match[1]).join('\n');
  await page.setContent(`<html data-uim-shell="portal"><head><base href="http://modal.test/"><style>*{box-sizing:border-box}body{margin:0}${read('public/css/ui.css')}${styles}${read('public/css/v26.css')}${read('public/css/selected-reworks.css')}${read('public/css/documents-workspace-v2.css')}${read('public/css/modal-reference.css')}</style></head><body><div class="layout"><button id="opener" type="button">Open</button>${modal('memberModal', 'member-editor-modal member-create-reference', 'New member', memberBody)}${modal('committee-overview', 'request-overview-modal', 'Budget request / reimbursement', committeeOverviewBody)}${modal('document-request', 'request-overview-modal', 'Document access request', documentRequestBody)}${modal('folder', 'folder-info-modal-panel', 'Folder information', folderBody)}</div>${confirm}</body></html>`);
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await page.addScriptTag({ content: read('public/js/pages/editor-tabs.js') });
  await page.addScriptTag({ content: read('public/js/pages/profile-password.js') });
  await page.evaluate(() => { document.dispatchEvent(new Event('DOMContentLoaded')); window.UIMEditorTabs?.init(document); });
  for (const width of [1440, 1024, 768, 390, 375, 320]) {
    const height = width === 1440 ? 1400 : 1000;
    await page.setViewportSize({ width, height });
    for (const id of ['memberModal', 'committee-overview', 'document-request', 'folder']) {
      await page.evaluate(id => { document.documentElement.dataset.uimShell = id === 'folder' ? 'workspace' : 'portal'; }, id);
      await page.evaluate(id => window.UIMModal.open(id, { trigger: document.querySelector('#opener') }), id);
      await page.waitForTimeout(220);
      await page.locator(`#${id} .uim-modal-body`).evaluate(body => { body.scrollTop = 0; });
      const bounds = await page.locator(`#${id} .uim-modal-panel`).evaluate(panel => ({
        left: panel.getBoundingClientRect().left, right: panel.getBoundingClientRect().right,
        height: panel.getBoundingClientRect().height, background: getComputedStyle(panel).backgroundImage,
        bodyFits: panel.querySelector('.uim-modal-body').scrollWidth <= panel.querySelector('.uim-modal-body').clientWidth + 1,
      }));
      assert.ok(bounds.left >= 0 && bounds.right <= width && bounds.height <= height);
      if (id === 'memberModal') {
        const availableWidth = await page.evaluate(() => document.documentElement.clientWidth);
        assert.equal(Math.round(bounds.right - bounds.left), Math.min(840, availableWidth - 32), `${width}: member panel keeps the large-dialog width`);
      }
      assert.equal(bounds.background, 'none', `${id}: decorative panel artwork is removed`);
      assert.equal(bounds.bodyFits, true, `${width}/${id}: dialog content fits`);
      const focusBoundary = await page.locator(`#${id}`).evaluate(root => {
        const nodes = [...root.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),summary,[tabindex]:not([tabindex="-1"])')]
          .filter(el => el.tabIndex >= 0 && !el.matches(':disabled') && el.offsetParent !== null && (!el.checkVisibility || el.checkVisibility()));
        nodes.at(-1).focus();
        nodes[0].dataset.offlineFirst = 'true';
        nodes.at(-1).dataset.offlineLast = 'true';
        return nodes.length;
      });
      assert.ok(focusBoundary > 1);
      await page.keyboard.press('Tab');
      assert.equal(await page.evaluate(() => document.activeElement.dataset.offlineFirst), 'true', `${id}: forward focus wraps`);
      await page.keyboard.press('Shift+Tab');
      assert.equal(await page.evaluate(() => document.activeElement.dataset.offlineLast), 'true', `${id}: reverse focus wraps`);
      await page.locator(`#${id} .uim-modal-body`).evaluate(body => { body.scrollTop = 0; });
      assert.equal(await page.locator(`#${id} [hidden]`).evaluateAll(nodes => nodes.every(node => getComputedStyle(node).display === 'none')), true, `${id}: styled controls never expose hidden forms or inactive content`);
      if (id === 'folder' || id === 'document-request' || id === 'committee-overview') {
        const gridSelector = id === 'folder' ? '.document-detail-grid' : '.request-overview-facts';
        const typography = await page.locator(`#${id} ${gridSelector}`).evaluate(grid => ({
          label: parseFloat(getComputedStyle(grid.querySelector('dt')).fontSize),
          value: parseFloat(getComputedStyle(grid.querySelector('dd')).fontSize),
          cards: Array.from(grid.children, node => getComputedStyle(node).borderRadius),
        }));
        assert.ok(typography.label >= 13 && typography.value >= 14, `${id}: readable compact metadata`);
        assert.ok(typography.cards.every(radius => parseFloat(radius) >= 10));
      }
      if (id === 'document-request' || id === 'committee-overview') {
        const summary = page.locator(`#${id} .request-overview-summary`);
        assert.equal(await summary.isVisible(), true, `${width}: overview summary is visible`);
        assert.equal(await summary.evaluate(node => node.scrollWidth <= node.clientWidth + 1), true, `${width}: summary has no horizontal overflow`);
      }
      if (width === 1440 || width === 390) await page.screenshot({ path: `/tmp/opencode/modal-reference-${id}-${width}.png` });
      if (id === 'memberModal') {
        const reference = await page.locator('#memberModal').evaluate(modal => {
          const heading = modal.querySelector('.modal-reference-heading');
          const section = modal.querySelector('.member-form-section');
          const preview = modal.querySelector('.picker-preview');
          const remove = modal.querySelector('[data-remove-assignment]');
          const footer = modal.querySelector('#memberModalForm>.uim-modal-foot');
          const buttons = Array.from(footer.querySelectorAll('.btn'));
          const footerBox = footer.getBoundingClientRect();
          return {
            direction: getComputedStyle(heading).flexDirection,
            titleSize: parseFloat(getComputedStyle(heading.querySelector('h2')).fontSize),
            sectionRadius: parseFloat(getComputedStyle(section).borderRadius),
            iconSize: preview ? parseFloat(getComputedStyle(modal.querySelector('.member-form-icon')).width) : 0,
            preview: preview ? [preview.getBoundingClientRect().width, preview.getBoundingClientRect().height] : [],
            removeSize: remove ? [remove.getBoundingClientRect().width, remove.getBoundingClientRect().height] : [],
            removeFontSize: remove ? parseFloat(getComputedStyle(remove).fontSize) : 1,
            justify: getComputedStyle(footer).justifyContent,
            groupOffset: Math.abs((buttons[0].getBoundingClientRect().left + buttons.at(-1).getBoundingClientRect().right) / 2 - (footerBox.left + footerBox.right) / 2),
            buttonWidths: buttons.map(button => Math.round(button.getBoundingClientRect().width)),
            required: modal.querySelectorAll('.member-required').length,
            controlHeight: parseFloat(getComputedStyle(modal.querySelector('#mm-name')).height),
          };
        });
        assert.equal(reference.direction, 'row', `${width}: member heading is compact and left-aligned`);
        assert.equal(reference.titleSize, 20);
        assert.equal(reference.sectionRadius, 12, 'sections share a restrained radius');
        assert.equal(reference.iconSize, 36);
        assert.equal(Math.round(reference.preview[0]), 120, 'photo preview stays compact');
        assert.ok(reference.removeSize.every(size => size >= 44), 'remove action remains a touch target');
        assert.ok(reference.removeFontSize >= 14, 'remove action keeps a readable text label');
        assert.equal(reference.justify, 'flex-end');
        assert.equal(reference.required, 4, 'create-only required markers present');
        assert.ok(reference.controlHeight >= 44, 'controls stay at the reference height');
        await page.locator('#memberModal .uim-modal-body').evaluate(body => { body.scrollTop = body.scrollHeight; });
        const footerReachable = await page.locator('#memberModal .uim-modal-foot').evaluate(footer => footer.getBoundingClientRect().bottom <= footer.closest('.uim-modal-panel').getBoundingClientRect().bottom + 1);
        assert.equal(footerReachable, true, `${width}: member form footer remains reachable by scrolling`);
        await page.locator('[data-password-target="mm-password"]').click();
        assert.equal(await page.locator('#mm-password').getAttribute('type'), 'text');
        await page.locator('[data-password-target="mm-password"]').click();
        assert.equal(await page.locator('#mm-password').getAttribute('type'), 'password');
      }
      await page.keyboard.press('Escape');
      await page.waitForFunction(id => document.querySelector(`#${id}`).hidden, id);
      assert.equal(await page.evaluate(() => document.activeElement.id), 'opener', `${id}: Escape restores the opener`);
    }
    for (const danger of [false, true]) {
      await page.evaluate(danger => window.UIMConfirm.open(document.querySelector('#opener'), { title: danger ? 'Delete member account permanently?' : 'Log out?', message: danger ? 'Permanently delete this account and revoke its active session. This cannot be undone; committee document files are not deleted.' : 'You will need to sign in again to continue.', action: danger ? 'Delete account' : 'Log out', variant: danger ? 'danger' : 'default', icon: danger ? 'delete' : 'logout', risk: danger ? 'high' : 'normal' }, () => { throw new Error('Must never confirm in presentation QA'); }), danger);
      await page.waitForTimeout(220);
      if (danger) assert.equal(await page.evaluate(() => document.activeElement.id), 'uimConfirmCancel');
      const buttons = await page.locator('#uimConfirmModal .uim-confirm-actions .btn').evaluateAll(nodes => nodes.map(node => ({ width: node.getBoundingClientRect().width, height: node.getBoundingClientRect().height })));
      assert.ok(buttons.every(button => button.width >= 44 && button.height >= 44));
      if (width === 1440 || width === 390) await page.screenshot({ path: `/tmp/opencode/modal-reference-${danger ? 'delete' : 'logout'}-${width}.png` });
      await page.locator('#uimConfirmCancel').click();
    }
  }

  // Edit mode is measured on its own page so it keeps the real #memberModal id
  // and therefore the V26 geometry the admin members page actually renders.
  const editPage = await browser.newPage();
  const editErrors = [];
  editPage.on('pageerror', error => editErrors.push(error.message));
  await editPage.route('**/*', route => {
    forbiddenRequests++;
    return route.abort();
  });
  await editPage.setContent(`<html data-uim-shell="portal"><head><base href="http://modal.test/"><style>*{box-sizing:border-box}body{margin:0}${read('public/css/ui.css')}${styles}${read('public/css/v26.css')}${read('public/css/selected-reworks.css')}${read('public/css/documents-workspace-v2.css')}${read('public/css/modal-reference.css')}</style></head><body><div class="layout"><button id="opener" type="button">Open</button>${modal('memberModal', 'member-editor-modal', 'Edit member', editBody, '', 'edit')}</div>${confirm}</body></html>`);
  await editPage.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await editPage.addScriptTag({ content: read('public/js/pages/profile-password.js') });
  await editPage.evaluate(() => { document.dispatchEvent(new Event('DOMContentLoaded')); });
  for (const width of [1440, 1024, 768, 390, 375, 320]) {
    const height = width === 1440 ? 1400 : 1000;
    await editPage.setViewportSize({ width, height });
    await editPage.evaluate(() => window.UIMModal.open('memberModal', { trigger: document.querySelector('#opener') }));
    await editPage.waitForTimeout(220);
    await editPage.locator('#memberModal .uim-modal-body').evaluate(body => { body.scrollTop = 0; });
    const edit = await editPage.locator('#memberModal').evaluate(modal => {
      const panel = modal.querySelector('.uim-modal-panel');
      const head = modal.querySelector('.member-form-section-head');
      const danger = modal.querySelector('.member-danger-section');
      const text = danger.firstElementChild.getBoundingClientRect();
      const form = danger.querySelector('form').getBoundingClientRect();
      const body = modal.querySelector('.uim-modal-body').getBoundingClientRect();
      return {
        panelWidth: Math.round(panel.getBoundingClientRect().width),
        headDisplay: getComputedStyle(head).display,
        iconWidth: parseFloat(getComputedStyle(modal.querySelector('.member-form-icon')).width),
        required: modal.querySelectorAll('.member-required').length,
        dangerDisplay: getComputedStyle(danger).display,
        copyWidth: Math.round(text.width),
        formWidth: Math.round(form.width),
        overlap: form.top < text.bottom && form.left < text.right,
        cardHeight: Math.round(danger.getBoundingClientRect().height),
        bodyWidth: Math.round(body.width),
        horizontalFit: modal.querySelector('.uim-modal-body').scrollWidth <= modal.querySelector('.uim-modal-body').clientWidth + 1,
      };
    });
    const editAvailableWidth = await editPage.evaluate(() => document.documentElement.clientWidth);
    assert.equal(edit.panelWidth, Math.min(840, editAvailableWidth - 32), `${width}: edit panel keeps the shared large-dialog width`);
    assert.equal(edit.headDisplay, 'grid', `${width}: edit sections put the icon beside the heading`);
    assert.equal(edit.iconWidth, 36);
    assert.equal(edit.required, 0, `${width}: required markers stay create-only`);
    assert.equal(edit.dangerDisplay, 'grid', `${width}: danger zone is a two-column card`);
    assert.equal(edit.overlap, false, `${width}: the delete form never squeezes the danger copy`);
    assert.ok(edit.copyWidth > 120, `${width}: danger copy keeps a readable column (${edit.copyWidth}px)`);
    assert.ok(edit.formWidth <= Math.min(340, edit.bodyWidth), `${width}: actor-password form is bounded by the compact danger-column contract`);
    assert.ok(edit.cardHeight < 500, `${width}: danger card stays bounded (${edit.cardHeight}px)`);
    assert.equal(edit.horizontalFit, true, `${width}: edit body never overflows horizontally`);
    await editPage.locator('#memberModal .uim-modal-body').evaluate(body => { body.scrollTop = body.scrollHeight; });
    const reachable = await editPage.locator('#memberModal .member-danger-section .btn').evaluate(button => button.getBoundingClientRect().bottom <= button.closest('.uim-modal-panel').getBoundingClientRect().bottom + 1);
    assert.equal(reachable, true, `${width}: edit delete action remains reachable by scrolling`);
    if (width === 1440 || width === 390) await editPage.screenshot({ path: `/tmp/opencode/modal-reference-memberEdit-bottom-${width}.png` });
    await editPage.keyboard.press('Escape');
    await editPage.waitForFunction(() => document.querySelector('#memberModal').hidden);
  }
  assert.deepEqual(editErrors, []);
  assert.deepEqual(errors, []);
  assert.equal(forbiddenRequests, 0);
   console.log('PASS: clean create/edit member, compact Committee/Document Request overviews, folder, logout and high-risk dialogs at 1440/1024/768/390/375/320px; no artwork, password visibility, overview forms/tabs, Cancel focus, bounded panels, no network or submissions.');
} finally { await browser.close(); }
