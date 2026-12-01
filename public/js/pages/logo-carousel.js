/* Hero logo carousel. Loaded via dynamic import() only on pages that
   render [data-logo-carousel]. Vanilla crossfade rotator: one timer per
   carousel, autoplay pauses on hover/focus/hidden tab, honors
   prefers-reduced-motion (manual navigation only), arrow-key support,
   and full cleanup on pagehide. */
(function () {
  'use strict';

  var AUTOPLAY_MS = 5000;

  function initCarousel(root) {
    if (root.dataset.logoReady) return;
    root.dataset.logoReady = '1';

    var slides = Array.prototype.slice.call(root.querySelectorAll('[data-logo-slide]'));
    if (slides.length < 2) {
      var nav = root.querySelector('.logo-nav');
      if (nav) nav.hidden = true;
      return;
    }

    var motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    var reduceMotion = motionQuery.matches;
    var prev = root.querySelector('[data-logo-prev]');
    var next = root.querySelector('[data-logo-next]');
    var dots = Array.prototype.slice.call(root.querySelectorAll('[data-logo-dot]'));
    var index = Math.max(0, slides.findIndex(function (slide) {
      return slide.classList.contains('is-active');
    }));
    var toggle = root.querySelector('[data-logo-toggle]');
    var timer = null;
    var userPaused = false;

    function show(n) {
      index = ((n % slides.length) + slides.length) % slides.length;
      slides.forEach(function (slide, i) {
        var active = i === index;
        slide.classList.toggle('is-active', active);
        if (active) {
          slide.removeAttribute('aria-hidden');
          slide.removeAttribute('inert');
        } else {
          slide.setAttribute('aria-hidden', 'true');
          slide.setAttribute('inert', '');
        }
      });
      dots.forEach(function (dot, i) {
        if (i === index) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
      });
    }

    function start() {
      if (reduceMotion || userPaused || timer || document.hidden || root.contains(document.activeElement)) return;
      timer = window.setInterval(function () {
        show(index + 1);
      }, AUTOPLAY_MS);
    }

    function stop() {
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
    }

    function restart() {
      stop();
      start();
    }

    function onPrev() { show(index - 1); restart(); }
    function onNext() { show(index + 1); restart(); }
    function onDot(event) {
      var dot = event.target.closest('[data-logo-dot]');
      if (!dot) return;
      show(parseInt(dot.getAttribute('data-logo-dot'), 10) || 0);
      restart();
    }
    function onToggle() {
      userPaused = !userPaused;
      toggle.textContent = userPaused ? 'Resume' : 'Pause';
      toggle.setAttribute('aria-label', userPaused ? 'Resume logo rotation' : 'Pause logo rotation');
      if (userPaused) stop();
      else start();
    }
    function onKey(event) {
      if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
      // Only hijack arrows when focus is inside this carousel.
      if (!root.contains(document.activeElement)) return;
      event.preventDefault();
      if (event.key === 'ArrowLeft') onPrev();
      else onNext();
    }
    function onMouseEnter() { stop(); }
    function onMouseLeave() { start(); }
    function onFocusIn() { stop(); }
    function onFocusOut() { start(); }
    function onVisibility() {
      if (document.hidden) stop();
      else start();
    }
    function onMotionChange(event) {
      reduceMotion = event.matches;
      if (reduceMotion) stop();
      else start();
    }
    function onPageHide() {
      stop();
      teardown();
    }
    function teardown() {
      if (prev) prev.removeEventListener('click', onPrev);
      if (next) next.removeEventListener('click', onNext);
      root.removeEventListener('click', onDot);
      if (toggle) toggle.removeEventListener('click', onToggle);
      root.removeEventListener('keydown', onKey);
      root.removeEventListener('mouseenter', onMouseEnter);
      root.removeEventListener('mouseleave', onMouseLeave);
      root.removeEventListener('focusin', onFocusIn);
      root.removeEventListener('focusout', onFocusOut);
      document.removeEventListener('visibilitychange', onVisibility);
      motionQuery.removeEventListener('change', onMotionChange);
      window.removeEventListener('pagehide', onPageHide);
      delete root.dataset.logoReady;
    }

    if (prev) prev.addEventListener('click', onPrev);
    if (next) next.addEventListener('click', onNext);
    if (toggle) toggle.addEventListener('click', onToggle);
    root.addEventListener('click', onDot);
    root.addEventListener('keydown', onKey);
    root.addEventListener('mouseenter', onMouseEnter);
    root.addEventListener('mouseleave', onMouseLeave);
    root.addEventListener('focusin', onFocusIn);
    root.addEventListener('focusout', onFocusOut);
    document.addEventListener('visibilitychange', onVisibility);
    motionQuery.addEventListener('change', onMotionChange);
    window.addEventListener('pagehide', onPageHide);

    show(index);
    start();
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-logo-carousel]').forEach(initCarousel);
  }

  init(document);
  window.UIMLogoCarousel = { init: init };
})();
