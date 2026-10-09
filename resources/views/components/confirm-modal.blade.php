{{--
  Site-wide confirmation dialog. Mount ONCE per page (done in layouts/base.blade.php,
  which every admin/member/auth view extends).

  Developers never touch this file. To require confirmation, add data attributes
  to any <form> (documented in public/js/uim-confirm.js):

    <form method="POST" action="…"
      data-confirm
      data-confirm-title="Delete member?"
      data-confirm-message="This removes the account. This cannot be undone."
      data-confirm-action="Delete member"
      data-confirm-variant="danger">
--}}
<div class="uim-modal" id="uimConfirmModal" role="dialog" aria-modal="true" aria-labelledby="uimConfirmTitle" hidden>
  <div class="uim-modal-backdrop" data-close-modal></div>
  <div class="uim-modal-panel uim-modal-narrow" role="document" aria-describedby="uimConfirmMessage">
    <div class="uim-modal-head">
      <h2 class="uim-modal-title" id="uimConfirmTitle">Are you sure?</h2>
      <button type="button" class="uim-modal-x" data-close-modal aria-label="Cancel and close dialog">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>
    <div class="uim-modal-body">
      <p class="uim-confirm-message" id="uimConfirmMessage"></p>
    </div>
    <div class="uim-modal-foot">
      <button type="button" class="btn btn-quiet" id="uimConfirmCancel" data-close-modal>Cancel</button>
      <button type="button" class="btn btn-primary" id="uimConfirmGo">Confirm</button>
    </div>
  </div>
</div>
