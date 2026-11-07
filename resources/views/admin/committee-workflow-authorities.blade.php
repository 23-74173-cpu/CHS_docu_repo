@extends('layouts.admin')

@section('title', 'Submission workflow authorities')

@section('content')
<div class="stack ui-stack">
  <x-page-header title="Submission workflow authorities" subtitle="Readiness and authority configuration for every operational committee. DEMO / UNVERIFIED slots are synthetic UAT mappings, not official council identities." />

  @if(session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger" role="alert">
      <strong>Authority configuration was not saved.</strong>
      <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <x-ui.card kicker="Notice" title="Eligibility is assignment-specific" subtitle="Only active Member accounts with the matching active committee position can be configured. Authority changes are audited and apply to future workflow actions." />

  @foreach($committees as $committee)
    @php
      $reviewAuthorityIds = $committee['reviewAuthorities']->pluck('user_id')->all();
      $approvalAuthorityIds = $committee['approvalAuthorities']->pluck('user_id')->all();
    @endphp
    <x-ui.card :kicker="$committee['abbr']" :title="$committee['name']">
      <x-slot:actions>
        @if($committee['demo'])<span class="document-status">DEMO / UNVERIFIED · slot {{ str_pad((string) $committee['slot'], 2, '0', STR_PAD_LEFT) }}</span>@endif
        <span class="document-status">{{ $committee['submissionEnabled'] ? 'Accepting submissions' : 'Submissions blocked' }}</span>
        <span class="document-status">{{ $committee['configured'] ? 'Workflow ready' : 'Configuration incomplete' }}</span>
      </x-slot:actions>

      <x-ui.stat-grid :label="$committee['abbr'].' workflow counts'">
        <x-ui.stat-card :value="$committee['rosterCount']" label="Roster" icon="members" description="Roster count reported for this committee." />
        <x-ui.stat-card :value="$committee['reviewAuthorities']->count().' / '.$committee['reviewers']->count()" label="Project Head submitters" icon="profile" description="Configured Project Head submitters / eligible Project Heads. Eligibility alone does not configure an authority." />
        <x-ui.stat-card :value="$committee['approvalAuthorities']->count().' / '.$committee['approvers']->count()" label="Approvers" icon="check" description="Configured Facilitating Officer approval authorities / eligible approvers. Eligibility alone does not configure an authority." />
        <x-ui.stat-card :value="$committee['pending']['draft']" label="Awaiting Project Head" icon="inbox" description="Internal request drafts waiting for authorized Project Head submission." />
        <x-ui.stat-card :value="$committee['pending']['committee_review']" label="Committee Member review" icon="documents" description="Internal requests assigned to a Committee Member reviewer." />
        <x-ui.stat-card :value="$committee['pending']['submitted'] + $committee['pending']['review']" label="Legacy review" icon="clock" description="Existing submissions retain their recorded Project Head review workflow." />
        <x-ui.stat-card :value="$committee['pending']['approval']" label="Awaiting FO decision" icon="timer" description="Pending requests assigned for Facilitating Officer decision." />
      </x-ui.stat-grid>

      @if($committee['directoryId'])
        <p class="muted">Public directory mapping: <span class="cr-token">{{ $committee['directoryId'] }}</span> (presentation only; the public card stays provisional).</p>
      @endif

      <form method="POST" action="{{ route('admin.committee-workflow-authorities.update') }}" class="stack" data-confirm data-confirm-review="authorities" data-confirm-record="{{ $committee['abbr'] }}" data-confirm-pending="Saving authorities…">
        @csrf @method('PUT')
        <input type="hidden" name="committee_key" value="{{ $committee['key'] }}" />
        <div class="filter-grid filter-grid-2">
          <div class="field">
            <label for="reviewers-{{ $committee['key'] }}">Authorized Project Head submitters</label>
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
        <x-actor-password :required="false" />
        <x-ui.toolbar label="Save {{ $committee['abbr'] }} authorities">
          <button class="btn btn-primary" type="submit" @disabled($committee['reviewers']->isEmpty() || $committee['approvers']->isEmpty())>Save {{ $committee['abbr'] }} authorities</button>
        </x-ui.toolbar>
      </form>
    </x-ui.card>
  @endforeach
</div>
@endsection
