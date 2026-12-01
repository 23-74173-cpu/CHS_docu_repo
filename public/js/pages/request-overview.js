(() => {
  const interactiveTarget = 'button, a, input, select, textarea, label, summary, form, [role="button"], [contenteditable]';

  function openOverview(event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    const card = event.target.closest('[data-request-card]');
    if (!card || event.target.closest(interactiveTarget) || window.getSelection()?.toString()) return;

    const modalId = card.dataset.requestCard;
    const modal = modalId ? document.getElementById(modalId) : null;
    if (!modal?.matches('[data-request-overview-modal]')) return;

    const trigger = [...card.querySelectorAll('[data-open-modal]')]
      .find((candidate) => candidate.dataset.openModal === modalId) ?? null;
    window.UIMModal?.open(modalId, {
      trigger,
      focus: '[data-close-modal].request-overview-close',
    });
  }

  document.addEventListener('click', openOverview);
  document.documentElement.dataset.requestOverviewReady = 'true';
  window.UIMRequestOverview = {
    init() {},
    destroy() {},
  };
})();
