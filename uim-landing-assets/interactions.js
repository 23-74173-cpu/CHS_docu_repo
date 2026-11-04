(() => {
  'use strict';
  const content = window.UIM_CONTENT;
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const escape = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const icon = name => `<svg class="icon" aria-hidden="true"><use href="#${name}"/></svg>`;
  const people = new Map(content.people.map(person => [person.id, person]));
  const appOrigin = 'http://127.0.0.1:8000';
  const conceptB = document.documentElement.dataset.concept === 'b';
  const media = matchMedia('(prefers-reduced-motion: reduce)');
  const params = new URLSearchParams(location.search);
  const motionPreference = () => { document.documentElement.dataset.reduce = String(media.matches || params.get('reduce') === '1'); };
  motionPreference();
  media.addEventListener('change', motionPreference);

  // Inline Lucide-style geometry, local and dependency-free.
  $('[data-icon-sprite]').innerHTML = `<svg xmlns="http://www.w3.org/2000/svg"><defs>
    <symbol id="arrow-up-right" viewBox="0 0 24 24"><path d="M7 17 17 7M7 7h10v10"/></symbol>
    <symbol id="arrow-right" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
    <symbol id="arrow-left" viewBox="0 0 24 24"><path d="M19 12H5m6-6-6 6 6 6"/></symbol>
    <symbol id="arrow-down" viewBox="0 0 24 24"><path d="M12 5v14m-6-6 6 6 6-6"/></symbol>
    <symbol id="plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="close" viewBox="0 0 24 24"><path d="m6 6 12 12M6 18 18 6"/></symbol>
    <symbol id="menu" viewBox="0 0 24 24"><path d="M4 8h16M4 16h16"/></symbol>
    <symbol id="search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></symbol>
    <symbol id="people" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/><circle cx="9" cy="7" r="4"/></symbol>
    <symbol id="gallery-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></symbol>
    <symbol id="grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
    <symbol id="mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></symbol>
  </defs></svg>`;

  function roleFor(person, committee) {
    return person.id === 'villacrusis' && committee?.id === 'chear' ? 'Facilitating Officer' : person.role;
  }

  function personCard(person, committee) {
    const role = roleFor(person, committee);
    return `<button class="person-card" data-person="${person.id}" data-context="${committee?.id || 'leadership'}" aria-label="View ${escape(person.name)}, ${escape(role)}"><span class="person-image"><img src="${person.photo}" width="600" height="750" alt="${escape(person.name)}" loading="lazy"><span class="person-open">${icon('arrow-up-right')}</span></span><span class="person-info"><strong>${escape(person.name)}</strong><small>${escape(role)}</small></span></button>`;
  }

  $('[data-leaders]').innerHTML = content.people.filter(person => person.group === 'leadership').map(person => personCard(person)).join('');

  const carousel = $('[data-carousel]');
  const stage = $('[data-stage]', carousel);
  let slideIndex = 0;
  stage.innerHTML = content.slides.map((slide, index) => `<div class="photo-slide${index === 0 ? ' is-current' : ''}" data-slide="${index}" role="group" aria-roledescription="slide" aria-label="${index + 1} of ${content.slides.length}: ${escape(slide.label)}" ${index ? 'inert aria-hidden="true"' : ''}>${slide.ids.map(id => {
    const person = people.get(id);
    return `<a class="slide-person" href="${conceptB ? '#leadership' : '#committees'}" data-person="${id}" data-context="${person.group}" aria-label="View ${escape(person.name)}"><img src="${person.photo}" width="600" height="750" alt="${escape(person.name)}, ${escape(person.role)}" ${index ? 'loading="lazy"' : id === slide.feature ? 'fetchpriority="high"' : ''}><span>${escape(id === 'balboa' ? 'Balboa' : person.name.split(',')[0])}<br>${escape(person.role)}</span></a>`;
  }).join('')}</div>`).join('');
  $('[data-dots]', carousel).innerHTML = content.slides.map((slide, index) => `<button data-go-slide="${index}" aria-label="Show slide ${index + 1}: ${escape(slide.label)}" aria-pressed="${index === 0}"></button>`).join('');

  function showSlide(next) {
    slideIndex = (next + content.slides.length) % content.slides.length;
    const slide = content.slides[slideIndex];
    $$('[data-slide]', carousel).forEach((element, index) => {
      const current = index === slideIndex;
      element.classList.toggle('is-current', current);
      element.inert = !current;
      element.setAttribute('aria-hidden', String(!current));
    });
    $$('[data-go-slide]', carousel).forEach((element, index) => element.setAttribute('aria-pressed', String(index === slideIndex)));
    $('[data-slide-label]', carousel).textContent = slide.label;
    $('[data-slide-caption]', carousel).textContent = slide.caption;
    $('[data-counter]', carousel).textContent = `${String(slideIndex + 1).padStart(2, '0')} / 04`;
  }
  showSlide(0);
  $('[data-prev]', carousel).addEventListener('click', () => showSlide(slideIndex - 1));
  $('[data-next]', carousel).addEventListener('click', () => showSlide(slideIndex + 1));
  $('[data-dots]', carousel).addEventListener('click', event => {
    const button = event.target.closest('[data-go-slide]');
    if (button) { showSlide(Number(button.dataset.goSlide)); }
  });
  carousel.addEventListener('keydown', event => {
    if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
      event.preventDefault();
      showSlide(slideIndex + (event.key === 'ArrowRight' ? 1 : -1));
    } else if (event.key === 'Home' || event.key === 'End') {
      event.preventDefault();
      showSlide(event.key === 'Home' ? 0 : content.slides.length - 1);
    }
  });
  let touchStart;
  stage.addEventListener('touchstart', event => {
    touchStart = {x:event.changedTouches[0].clientX, y:event.changedTouches[0].clientY};
  }, {passive:true});
  stage.addEventListener('touchend', event => {
    if (!touchStart) { return; }
    const x = event.changedTouches[0].clientX - touchStart.x;
    const y = event.changedTouches[0].clientY - touchStart.y;
    if (Math.abs(x) > 45 && Math.abs(x) > Math.abs(y) * 1.4) { showSlide(slideIndex + (x < 0 ? 1 : -1)); }
    touchStart = null;
  }, {passive:true});

  const explorer = $('[data-committee-explorer]');
  let committeeIndex = 0;
  $('[data-committee-buttons]', explorer).innerHTML = content.committees.map((committee, index) => `<button data-committee="${index}" aria-pressed="${index === 0}" aria-controls="committee-roster"><img src="public/assets/logos/${committee.logo}" alt="" width="30" height="30">${committee.abbr}</button>`).join('');
  $('[data-roster]', explorer).id = 'committee-roster';

  function renderRoster() {
    const committee = content.committees[committeeIndex];
    const query = $('[data-roster-search]', explorer).value.trim().toLocaleLowerCase();
    const roster = [committee.head, ...committee.members].map(id => people.get(id));
    const filtered = roster.filter(person => `${person.name} ${roleFor(person, committee)}`.toLocaleLowerCase().includes(query));
    $('[data-roster]', explorer).innerHTML = filtered.map(person => personCard(person, committee)).join('');
    $('[data-search-status]', explorer).textContent = filtered.length ? `${filtered.length} of ${roster.length} people · ${committee.abbr}` : 'No matching people. Clear the search to see the full committee.';
    checkImages();
  }
  function showCommittee(index) {
    committeeIndex = index;
    const committee = content.committees[index];
    $('[data-roster-search]', explorer).value = '';
    $$('[data-committee]', explorer).forEach((button, i) => button.setAttribute('aria-pressed', String(index === i)));
    $('[data-committee-info]', explorer).innerHTML = `<div class="committee-profile"><div><h3>${escape(committee.name)}</h3><p>${escape(committee.blurb)}</p></div><button class="underline-link" data-request="${committee.id}">${escape(committee.request)} ${icon('arrow-up-right')}</button></div>`;
    renderRoster();
  }
  $('[data-committee-buttons]', explorer).addEventListener('click', event => {
    const button = event.target.closest('[data-committee]');
    if (button) { showCommittee(Number(button.dataset.committee)); }
  });
  $('[data-roster-search]', explorer).addEventListener('input', renderRoster);
  showCommittee(0);

  $('[data-request-list]').innerHTML = content.committees.map(committee => `<button class="request-row" data-request="${committee.id}"><span><strong>${escape(committee.request)}</strong><small>${committee.abbr} · ${escape(committee.blurb)}</small></span>${icon('arrow-up-right')}</button>`).join('');
  $('[data-directory]').innerHTML = content.directory.map(entry => `<button class="seal-item" data-directory-item="${entry.abbr}"><img src="public/assets/logos/${entry.logo}" width="80" height="80" alt="${entry.abbr} official seal" loading="lazy"><span>${entry.abbr}</span><small>Provisional</small></button>`).join('');
  const sealButton = document.createElement('button');
  sealButton.className = 'underline-link seal-tour-button';
  sealButton.dataset.sealTour = '';
  sealButton.innerHTML = `Browse all 11 official seals ${icon('arrow-right')}`;
  $('[data-directory]').after(sealButton);

  const dialog = $('#detail-dialog');
  let returnFocus;
  let sealIndex = 0;
  const seals = [{abbr:'CHS Student Council',logo:'chs-sc-logo-128.png'}, ...content.committees, ...content.directory];
  function openDialog(html) {
    if (!dialog.open) { returnFocus = document.activeElement; }
    $('[data-dialog-content]', dialog).innerHTML = html;
    if (!dialog.open) { dialog.showModal(); }
    $('.dialog-close', dialog).focus();
    checkImages();
  }
  $('.dialog-close', dialog).addEventListener('click', () => dialog.close());
  dialog.addEventListener('keydown', event => {
    if (event.key !== 'Tab') { return; }
    const controls = $$('button:not([disabled]),a[href],input:not([disabled]),textarea:not([disabled]),select:not([disabled]),[tabindex="0"]', dialog)
      .filter(element => element.getClientRects().length > 0);
    const first = controls[0];
    const last = controls[controls.length - 1];
    if (event.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
      event.preventDefault();
      last?.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first?.focus();
    }
  });
  dialog.addEventListener('click', event => {
    if (event.target !== dialog) { return; }
    const rect = dialog.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) { dialog.close(); }
  });
  dialog.addEventListener('close', () => { if (returnFocus?.isConnected) { returnFocus.focus({preventScroll:true}); } });

  function showPerson(id, context) {
    const person = people.get(id);
    if (!person) { return; }
    const committee = content.committees.find(entry => entry.id === context);
    const role = roleFor(person, committee);
    const secondary = id === 'villacrusis' ? '<p class="small-note">Also serves as '+(context === 'chear' ? 'VP Internal Affairs in the council leadership.' : 'Facilitating Officer for CHEAR.')+'</p>' : '';
    openDialog(`<div class="dialog-layout"><img class="dialog-portrait" src="${person.photo}" alt="${escape(person.name)}"><div class="dialog-copy"><p class="eyebrow">${escape(committee?.abbr || 'Council leadership')}</p><h2 id="dialog-title">${escape(person.name)}</h2><p><strong>${escape(role)}</strong></p>${secondary}<p>College of Health Sciences Student Council<br>BatStateU, Nasugbu</p><button class="solid-button" data-contact="${escape(person.name + ' — ' + role)}">Contact via council ${icon('mail')}</button><p class="small-note">Public contact is routed through the council. No personal email address is exposed.</p></div></div>`);
  }

  function showRequest(id) {
    const committee = content.committees.find(entry => entry.id === id);
    if (!committee) { return; }
    const path = `/request/${committee.id}`;
    openDialog(`<div class="dialog-full"><p class="eyebrow">Request pathway / ${committee.abbr}</p><h2 id="dialog-title">${escape(committee.request)}</h2><p><strong>${escape(committee.name)}</strong></p><p>${escape(committee.blurb)}</p><div class="notice">Design preview only. Nothing is submitted here. The existing public request URL redirects into UIM’s authenticated member request workflow. Sign-in and application access are required.</div><code class="destination-path">${path}</code><div class="dialog-actions"><a class="solid-button" href="${appOrigin}${path}" target="_blank" rel="noopener">Open existing application ${icon('arrow-up-right')}</a><button class="underline-link" data-contact="${committee.abbr} — ${escape(committee.request)}">Ask the council ${icon('mail')}</button></div><p class="small-note">Destination: your local Laravel application at ${appOrigin}. It must be running separately. This is not a submission or a tracking-status result.</p></div>`);
  }

  function showContact(to) {
    openDialog(`<div class="dialog-full"><p class="eyebrow">Council correspondence</p><h2 id="dialog-title">Start a conversation.</h2><p>For: <strong>${escape(to)}</strong></p><p>This prepares an email in your own email application. This prototype does not send or store your message.</p><form class="contact-form"><label>Subject<input name="subject" maxlength="180" required value="${escape('UIM enquiry — ' + to)}"></label><label>Your message<textarea name="message" maxlength="3000" required placeholder="Tell the council what you need help with."></textarea></label><button class="solid-button" type="submit">Prepare email ${icon('mail')}</button><div class="mail-preview" hidden role="status"></div></form><p class="small-note">Council address: ${escape(content.council.email)}. Please do not include passwords, private documents or sensitive personal information.</p></div>`);
    $('.contact-form', dialog).addEventListener('submit', event => {
      event.preventDefault();
      const form = event.currentTarget;
      const subject = form.elements.subject.value.trim();
      const message = form.elements.message.value.trim();
      if (!subject || !message) {
        const field = !subject ? form.elements.subject : form.elements.message;
        field.setCustomValidity('Please enter text, not only spaces.');
        field.reportValidity();
        field.addEventListener('input', () => field.setCustomValidity(''), {once:true});
        return;
      }
      const href = `mailto:${content.council.email}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(message)}`;
      const preview = $('.mail-preview', form);
      preview.hidden = false;
      preview.innerHTML = `Your email is prepared, not sent. <a href="${escape(href)}">Open your email app</a>. If no email app is configured, write to ${escape(content.council.email)} manually.`;
      $('a', preview).focus();
    });
  }

  function showSealTour(index = 0) {
    sealIndex = (index + seals.length) % seals.length;
    const seal = seals[sealIndex];
    openDialog(`<div class="dialog-full seal-tour" tabindex="0"><p class="eyebrow">Official identities / ${sealIndex + 1} of ${seals.length}</p><h2 id="dialog-title">${escape(seal.abbr)}</h2><img class="seal-tour-image" src="public/assets/logos/${seal.logo}" alt="${escape(seal.abbr)} official seal" width="240" height="240"><p>${sealIndex > 3 ? 'Provisional directory entry. Full name, officers and roster await council verification.' : sealIndex === 0 ? 'College of Health Sciences Student Council · Unified Internal Mechanism.' : escape(seal.name)}</p><div class="dialog-actions"><button class="icon-button" data-seal-prev aria-label="Previous official seal">${icon('arrow-left')}</button><button class="icon-button" data-seal-next aria-label="Next official seal">${icon('arrow-right')}</button></div><div class="all-seals">${seals.map((entry, i) => `<button data-seal-index="${i}" aria-pressed="${i === sealIndex}" aria-label="Show ${escape(entry.abbr)} seal"><img src="public/assets/logos/${entry.logo}" alt="" width="30" height="30">${escape(entry.abbr)}</button>`).join('')}</div></div>`);
  }
  dialog.addEventListener('keydown', event => {
    if (!$('.seal-tour', dialog)) { return; }
    if (['ArrowLeft','ArrowRight'].includes(event.key)) {
      event.preventDefault();
      showSealTour(sealIndex + (event.key === 'ArrowRight' ? 1 : -1));
    }
  });

  document.addEventListener('click', event => {
    const trigger = event.target.closest('button,a');
    if (!trigger) { return; }
    if (trigger.dataset.person) { event.preventDefault(); showPerson(trigger.dataset.person, trigger.dataset.context); }
    else if (trigger.dataset.request) { showRequest(trigger.dataset.request); }
    else if (trigger.dataset.contact) { showContact(trigger.dataset.contact); }
    else if (trigger.dataset.preview === 'login') {
      openDialog(`<div class="dialog-full"><p class="eyebrow">Members & administrators</p><h2 id="dialog-title">Your existing UIM sign-in.</h2><p>This public design prototype does not authenticate users or collect passwords. Members and administrators use the same existing sign-in page.</p><a class="solid-button" href="${appOrigin}/login" target="_blank" rel="noopener">Open existing sign in ${icon('arrow-up-right')}</a><p class="small-note">Local application: ${appOrigin}/login. The Laravel server must be running separately.</p></div>`);
    } else if (trigger.dataset.directoryItem) {
      const entry = content.directory.find(item => item.abbr === trigger.dataset.directoryItem);
      openDialog(`<div class="dialog-full"><img class="seal-dialog-image" src="public/assets/logos/${entry.logo}" alt="${entry.abbr} official seal"><p class="eyebrow">Provisional directory entry</p><h2 id="dialog-title">${entry.abbr}</h2><p>The abbreviation and official seal are available. The full name, committee description, officers and member photographs are not yet verified in the public content source.</p><p>No names or photographs have been invented for this entry.</p><button class="solid-button" data-contact="${entry.abbr} directory enquiry">Enquire via council ${icon('mail')}</button></div>`);
    } else if (trigger.hasAttribute('data-seal-tour')) { showSealTour(); }
    else if (trigger.hasAttribute('data-seal-prev')) { showSealTour(sealIndex - 1); }
    else if (trigger.hasAttribute('data-seal-next')) { showSealTour(sealIndex + 1); }
    else if (trigger.hasAttribute('data-seal-index')) { showSealTour(Number(trigger.dataset.sealIndex)); }
  });

  const menuToggle = $('.menu-toggle');
  if (menuToggle) {
    const menu = $('#mobile-menu');
    const closeMenu = (restore = false) => {
      menu.hidden = true;
      menuToggle.setAttribute('aria-expanded','false');
      if (restore) { menuToggle.focus(); }
    };
    menuToggle.addEventListener('click', () => {
      const open = menuToggle.getAttribute('aria-expanded') !== 'true';
      menuToggle.setAttribute('aria-expanded', String(open));
      menu.hidden = !open;
    });
    menu.addEventListener('click', event => { if (event.target.closest('a,button')) { closeMenu(); } });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !menu.hidden) { closeMenu(true); } });
    document.addEventListener('click', event => { if (!event.target.closest('.masthead') && !menu.hidden) { closeMenu(); } });
    matchMedia('(min-width:801px)').addEventListener('change', event => { if (event.matches) { closeMenu(); } });
  }

  if (conceptB) {
    $('.skip').addEventListener('click', event => {
      event.preventDefault();
      const main = $('#main');
      main.setAttribute('tabindex', '-1');
      main.focus({preventScroll:true});
      main.scrollIntoView({behavior:'instant'});
    });
    const roomIds = new Set($$('[data-room]').map(room => room.id));
    function navigateRoom(initial = false) {
      const hash = location.hash.slice(1);
      const id = roomIds.has(hash) ? hash : 'gallery';
      $$('[data-room]').forEach(room => {
        room.hidden = room.id !== id;
        room.classList.toggle('room-enter', room.id === id);
      });
      $$('[data-room-link]').forEach(link => {
        if (link.dataset.roomLink === id) { link.setAttribute('aria-current','page'); }
        else { link.removeAttribute('aria-current'); }
      });
      if (!initial) {
        window.scrollTo({top:0,behavior:'instant'});
        const heading = $(`#${id} h1, #${id} h2`);
        heading?.focus({preventScroll:true});
      }
    }
    window.addEventListener('hashchange', () => navigateRoom());
    navigateRoom(true);
  }

  // Missing photographs are labeled, never substituted with another person.
  function checkImages() {
    $$('img:not([data-error-bound])').forEach(image => {
      image.dataset.errorBound = 'true';
      image.addEventListener('error', () => {
        const placeholder = document.createElement('span');
        placeholder.className = 'image-fallback';
        placeholder.setAttribute('role','img');
        placeholder.setAttribute('aria-label', `${image.alt || 'Image'} — photograph unavailable`);
        placeholder.textContent = `${image.alt || 'Image'} — image unavailable`;
        image.replaceWith(placeholder);
      }, {once:true});
    });
  }
  checkImages();
  // Deterministic entrance-animation screenshots: ?t=0, ?t=.4, ?t=2; ?reduce=1.
  if (params.has('t')) {
    const time = Math.max(0, Number(params.get('t')) || 0) * 1000;
    document.getAnimations().forEach(animation => { animation.pause(); animation.currentTime = time; });
  }
  window.__ready = true;
})();
