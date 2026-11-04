@extends('layouts.member')

@section('title', 'Member dashboard')

@section('content')
<div class="ui-stack member-dashboard">
<x-page-header title="Dashboard" subtitle="A clear view of your committee's documents, requests, and people." />

@if(!$assigned)
  <x-ui.card>
    <div class="notice-banner" role="status" style="margin:0">
      <x-icon name="info" />
      <div>
        <strong>Waiting for committee assignment</strong>
        <p>Your account is still waiting for an administrator to assign you to a committee. Documents unlock after that. Questions? Contact <a href="mailto:{{ $councilEmail }}">{{ $councilEmail }}</a>.</p>
      </div>
    </div>
  </x-ui.card>
@endif

<x-ui.card data-dashboard-identity>
  <x-slot:actions>
    <a class="btn btn-outline" href="{{ route('member.profile') }}"><x-icon name="profile" />Profile settings</a>
  </x-slot:actions>
  <div class="profile-hero">
    <x-avatar :user="$member" size="md" />
    <div style="min-width:0">
      <h2>{{ $member->name }}</h2>
      <p class="member-card-email">{{ $member->email }}</p>
      <p style="margin:0;display:flex;gap:.5rem;flex-wrap:wrap">
        <x-ui.badge tone="muted">{{ $activePosition ?? 'Member' }}</x-ui.badge>
        @if($committee)
          <x-ui.badge>{{ $committee['abbr'] ?? '' }} · {{ $committee['name'] ?? $activeCommitteeKey }}</x-ui.badge>
        @else
          <x-ui.badge tone="muted">Unassigned</x-ui.badge>
        @endif
      </p>
      @if($member->google_id)
        <p class="muted" style="margin:.5rem 0 0;font-size:.8rem">Signed in with Google</p>
      @endif
    </div>
  </div>
</x-ui.card>

@if($assigned)
  <x-ui.card title="Current responsibilities">
    <x-slot:actions>
      <a class="muted" href="{{ route('member.committee-requests', ['status' => 'pending']) }}">View requests</a>
    </x-slot:actions>
    @if($attentionRequests->count())
      <ul class="dashboard-queue">
        @foreach($attentionRequests as $request)
          @php
            $requestModalId = 'committee-request-member-'.$request->id;
          @endphp
          <li><div><button type="button" class="cr-card-title" data-open-modal="{{ $requestModalId }}" aria-haspopup="dialog"><strong>{{ $request->subject }}</strong></button><span class="muted">{{ $request->assigned_to === auth()->id() ? 'Assigned to you' : ($request->isOverdue() ? 'Overdue' : 'Committee queue') }} · {{ $request->updated_at->diffForHumans() }}</span></div>@if($request->isOverdue())<span class="pill pill-danger">Overdue</span>@elseif($request->due_at)<span class="muted">Due {{ $request->due_at->timezone(config('app.timezone'))->format('M j') }}</span>@endif</li>
        @endforeach
      </ul>
      @foreach($attentionRequests as $request)
        @php
          $req = $request;
          $modalId = 'committee-request-member-'.$req->id;
          $abbr = \App\Services\CommitteeRegistry::abbr($req->committee_key);
          $statusLabel = $req->isPending() ? $req->stageLabel() : ($req->completed_at ? 'Completed' : ucfirst($req->status));
          $prefix = 'member';
        @endphp
        @include('committee-requests._details')
      @endforeach
    @else
      <x-ui.empty-state icon="inbox" title="No requests need your attention right now." description="Requests assigned to you or your committee appear here." size="sm" />
    @endif
  </x-ui.card>

  <x-ui.stat-grid label="Committee at a glance">
    <x-ui.stat-card :href="route('member.documents', ['tab' => 'owned'])" :value="$ownedCount" label="Committee documents" icon="file" description="Documents owned by your active committee that your account can currently see." />
    <x-ui.stat-card :href="route('member.documents', ['tab' => 'shared'])" :value="$sharedCount" label="Shared with us" icon="share" description="Visible documents from other committees with an active share to your active committee." />
    <x-ui.stat-card :href="route('member.documents', ['tab' => 'owned'])" :value="$myUploads" label="My uploads" icon="upload" description="Documents you uploaded to your active committee that remain visible to you." />
    <x-ui.stat-card :href="route('member.committee-requests', ['status' => 'pending'])" :value="$pendingAssignedCount" label="Assigned to me" icon="profile" tone="pending" description="Pending committee requests assigned to you in your active committee." />
    <x-ui.stat-card :href="route('member.committee-requests', ['status' => 'pending'])" :value="$overdueCount" label="Overdue requests" icon="alert" tone="danger" description="Visible pending requests in your active committee whose deadline has passed." />
  </x-ui.stat-grid>

  <x-ui.card title="Quick actions">
    <x-ui.toolbar label="Quick actions">
      <button type="button" class="btn btn-primary" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button>
      <a class="btn btn-outline" href="{{ route('member.documents') }}"><x-icon name="documents" />View documents</a>
      <a class="btn btn-quiet" href="{{ route('member.profile') }}"><x-icon name="profile" />Edit profile</a>
    </x-ui.toolbar>
  </x-ui.card>

  <x-ui.card title="Recent documents">
    <x-slot:actions>
      <a class="muted" href="{{ route('member.documents', ['tab' => 'owned']) }}">View all</a>
    </x-slot:actions>
    <x-ui.lazy-section label="Recent documents" minHeight="8rem">
      @if($recentDocuments->count())
        <ul class="doc-list">
          @foreach($recentDocuments as $doc)
            <li>
              <a href="{{ route('member.documents.download', $doc) }}"><strong>{{ $doc->title }}</strong></a>
              <span class="muted">{{ $doc->formatted_size }} · {{ $doc->created_at->diffForHumans() }}</span>
            </li>
          @endforeach
        </ul>
      @else
        <x-ui.empty-state icon="documents" title="No documents yet — upload the first one for your committee." description="Uploaded documents move through review and approval before sharing.">
          <x-slot:action><button type="button" class="btn btn-outline" data-open-modal="uploadModal"><x-icon name="upload" />Upload document</button></x-slot:action>
        </x-ui.empty-state>
      @endif
    </x-ui.lazy-section>
  </x-ui.card>

  <x-ui.card title="Shared with us">
    <x-slot:actions>
      <a class="muted" href="{{ route('member.documents', ['tab' => 'shared']) }}">View all</a>
    </x-slot:actions>
    <x-ui.lazy-section label="Documents shared with us" minHeight="8rem">
      @if($sharedDocuments->count())
        <ul class="doc-list">
          @foreach($sharedDocuments as $doc)
            <li>
              <a href="{{ route('member.documents.download', $doc) }}"><strong>{{ $doc->title }}</strong></a>
              <span class="muted">from {{ $doc->committee_key }} · {{ $doc->created_at->diffForHumans() }}</span>
            </li>
          @endforeach
        </ul>
      @else
        <x-ui.empty-state icon="share" title="No documents shared with your committee yet." description="Documents other committees share with you appear here." />
      @endif
    </x-ui.lazy-section>
  </x-ui.card>

  <x-ui.card title="Recent activity">
    @if($recentRequestActivity->count() || $recentDocumentActivity->count())
      <ul class="dashboard-activity">
        @foreach($recentRequestActivity as $activity)
          <li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->request?->subject ?? 'Committee request' }} · {{ $activity->user?->name ?? 'Former member' }}</span></div><time>{{ $activity->created_at->diffForHumans() }}</time></li>
        @endforeach
        @foreach($recentDocumentActivity as $activity)
          <li><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->document?->title ?? 'Document' }} · {{ $activity->user?->name ?? 'Former member' }}</span></div><time>{{ $activity->created_at->diffForHumans() }}</time></li>
        @endforeach
      </ul>
    @else
      <x-ui.empty-state icon="content" title="Activity will appear here as your committee works." description="Requests, uploads, and decisions show up in this feed." />
    @endif
  </x-ui.card>

  <x-ui.card title="Committee roster">
    <x-slot:actions>
      @if($committee)
        <a class="muted" href="{{ url('/#committee-'.$committee['id']) }}">View full roster</a>
      @endif
    </x-slot:actions>
    <x-ui.lazy-section label="Committee roster" minHeight="8rem">
      @if($committee && count($fellows) > 0)
        <p class="muted" style="font-size:.85rem">{{ $committee['name'] ?? '' }}</p>
        <ul class="roster-list">
          @foreach($fellows as $f)
            <li>
              <x-avatar name="{{ $f['name'] }}" size="sm" />
              <span class="who"><strong>{{ $f['name'] }}</strong><span>{{ $f['position'] }}</span></span>
            </li>
          @endforeach
        </ul>
      @else
        <x-ui.empty-state icon="members" title="No roster published for this committee yet." description="Published committee members appear here." />
      @endif
    </x-ui.lazy-section>
  </x-ui.card>

  @include('documents._upload-modal', [
    'uploadAction' => route('member.documents.store'),
    'showCommitteeSelect' => false,
    'committees' => [],
    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
    'acceptHint' => 'PDF, Office, images, text, or ZIP',
    'maxKb' => config('documents.max_kb'),
    'maxMb' => (int) round(config('documents.max_kb') / 1024),
  ])
@push('quick-actions')
  @can('upload', [\App\Models\Document::class, null])
    <button type="button" class="qa-item" data-qa-click="[data-open-modal='uploadModal']"><x-icon name="upload" /><span>Upload document</span></button>
  @endcan
  @can('createRequest', \App\Models\DocumentRequest::class)
    <a class="qa-item" href="{{ route('member.requests') }}"><x-icon name="plus" /><span>New request</span></a>
  @endcan
  @can('viewAny', \App\Models\CommitteeRequest::class)
    <a class="qa-item" href="{{ route('member.committee-requests') }}"><x-icon name="content" /><span>Open submissions</span></a>
  @endcan
@endpush
@else
  <x-ui.card title="Quick actions">
    <x-ui.toolbar label="Quick actions">
      <button type="button" class="btn btn-primary" disabled aria-disabled="true" title="Available after committee assignment">Upload document</button>
      <a class="btn btn-quiet" href="{{ route('member.profile') }}"><x-icon name="profile" />Edit profile</a>
    </x-ui.toolbar>
  </x-ui.card>
@endif
</div>
@endsection
