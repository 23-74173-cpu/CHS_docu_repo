{{--
  Document upload modal. Variables:
    $uploadAction (string) — form action URL
    $showCommitteeSelect (bool) — admins pick the owning committee
    $committees ([id => label]) — options for the admin select
    $accept (string) — file input accept attribute
    $maxMb (int) — client-side hint; server limit in config/documents.php
--}}
<x-modal id="uploadModal" title="Upload document" wide="true">
  <form id="uploadForm" method="POST" action="{{ $uploadAction }}" enctype="multipart/form-data"
    data-confirm
    data-confirm-title="Upload document?"
    data-confirm-message="The file is stored privately and visible to the owning committee immediately."
    data-confirm-action="Upload"
    data-confirm-variant="default">
    @csrf
    @if($showCommitteeSelect)
      <div class="field">
        <label for="up-committee">Owning committee</label>
        <select id="up-committee" name="committee_key" required>
          <option value="">Select a committee</option>
          @foreach($committees as $id => $label)
            <option value="{{ $id }}" {{ old('committee_key') === $id ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
    @endif
    <div class="field">
      <label for="up-title">Title</label>
      <input id="up-title" type="text" name="title" value="{{ old('title') }}" required maxlength="160" placeholder="Q3 budget report" />
    </div>
    <div class="field">
      <label for="up-description">Description (optional)</label>
      <textarea id="up-description" name="description" maxlength="2000" placeholder="What is this file about?">{{ old('description') }}</textarea>
    </div>
    <div class="field">
      <label for="up-file">File ({{ $acceptHint }}, up to {{ $maxMb }} MB)</label>
      <div class="dropzone" id="dropzone" role="button" tabindex="0" aria-label="Choose a file or drag it here">
        <x-icon name="upload" />
        <span id="dropzoneText">Drag a file here or click to choose</span>
        <input id="up-file" type="file" name="file" accept="{{ $accept }}" required style="position:absolute;inset:0;opacity:0;cursor:pointer" />
      </div>
      <p class="muted" id="fileHint" role="status"></p>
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
.dropzone:focus-visible{outline:2px solid var(--pine);outline-offset:2px}
</style>

<script>
(function () {
  var MAX_KB = {{ (int) $maxKb }};
  var zone = document.getElementById('dropzone');
  var input = document.getElementById('up-file');
  var text = document.getElementById('dropzoneText');
  var hint = document.getElementById('fileHint');
  var submit = document.getElementById('uploadSubmit');
  if (!zone || !input) return;
  function describe() {
    if (!input.files.length) {
      text.textContent = 'Drag a file here or click to choose';
      hint.textContent = '';
      submit.disabled = false;
      return;
    }
    var f = input.files[0];
    var mb = (f.size / 1048576).toFixed(1);
    text.textContent = f.name + ' (' + mb + ' MB)';
    if (f.size > MAX_KB * 1024) {
      hint.textContent = 'Too large: the limit is ' + Math.round(MAX_KB / 1024) + ' MB.';
      hint.style.color = 'var(--danger)';
      submit.disabled = true;
    } else {
      hint.textContent = 'Ready to upload.';
      hint.style.color = '';
      submit.disabled = false;
    }
  }
  input.addEventListener('change', describe);
  ['dragenter', 'dragover'].forEach(function (ev) {
    zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('dragover'); });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('dragover'); });
  });
  zone.addEventListener('drop', function (e) {
    if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; describe(); }
  });
  zone.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
  });
})();
</script>
