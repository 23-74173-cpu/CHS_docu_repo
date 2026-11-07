<x-modal id="folderInfoModal" size="large" panel-class="folder-info-modal-panel" body-class="folder-info-modal-body" labelled-by="folderInfoModal-title">
  <div class="folder-info-modal" data-folder-info-modal>
    <header class="folder-info-modal-head">
      <div class="folder-info-modal-icon" aria-hidden="true"><x-icon name="folder" /></div>
      <div class="folder-info-modal-titles">
        <h2 id="folderInfoModal-title" data-folder-info-name>Folder information</h2>
        <p data-folder-info-path>Loading folder path…</p>
      </div>
      <button type="button" class="uim-modal-close" data-close-modal aria-label="Close folder information"><x-icon name="x" /></button>
    </header>
    <div class="folder-info-modal-content">
      <section class="folder-info-section" aria-labelledby="folder-info-details-title">
        <h3 id="folder-info-details-title"><x-icon name="layers" />Details</h3>
        <dl class="document-detail-grid" data-folder-info-details></dl>
      </section>
      <section class="folder-info-section" aria-labelledby="folder-info-activity-title">
        <div class="folder-info-section-head">
          <h3 id="folder-info-activity-title"><x-icon name="history" />Recent activity</h3>
          <button type="button" class="btn btn-small btn-quiet" data-folder-info-retry hidden>Retry</button>
        </div>
        <div data-folder-info-activity role="status"><p class="muted">Loading activity…</p></div>
      </section>
      <section class="folder-info-section" aria-labelledby="folder-info-actions-title">
        <h3 id="folder-info-actions-title"><x-icon name="sliders-horizontal" />Actions</h3>
        <div class="folder-info-actions" data-folder-info-actions></div>
        <p class="muted" role="status" data-folder-info-copy-status></p>
        <form method="POST" data-folder-info-delete hidden
          data-confirm data-confirm-review="fields" data-confirm-risk="high" data-confirm-title="Delete folder permanently?"
          data-confirm-message="Delete this folder permanently. It must have no child folders or documents, including archived documents. This cannot be undone."
          data-confirm-action="Delete folder" data-confirm-variant="danger">
          <fieldset disabled>
            @csrf @method('DELETE')
            <x-actor-password />
            <button type="submit" class="btn btn-danger">Delete folder</button>
          </fieldset>
        </form>
      </section>
    </div>
  </div>
</x-modal>
