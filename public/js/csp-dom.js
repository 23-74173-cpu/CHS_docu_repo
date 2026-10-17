(() => {
  const wireImage = (image) => {
    if (image.dataset.cspWired === 'true') return;
    image.dataset.cspWired = 'true';

    if (image.matches('[data-avatar-image]')) {
      image.addEventListener('load', () => image.classList.add('is-loaded'));
      image.addEventListener('error', () => image.remove());
      if (image.complete) {
        if (image.naturalWidth > 0) image.classList.add('is-loaded');
        else image.remove();
      }
    }

    if (image.matches('[data-ui-image]')) {
      image.addEventListener('load', () => image.closest('.ui-img')?.classList.add('is-loaded'));
      image.addEventListener('error', () => {
        image.closest('.ui-img')?.classList.add('is-broken');
        image.remove();
      });
      if (image.complete) {
        if (image.naturalWidth > 0) image.closest('.ui-img')?.classList.add('is-loaded');
        else {
          image.closest('.ui-img')?.classList.add('is-broken');
          image.remove();
        }
      }
    }

    if (image.matches('[data-portrait-fallback]')) {
      image.addEventListener('error', () => {
        const fallback = document.createElement('span');
        fallback.className = 'portrait-fallback';
        fallback.setAttribute('aria-hidden', 'true');
        fallback.textContent = image.dataset.portraitFallback || '';
        image.replaceWith(fallback);
      });
      if (image.complete && image.naturalWidth === 0) image.dispatchEvent(new Event('error'));
    }
  };

  const wire = (root = document) => {
    root.querySelectorAll?.('[data-font-stylesheet]').forEach((link) => {
      if (link.dataset.cspWired === 'true') return;
      link.dataset.cspWired = 'true';
      link.addEventListener('load', () => { link.media = 'all'; });
    });
    root.querySelectorAll?.('[data-avatar-image], [data-ui-image], [data-portrait-fallback]').forEach(wireImage);
  };

  document.addEventListener('change', (event) => {
    if (event.target.matches('[data-committee-context]')) event.target.form?.requestSubmit();
  });
  document.addEventListener('click', (event) => {
    const back = event.target.closest('[data-history-back]');
    if (!back || history.length <= 1) return;
    event.preventDefault();
    history.back();
  });

  wire();
  new MutationObserver((records) => records.forEach((record) => record.addedNodes.forEach((node) => {
    if (node.nodeType === Node.ELEMENT_NODE) {
      wire(node);
      if (node.matches?.('[data-avatar-image], [data-ui-image], [data-portrait-fallback]')) wireImage(node);
    }
  }))).observe(document.documentElement, { childList: true, subtree: true });
})();
