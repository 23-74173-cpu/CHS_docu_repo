// Shared Playwright helper for the authored site-wide confirmation modal.
// It refuses hidden primary controls and reports the rendered modal state.
export async function confirmVisible(page, label = 'confirmation') {
  const dialog = page.locator('#uimConfirmModal.is-open').last();
  await dialog.waitFor({ state: 'visible' });
  const primary = dialog.locator('#uimConfirmGo');
  const title = (await dialog.locator('#uimConfirmTitle').textContent())?.trim() ?? '';
  const message = (await dialog.locator('#uimConfirmMessage').textContent())?.trim() ?? '';
  if (await primary.count() !== 1 || !(await primary.isVisible())) {
    const hidden = await primary.getAttribute('hidden');
    throw new Error(`${label}: confirmation primary unavailable; title=${JSON.stringify(title)} message=${JSON.stringify(message)} hidden=${hidden !== null}`);
  }
  await primary.click();
  return { title, message };
}
