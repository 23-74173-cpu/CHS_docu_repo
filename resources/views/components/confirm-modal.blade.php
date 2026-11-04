@props(['context' => ''])

{{--
  Site-wide confirmation dialog. Mount ONCE per page (done in layouts/base.blade.php,
  and on the public landing page).

  Developers never touch this file. To require confirmation, add data attributes
  to any <form> (documented in public/js/uim-confirm.js):

    <form method="POST" action="…"
      data-confirm
      data-confirm-title="Delete member?"
      data-confirm-message="This removes the account. This cannot be undone."
      data-confirm-action="Delete member"
      data-confirm-variant="danger">
--}}
<div
  class="uim-modal uim-confirm-modal"
  id="uimConfirmModal"
  role="dialog"
  aria-modal="true"
  aria-labelledby="uimConfirmTitle"
  aria-describedby="uimConfirmMessage"
  aria-hidden="true"
  data-context="{{ $context }}"
  data-login-url="{{ Route::has('login') ? route('login') : url('/login') }}"
  hidden>
  <div class="uim-modal-backdrop" data-close-modal></div>
  <div class="uim-modal-panel uim-modal-size-small uim-confirm-panel" role="document">
    <div class="uim-modal-head">
      <div class="uim-confirm-heading">
        <p class="ui-visually-hidden" id="uimConfirmEyebrow">Confirmation</p>
        <div class="uim-confirm-title-row">
          <span class="uim-confirm-icon" data-confirm-icon="default" aria-hidden="true"><x-icon name="info" /></span>
          <span class="uim-confirm-icon" data-confirm-icon="warning" aria-hidden="true" hidden><x-icon name="alert" /></span>
          <span class="uim-confirm-icon" data-confirm-icon="danger" aria-hidden="true" hidden><x-icon name="alert" /></span>
          <span class="uim-confirm-icon" data-confirm-icon="login" aria-hidden="true" hidden><x-icon name="lock" /></span>
          <span class="uim-confirm-icon" data-confirm-icon="logout" aria-hidden="true" hidden><x-icon name="logout" /></span>
          <span class="uim-confirm-icon" data-confirm-icon="archive" aria-hidden="true" hidden><x-icon name="archive" /></span>
          <span class="uim-confirm-icon" data-confirm-icon="restore" aria-hidden="true" hidden><x-icon name="refresh" /></span>
          <span class="uim-confirm-icon" data-confirm-icon="delete" aria-hidden="true" hidden><x-icon name="trash" /></span>
          <h2 class="uim-modal-title" id="uimConfirmTitle">Are you sure?</h2>
        </div>
      </div>
      <button type="button" class="uim-confirm-close" aria-label="Close" data-close-modal>
        <x-icon name="x" />
      </button>
    </div>
    <div class="uim-modal-body uim-modal-body-compact">
      <p class="uim-confirm-message" id="uimConfirmMessage"></p>
    </div>
    <div class="uim-modal-foot uim-confirm-foot">
      <span class="ui-visually-hidden" id="uimConfirmContext" hidden></span>
      <div class="uim-confirm-actions">
        <button type="button" class="btn btn-outline" id="uimConfirmCancel" data-close-modal>Cancel</button>
        <button type="button" class="btn btn-primary" id="uimConfirmGo">
          <span id="uimConfirmGoLabel">Confirm</span>
          <span class="uim-confirm-arrow" id="uimConfirmGoArrow" aria-hidden="true" hidden>→</span>
        </button>
      </div>
    </div>
  </div>
</div>
