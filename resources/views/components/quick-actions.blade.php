{{--
  Floating quick-action button (speed dial). Mount ONCE in app-shell (admin
  and member layouts only — never landing/login). Pages declare
  mini-actions via @push('quick-actions') with .qa-item links/buttons, each
  gated by the same @can check as the button it mirrors:

    @push('quick-actions')
      @can('upload', [\App\Models\Document::class, null])
        <a class="qa-item" href="#upload" data-qa-click="[data-open-modal='uploadModal']"><x-icon name="upload" /><span>Upload document</span></a>
      @endcan
    @endpush

  Mini-action triggers: plain href (navigates), data-qa-click="selector"
  (clicks the existing button/handler), data-qa-scroll="#target" (scrolls
  to a section), data-qa-reload (reloads the page), and data-qa-info-title /
  data-qa-info-message (shows a help toast). data-qa-show-on-tab limits an
  item to one editor tab. Never declare destructive actions.
  "Scroll to top" is appended automatically. See public/js/pages/quick-actions.js.
--}}
<aside class="qa-root" aria-label="Quick actions" data-qa-root hidden>
  <div class="qa-dial" id="qa-dial" data-qa-dial></div>
  <button type="button" class="qa-main" data-qa-main aria-label="Quick actions" title="Quick actions" aria-expanded="false" aria-controls="qa-dial">
    <span class="qa-main-icon" aria-hidden="true"><x-icon name="plus" /></span>
  </button>
</aside>
<div data-qa-source hidden>@stack('quick-actions')</div>
