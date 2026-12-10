{{--
  Document upload modal. Variables:
    $uploadAction (string) — form action URL
    $showCommitteeSelect (bool) — admins pick the owning committee
    $committees ([id => label]) — options for the admin select
    $accept (string) — file input accept attribute
    $maxMb (int) — client-side hint; server limit in config/documents.php
    $showFolderSelect (bool) — admins pick a destination folder
    $currentFolder (Folder|null) — preselected folder context
    $folderOptions ([id => path]) — admin destination options
--}}
@php
  $showFolderSelect = $showFolderSelect ?? false;
  $currentFolder = $currentFolder ?? null;
  $folderOptions = $folderOptions ?? [];
@endphp
<x-modal id="uploadModal" title="Upload document" size="large" data-form-recovery-scope>
  <form id="uploadForm" method="POST" action="{{ $uploadAction }}" enctype="multipart/form-data" data-convenience-form
    data-confirm
    data-confirm-title="Upload document?"
    data-confirm-message="The file is stored privately and visible to the owning committee immediately."
    data-confirm-action="Upload"
    data-confirm-variant="default">
    @csrf
    <p class="field-hint">All fields are required unless marked optional. Upload once; if the outcome is uncertain, check Documents before trying again.</p>
    <p class="field-hint"><strong>What happens next:</strong> an authorized Project Head submits the document and selects its Committee Member reviewer. The assigned reviewer reviews it, then the Facilitating Officer makes the decision. Uploading does not approve the document or grant access.</p>
    @if(!empty($copyFrom ?? null))
      <input type="hidden" name="copy_from" value="{{ $copyFrom->id }}" />
      <p class="muted" style="margin-bottom:1rem">New draft based on rejected “{{ $copyFrom->title }}”. Upload fresh file bytes — approval is never carried to the changed file.</p>
    @endif
    @if($currentFolder)
      <p class="folder-upload-context"><x-icon name="documents" /><span>Destination: <strong>{{ $currentFolder->name }}</strong>{{ $currentFolder->isShared() ? ' · Council Shared' : '' }}</span></p>
    @endif
    @if($showCommitteeSelect)
      <div class="field">
        <label for="up-committee">Owning committee</label>
        <select id="up-committee" name="committee_key" required>
          <option value="">Select a committee</option>
          @foreach($committees as $id => $label)
            <option value="{{ $id }}">{{ $label }}</option>
          @endforeach
        </select>
      </div>
    @endif
    @if($showFolderSelect)
      <div class="field">
        <label for="up-folder">Destination folder (optional)</label>
        <select id="up-folder" name="folder_id">
          <option value="">Committee root (default)</option>
          @foreach($folderOptions as $id => $label)
            <option value="{{ $id }}" {{ (string) $currentFolder?->id === (string) $id ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
        <p class="field-hint">A folder does not grant document access; the owning committee and approval state still control who can open the file.</p>
      </div>
    @elseif($currentFolder)
      <input type="hidden" name="folder_id" value="{{ $currentFolder->id }}" />
    @endif
    <div class="field">
      <label for="up-title">Title</label>
      <input id="up-title" type="text" name="title" value="{{ !empty($copyFrom ?? null) ? $copyFrom->title : '' }}" required maxlength="160" placeholder="Q3 budget report" />
    </div>
    <div class="field">
      <label for="up-description">Description (optional)</label>
      <textarea id="up-description" name="description" maxlength="2000" placeholder="What is this file about?">{{ !empty($copyFrom ?? null) ? $copyFrom->description : '' }}</textarea>
    </div>
    <div class="field">
      <label for="up-file">File ({{ $acceptHint }}, up to {{ $maxMb }} MB)</label>
      <div class="dropzone" id="dropzone" role="button" tabindex="0" aria-label="Choose a file or drag it here" data-max-kb="{{ (int) $maxKb }}">
        <x-icon name="upload" />
        <span id="dropzoneText">Drag a file here or click to choose</span>
        <input id="up-file" type="file" name="file" accept="{{ $accept }}" required style="position:absolute;inset:0;opacity:0;cursor:pointer" />
      </div>
      <p class="muted" id="fileHint" role="status"></p>
      <div class="ui-upload-track" id="uploadTrack" hidden role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="ui-upload-fill" id="uploadFill"></div></div>
    </div>
    <div class="uim-modal-foot">
      <button type="button" class="btn btn-quiet" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn-primary" id="uploadSubmit"><x-icon name="upload" />Upload</button>
    </div>
  </form>
</x-modal>

<style>
.dropzone{position:relative;border:1px dashed var(--line);border-radius:4px;background:var(--paper-2);padding:1.5rem;display:flex;gap:.75rem;align-items:center;justify-content:center;color:var(--ink-soft);font-size:.9rem}
.dropzone.dragover{border-color:var(--pine);color:var(--pine);background:var(--card)}
.dropzone input:focus-visible + *{outline:none}
.dropzone:focus-visible,.dropzone:focus-within{outline:2px solid var(--pine);outline-offset:2px}
</style>
