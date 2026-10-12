@extends('layouts.admin')

@section('title', 'Submission workflow authorities')

@section('content')
<div class="stack">
  <x-page-header title="Submission workflow authorities" subtitle="Configure the Project Head reviewers and Facilitating Officer approvers for CFIM, CHEAR, and CADS." />

  @if(session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger" role="alert">
      <strong>Authority configuration was not saved.</strong>
      <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="notice-banner" role="note">
    <x-icon name="info" />
    <div><strong>Eligibility is assignment-specific.</strong><p>Only active Member accounts with the matching active committee position can be configured. Authority changes are audited and apply to future workflow actions.</p></div>
  </div>

  @foreach($committees as $committee)
    @php
      $reviewAuthorityIds = $committee['reviewAuthorities']->pluck('user_id')->all();
      $approvalAuthorityIds = $committee['approvalAuthorities']->pluck('user_id')->all();
    @endphp
    <section class="card" aria-labelledby="workflow-{{ $committee['key'] }}-title">
      <div class="card-header">
        <div><span class="section-kicker">{{ $committee['abbr'] }}</span><h2 id="workflow-{{ $committee['key'] }}-title">{{ $committee['name'] }}</h2></div>
        <span class="document-status">{{ $committee['configured'] ? 'Ready for new submissions' : 'Configuration incomplete' }}</span>
      </div>

      <div class="stats-grid">
        <div><span class="muted">Submitted</span><strong>{{ $committee['pending']['submitted'] }}</strong></div>
        <div><span class="muted">In review</span><strong>{{ $committee['pending']['review'] }}</strong></div>
        <div><span class="muted">Awaiting approval</span><strong>{{ $committee['pending']['approval'] }}</strong></div>
      </div>

      <form method="POST" action="{{ route('admin.committee-workflow-authorities.update') }}" class="stack">
        @csrf @method('PUT')
        <input type="hidden" name="committee_key" value="{{ $committee['key'] }}" />
        <div class="filter-grid filter-grid-2">
          <div class="field">
            <label for="reviewers-{{ $committee['key'] }}">Project Head reviewers</label>
            <select id="reviewers-{{ $committee['key'] }}" name="reviewer_ids[]" multiple size="{{ min(6, max(3, $committee['reviewers']->count())) }}" aria-describedby="reviewers-help-{{ $committee['key'] }}">
              @foreach($committee['reviewers'] as $user)
                <option value="{{ $user->id }}" @selected(in_array($user->id, $reviewAuthorityIds, true))>{{ $user->name }} · Project Head</option>
              @endforeach
            </select>
            <span class="muted" id="reviewers-help-{{ $committee['key'] }}">Select one or more active Project Head Members.</span>
          </div>
          <div class="field">
            <label for="approvers-{{ $committee['key'] }}">Facilitating Officer approvers</label>
            <select id="approvers-{{ $committee['key'] }}" name="approver_ids[]" multiple size="{{ min(6, max(3, $committee['approvers']->count())) }}" aria-describedby="approvers-help-{{ $committee['key'] }}">
              @foreach($committee['approvers'] as $user)
                <option value="{{ $user->id }}" @selected(in_array($user->id, $approvalAuthorityIds, true))>{{ $user->name }} · Facilitating Officer</option>
              @endforeach
            </select>
            <span class="muted" id="approvers-help-{{ $committee['key'] }}">Select one or more active Facilitating Officer Members.</span>
          </div>
        </div>
        <div class="uim-modal-foot"><button class="btn btn-primary" type="submit">Save {{ $committee['abbr'] }} authorities</button></div>
      </form>
    </section>
  @endforeach
</div>
@endsection
