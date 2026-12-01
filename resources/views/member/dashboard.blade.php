@extends('layouts.member')

@section('title', 'Member dashboard')

@section('content')
<div class="ui-stack member-dashboard">
<x-page-header title="Member workspace" subtitle="A clear view of your committee's documents, requests, and people.">
  <x-slot:titleAside>
    <x-ui.info-popover
      label="Help and system terms"
      id="member-dashboard-help"
      scroll-discovery
    >
      <p>Check Needs your action and open a record to see its current stage, responsible officer and deadline. Document requests and committee requests are separate workflows; approval does not record completion.</p>
      <p>The <strong>Help center</strong> in your profile dropdown contains your role's quick-start guide, system glossary and printable officer handover checklist.</p>
    </x-ui.info-popover>
  </x-slot:titleAside>
</x-page-header>

@if(!$assigned)
  <x-ui.card>
    <div class="notice-banner" role="status" style="margin:0">
      <x-icon name="info" />
      <div>
        <strong>Waiting for committee assignment</strong>
        <p>Your account is still waiting for an administrator to assign you to a committee. Documents unlock after that. Your dashboard will show your committee's documents, requests, and people once the assignment is active. Questions? Contact <a href="mailto:{{ $councilEmail }}">{{ $councilEmail }}</a>.</p>
      </div>
    </div>
  </x-ui.card>
@endif

@if($assigned)
  <div class="v26-dashboard-overview">
    <span class="section-kicker">Committee at a glance</span>
    <x-ui.stat-grid label="Committee at a glance">
      <x-ui.stat-card :href="route('member.documents', ['tab' => 'owned'])" :value="$ownedCount" label="Committee documents" icon="file" description="Documents owned by your active committee that your account can currently see." />
      <x-ui.stat-card :href="route('member.documents', ['tab' => 'shared'])" :value="$sharedCount" label="Shared with us" icon="share" description="Visible documents from other committees with an active share to your active committee." />
      <x-ui.stat-card :value="$myUploads" label="My uploads" icon="upload" description="Documents you uploaded to your active committee that remain visible to you." />
    </x-ui.stat-grid>
  </div>

  <div style="margin-top:1.5rem"></div>

  <x-ui.card kicker="Attention" title="Needs your action" subtitle="Current responsibilities across your committee's requests." id="pending-work">
    <x-slot:actions>
      <a class="muted" href="{{ route('member.committee-requests', ['status' => 'pending']) }}">View requests</a>
    </x-slot:actions>
    <x-ui.stat-grid label="Requests needing your attention">
      <x-ui.stat-card :href="route('member.committee-requests', ['status' => 'pending', 'assigned' => 'me'])" :value="$pendingAssignedCount" label="Assigned to me" icon="profile" tone="pending" description="Pending committee requests assigned to you in your active committee." />
      <x-ui.stat-card :href="route('member.committee-requests', ['overdue' => 1])" :value="$overdueCount" label="Overdue requests" icon="alert" tone="danger" description="Visible pending requests in your active committee whose deadline has passed." />
    </x-ui.stat-grid>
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
        @include('committee-requests._overview')
      @endforeach
    @else
      <x-ui.empty-state icon="inbox" title="No requests need your attention right now." description="Requests assigned to you or your committee appear here." size="sm" />
    @endif
  </x-ui.card>

  <div class="member-workspace-columns">
  <x-ui.card title="Recent documents">
    <x-slot:actions>
      <a class="muted" href="{{ route('member.documents', ['tab' => 'owned']) }}">View all</a>
    </x-slot:actions>
    <x-ui.lazy-section label="Recent documents" loadingLabel="Loading recent committee documents" minHeight="8rem">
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
    <x-ui.lazy-section label="Documents shared with us" loadingLabel="Loading shared committee documents" minHeight="8rem">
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

  </div>
  <div class="member-workspace-columns">
  <x-ui.card title="Recent activity">
    @if($recentRequestActivity->count() || $recentDocumentActivity->count())
      <ul class="dashboard-activity">
        @foreach($recentRequestActivity as $activity)
          <li><span class="dashboard-activity-dot" aria-hidden="true"></span><p><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->request?->subject ?? 'Committee request' }} · {{ $activity->user?->name ?? 'Former member' }}</span></p><time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->diffForHumans() }}</time></li>
        @endforeach
        @foreach($recentDocumentActivity as $activity)
          <li><span class="dashboard-activity-dot is-upload" aria-hidden="true"></span><p><strong>{{ ucfirst(str_replace('_', ' ', $activity->action)) }}</strong><span>{{ $activity->document?->title ?? 'Document' }} · {{ $activity->user?->name ?? 'Former member' }}</span></p><time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->diffForHumans() }}</time></li>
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
    <x-ui.lazy-section label="Committee roster" loadingLabel="Loading committee roster" minHeight="8rem">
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

  </div>
  @include('documents._upload-modal', [
    'uploadAction' => route('member.documents.store'),
    'showCommitteeSelect' => false,
    'committees' => [],
    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip',
    'acceptHint' => 'PDF, Office, images, text, or ZIP',
    'maxKb' => config('documents.max_kb'),
    'maxMb' => (int) round(config('documents.max_kb') / 1024),
  ])
@endif
</div>
@endsection
