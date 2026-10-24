@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')

@section('title', $committeeAbbr.' request')

@section('content')
<div class="stack committee-request-form ui-stack">
  <x-page-header title="{{ $committeeAbbr }} request" subtitle="{{ $committeeName }}. Your submission is stored in the member workspace and routed to the {{ $committeeAbbr }} committee." />
  @if($isDemo)
    <div class="alert alert-warning" role="status"><strong>DEMO / UNVERIFIED committee slot.</strong> This committee key, roster, and authority are synthetic UAT fixtures. Do not treat submissions or decisions as real council records.</div>
  @endif
  <p class="muted">What happens next: a configured Project Head reviews your submission, then a configured Facilitating Officer makes the final decision. You can follow the stage and any updates in Committee Requests.</p>

  @if($errors->any())
    <div class="alert alert-danger" role="alert">
      <strong>Check the form.</strong>
      <ul>
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
      </ul>
    </div>
  @endif

  <div class="card">
    <form method="POST" action="{{ route('member.committee-requests.store', $committee) }}" enctype="multipart/form-data" data-confirm data-confirm-title="Submit request?" data-confirm-message="The request will be stored and routed to {{ $committeeAbbr }}." data-confirm-action="Submit request">
      @csrf
      <input type="hidden" name="kind" value="{{ $kind }}" />
      <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}" />

      <div class="field"><label for="requesting-officer">Requesting officer</label><input id="requesting-officer" type="text" value="{{ auth()->user()->name }}" readonly /></div>
      <div class="field"><label for="consent">Data privacy consent</label><label style="display:flex;gap:.5rem;align-items:flex-start;font-weight:400"><input id="consent" type="checkbox" name="consent" value="1" required /> I consent to CHS Student Council processing this request for committee operations.</label></div>

      @if($kind === 'funds')
        <div class="field"><label for="org">Organization/Department</label><input id="org" type="text" name="org" value="{{ old('org') }}" required maxlength="160" /></div>
        <div class="field"><label for="request-type">Request type</label><select id="request-type" name="request_type" required><option value="">Select one</option><option {{ old('request_type') === 'Fund request' ? 'selected' : '' }}>Fund request</option><option {{ old('request_type') === 'Supporting documents' ? 'selected' : '' }}>Supporting documents</option></select></div>
        <div class="field"><label for="amount">Amount (optional)</label><input id="amount" name="amount" type="number" min="0" step="0.01" value="{{ old('amount') }}" /></div>
        <div class="field"><label for="description">Description</label><textarea id="description" name="description" required maxlength="5000">{{ old('description') }}</textarea></div>
        <div class="field"><label for="attachment">Supporting document (optional)</label><input id="attachment" name="attachment" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg" /></div>
      @elseif($kind === 'assistance')
        <div class="field"><label for="org">Organization/Department</label><input id="org" type="text" name="org" value="{{ old('org') }}" required maxlength="160" /></div>
        <div class="field"><label for="assistance-type">Type of assistance</label><input id="assistance-type" type="text" name="assistance_type" value="{{ old('assistance_type') }}" required maxlength="160" /></div>
        <div class="field"><label for="event-date">Event/date needed</label><input id="event-date" type="text" name="event_date" value="{{ old('event_date') }}" required maxlength="120" /></div>
        <div class="field"><label for="details">Details</label><textarea id="details" name="details" required maxlength="5000">{{ old('details') }}</textarea></div>
      @else
        <div class="field"><label for="document-type">Document type</label><input id="document-type" type="text" name="document_type" value="{{ old('document_type') }}" required maxlength="120" /></div>
        <div class="field"><label for="document-link">Document link</label><input id="document-link" name="document_link" type="url" value="{{ old('document_link') }}" required maxlength="2048" /></div>
        <div class="field"><label for="project-title">Project title</label><input id="project-title" type="text" name="project_title" value="{{ old('project_title') }}" required maxlength="200" /></div>
        <div class="field"><label for="position-category">Position category</label><input id="position-category" type="text" name="position_category" value="{{ old('position_category') }}" required maxlength="120" /></div>
        <div class="field"><label for="specified-position">Specified position</label><input id="specified-position" type="text" name="specified_position" value="{{ old('specified_position') }}" required maxlength="160" /></div>
        <div class="field"><label for="finalization-status">Document finalization status</label><input id="finalization-status" type="text" name="finalization_status" value="{{ old('finalization_status') }}" required maxlength="80" /></div>
      @endif

      <div class="uim-modal-foot"><a class="btn btn-quiet" href="{{ route('member.committee-requests') }}">Cancel</a><button type="submit" class="btn btn-primary">Submit request</button></div>
    </form>
  </div>
</div>
@endsection
