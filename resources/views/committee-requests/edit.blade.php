@extends($prefix === 'admin' ? 'layouts.admin' : 'layouts.member')
@section('title', 'Edit draft '.$draft->reference())
@section('content')
@php
  $fields = match ($draft->kind) {
    'funds' => [
      'org' => ['Organization / Department', 'text', 160],
      'request_type' => ['Request type', 'select', 0],
      'amount' => ['Amount (optional)', 'number', 0],
      'description' => ['Description', 'textarea', 5000],
    ],
    'assistance' => [
      'org' => ['Organization / Department', 'text', 160],
      'assistance_type' => ['Type of assistance', 'text', 160],
      'event_date' => ['Event / date needed', 'text', 120],
      'details' => ['Details', 'textarea', 5000],
    ],
    'tracking' => [
      'document_type' => ['Document type', 'text', 120],
      'document_link' => ['Document link (https:// address)', 'url', 2048],
      'project_title' => ['Project title', 'text', 200],
      'position_category' => ['Position category', 'text', 120],
      'specified_position' => ['Specified position', 'text', 160],
      'finalization_status' => ['Document finalization status', 'text', 80],
    ],
    default => [],
  };
  $revisionValue = old('draft_revision', $draftRevision);
@endphp
<div class="cr-draft-editor stack ui-stack">
  <x-page-header title="Edit draft {{ $draft->reference() }}" subtitle="{{ $committeeName }} · {{ ucfirst($draft->kind) }}" />
  <x-ui.card title="Original request fields" subtitle="Saving keeps this request in draft. It does not submit it for review.">
    <p class="muted">The committee and request category cannot change. Existing files, requester information and consent records are preserved; attachments cannot be replaced here.</p>
    @if($errors->any())
      <div class="alert alert-danger" role="alert"><strong>Check the draft fields.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ route($prefix.'.committee-requests.draft.update', $draft) }}" class="cr-draft-edit-form" data-confirm data-confirm-title="Save draft changes?" data-confirm-record="{{ $draft->reference() }} / {{ $draft->subject }}" data-confirm-message="Only the original draft fields will change. The request stays in draft and is not submitted for review. If the result is uncertain, reopen this request before trying again." data-confirm-action="Save draft changes">
      @csrf
      @method('PUT')
      <input type="hidden" name="kind" value="{{ $draft->kind }}" />
      <input type="hidden" name="draft_revision" value="{{ is_string($revisionValue) ? $revisionValue : $draftRevision }}" />
      @foreach($fields as $key => [$label, $inputType, $max])
        @php
          $fieldValue = old($key, $draft->payload[$key] ?? '');
          $fieldValue = is_scalar($fieldValue) ? $fieldValue : '';
        @endphp
        <div class="field">
          <label for="draft-{{ $key }}">{{ $label }}</label>
          @if($inputType === 'textarea')
            <textarea id="draft-{{ $key }}" name="{{ $key }}" maxlength="{{ $max }}" rows="4" required @error($key) aria-invalid="true" aria-describedby="draft-{{ $key }}-error" @enderror>{{ $fieldValue }}</textarea>
          @elseif($inputType === 'select')
            <select id="draft-{{ $key }}" name="{{ $key }}" required @error($key) aria-invalid="true" aria-describedby="draft-{{ $key }}-error" @enderror><option value="">Select one</option>@foreach(['Fund request', 'Supporting documents'] as $option)<option value="{{ $option }}" @selected($fieldValue === $option)>{{ $option }}</option>@endforeach</select>
          @else
            <input id="draft-{{ $key }}" type="{{ $inputType }}" name="{{ $key }}" value="{{ $fieldValue }}" @if($max) maxlength="{{ $max }}" @endif @if($inputType === 'number') min="0" max="999999999.99" step="0.01" @else required @endif @error($key) aria-invalid="true" aria-describedby="draft-{{ $key }}-error" @enderror />
          @endif
          @error($key)<p class="field-error" id="draft-{{ $key }}-error" role="alert">{{ $message }}</p>@enderror
        </div>
      @endforeach
      <div class="cr-draft-edit-actions"><a class="btn btn-outline" href="{{ route($prefix.'.committee-requests.show', $draft) }}">Back without saving</a><button type="submit" class="btn btn-primary">Save draft changes</button></div>
    </form>
  </x-ui.card>
</div>
@endsection
