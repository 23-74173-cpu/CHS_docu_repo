@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')

@section('title', $committeeAbbr.' request')

@section('content')
<div class="stack committee-request-form ui-stack">
  <x-page-header title="{{ $committeeAbbr }} request" subtitle="{{ $committeeName }}. Save this internal draft for an authorized Project Head to submit." />
  @if($isDemo)
    <div class="alert alert-warning" role="status"><strong>DEMO / UNVERIFIED committee slot.</strong> This committee key, roster, and authority are synthetic UAT fixtures. Do not treat submissions or decisions as real council records.</div>
  @endif
  <p class="muted">What happens next: a Project Head submits the draft and assigns an active Committee Member reviewer. The assigned member reviews it, then a configured Facilitating Officer makes the final decision. Approved requests still need separate completion.</p>

  @if($errors->any())
    <div class="alert alert-danger" role="alert">
      <strong>Nothing was saved.</strong> Check the highlighted fields.
      <ul>
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
      </ul>
    </div>
  @endif

  <div class="card">
    <form method="POST" action="{{ route('member.committee-requests.store', $committee) }}" enctype="multipart/form-data" data-convenience-form data-confirm data-confirm-title="Save request draft?" data-confirm-message="This stores a draft for an authorized Project Head to submit. The request will not enter Committee Member review yet. Save once; if you are unsure whether it was saved, check Committee Requests before saving again." data-confirm-action="Save draft" data-confirm-pending="Saving…">
      @csrf
      <p class="field-hint">All editable fields are required unless marked optional. Describe the purpose and what is needed; for example, “Assistance with venue setup for the council meeting.”</p>
      <input type="hidden" name="kind" value="{{ $kind }}" />
      <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}" />

      <div class="field"><label for="requesting-officer">Requesting officer</label><input id="requesting-officer" type="text" value="{{ auth()->user()->name }}" readonly /></div>
      <div class="field"><label for="consent">Data privacy consent</label><label style="display:flex;gap:.5rem;align-items:flex-start;font-weight:400"><input id="consent" type="checkbox" name="consent" value="1" required @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror /> I consent to CHS Student Council processing this request for committee operations.</label>@error('consent')<p class="field-error" id="consent-error" role="alert">{{ $message }}</p>@enderror</div>

      @if($kind === 'funds')
        <div class="field"><label for="org">Organization/Department</label><input id="org" type="text" name="org" value="{{ old('org') }}" required maxlength="160" @error('org') aria-invalid="true" aria-describedby="org-error" @enderror />@error('org')<p class="field-error" id="org-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="request-type">Request type</label><select id="request-type" name="request_type" required @error('request_type') aria-invalid="true" aria-describedby="request-type-error" @enderror><option value="">Select one</option><option {{ old('request_type') === 'Fund request' ? 'selected' : '' }}>Fund request</option><option {{ old('request_type') === 'Supporting documents' ? 'selected' : '' }}>Supporting documents</option></select>@error('request_type')<p class="field-error" id="request-type-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="amount">Amount (optional)</label><input id="amount" name="amount" type="number" inputmode="decimal" min="0" step="0.01" value="{{ old('amount') }}" @error('amount') aria-invalid="true" aria-describedby="amount-error" @enderror />@error('amount')<p class="field-error" id="amount-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="description">Description</label><textarea id="description" name="description" required maxlength="5000" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>@error('description')<p class="field-error" id="description-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="attachment">Supporting document (optional) — up to 10 MB</label><p id="attachment-help" class="field-hint">Choose one PDF, Word, Excel, PowerPoint, PNG or JPEG file. The server checks the file type and size.</p><input id="attachment" name="attachment" type="file" data-file-summary accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg" @if(!$errors->has('attachment')) aria-describedby="attachment-help" @endif @error('attachment') aria-invalid="true" aria-describedby="attachment-error" @enderror />@error('attachment')<p class="field-error" id="attachment-error" role="alert">{{ $message }}</p>@enderror</div>
      @elseif($kind === 'assistance')
        <div class="field"><label for="org">Organization/Department</label><input id="org" type="text" name="org" value="{{ old('org') }}" required maxlength="160" @error('org') aria-invalid="true" aria-describedby="org-error" @enderror />@error('org')<p class="field-error" id="org-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="assistance-type">Type of assistance</label><input id="assistance-type" type="text" name="assistance_type" value="{{ old('assistance_type') }}" required maxlength="160" @error('assistance_type') aria-invalid="true" aria-describedby="assistance-type-error" @enderror />@error('assistance_type')<p class="field-error" id="assistance-type-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="event-date">Event/date needed (for example, 25 November 2026)</label><input id="event-date" type="text" name="event_date" value="{{ old('event_date') }}" required maxlength="120" @error('event_date') aria-invalid="true" aria-describedby="event-date-error" @enderror />@error('event_date')<p class="field-error" id="event-date-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="details">Details</label><textarea id="details" name="details" required maxlength="5000" @error('details') aria-invalid="true" aria-describedby="details-error" @enderror>{{ old('details') }}</textarea>@error('details')<p class="field-error" id="details-error" role="alert">{{ $message }}</p>@enderror</div>
      @else
        <div class="field"><label for="document-type">Document type</label><input id="document-type" type="text" name="document_type" value="{{ old('document_type') }}" required maxlength="120" @error('document_type') aria-invalid="true" aria-describedby="document-type-error" @enderror />@error('document_type')<p class="field-error" id="document-type-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="document-link">Document link (full https:// address)</label><input id="document-link" name="document_link" type="url" inputmode="url" value="{{ old('document_link') }}" required maxlength="2048" @error('document_link') aria-invalid="true" aria-describedby="document-link-error" @enderror />@error('document_link')<p class="field-error" id="document-link-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="project-title">Project title</label><input id="project-title" type="text" name="project_title" value="{{ old('project_title') }}" required maxlength="200" @error('project_title') aria-invalid="true" aria-describedby="project-title-error" @enderror />@error('project_title')<p class="field-error" id="project-title-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="position-category">Position category</label><input id="position-category" type="text" name="position_category" value="{{ old('position_category') }}" required maxlength="120" @error('position_category') aria-invalid="true" aria-describedby="position-category-error" @enderror />@error('position_category')<p class="field-error" id="position-category-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="specified-position">Specified position</label><input id="specified-position" type="text" name="specified_position" value="{{ old('specified_position') }}" required maxlength="160" @error('specified_position') aria-invalid="true" aria-describedby="specified-position-error" @enderror />@error('specified_position')<p class="field-error" id="specified-position-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="finalization-status">Document finalization status</label><input id="finalization-status" type="text" name="finalization_status" value="{{ old('finalization_status') }}" required maxlength="80" @error('finalization_status') aria-invalid="true" aria-describedby="finalization-status-error" @enderror />@error('finalization_status')<p class="field-error" id="finalization-status-error" role="alert">{{ $message }}</p>@enderror</div>
      @endif

      <div class="uim-modal-foot"><a class="btn btn-quiet" href="{{ route('member.committee-requests') }}">Cancel</a><button type="submit" class="btn btn-primary">Save request draft</button></div>
    </form>
  </div>
</div>
@endsection
