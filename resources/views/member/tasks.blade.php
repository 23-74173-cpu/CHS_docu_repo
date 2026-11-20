@extends('layouts.member')

@section('title', 'My Tasks')

@section('content')
<div class="ui-stack member-tasks-page">
  <x-page-header title="My Tasks" subtitle="Your submission, review, approval, access, and committee work in {{ $activeCommitteeName }}." :crumbs="[['label' => 'Dashboard', 'url' => route('member.dashboard')], ['label' => 'My Tasks']]" >
    <x-slot:titleAside>
      <x-ui.info-popover label="About this task board" scroll-discovery>
        <p>This board groups actions available under your current committee and permissions. Open the record to check its recorded stage, responsible officer and deadline. Document access, committee requests and guest fulfillment have separate workflows; not every item follows the same sequence.</p>
        <p>Request-type help: Incoming requests ask your committee for private document access or offers. Outgoing requests show document requests your committee submitted. Offers list documents you can share with other committees. For your own submissions, open <a href="{{ route('member.my-requests') }}">My requests</a>.</p>
      </x-ui.info-popover>
    </x-slot:titleAside>
  </x-page-header>

  <x-ui.stat-grid label="Action summary">
    <x-ui.stat-card :value="$tasks['counts']['open']" label="Open actions" icon="check-circle" tone="pending" description="Actions available under your current committee and permissions. Deadline watch is counted separately to avoid double-counting." />
    <x-ui.stat-card :value="$tasks['counts']['reviews']" label="Document actions" icon="documents" :description="$tasks['groups']['document_reviews']['description']" />
    <x-ui.stat-card :value="$tasks['counts']['approvals']" label="Document approvals" icon="check" :description="$tasks['groups']['document_approvals']['description']" />
    <x-ui.stat-card :value="$tasks['counts']['access']" label="Access decisions" icon="inbox" :description="$tasks['groups']['access_requests']['description']" />
    <x-ui.stat-card :value="$tasks['counts']['committee']" label="Committee actions" icon="content" :description="$tasks['groups']['committee_actions']['description']" />
    <x-ui.stat-card :value="$tasks['counts']['deadlines']" label="Due soon / overdue" icon="clock" tone="danger" :description="$tasks['groups']['deadlines']['description']" />
  </x-ui.stat-grid>

  @if($tasks['counts']['open'] === 0 && $tasks['counts']['deadlines'] === 0)
    <x-ui.empty-state icon="check-circle" title="You're caught up." description="Nothing in your active committee needs your review, approval, decision, or assignment right now." />
  @endif

  @foreach($tasks['groups'] as $key => $group)
    <x-ui.card :title="$group['label']" :subtitle="$group['description']">
      <x-slot:actions>
        <span class="muted">{{ $group['count'] }} {{ \Illuminate\Support\Str::plural('item', $group['count']) }}@if($key === 'deadlines') · watch list @endif</span>
      </x-slot:actions>

      @if($group['items']->count())
        <ul class="dashboard-queue task-list">
          @foreach($group['items'] as $item)
            <li>
              <div>
                <a href="{{ $item['url'] }}" class="cr-card-title"><x-icon :name="$item['icon']" /> <strong>{{ $item['title'] }}</strong></a>
                <span class="muted">{{ $item['meta'] }}</span>
                @if($item['description'])<span class="muted">{{ $item['description'] }}</span>@endif
                @if($item['due_at'])
                  <span class="muted">Due {{ $item['due_at']->timezone(config('app.timezone'))->format('M j, Y') }} · {{ $item['due_at']->diffForHumans() }}</span>
                @endif
              </div>
              <div class="task-list-actions">
                @if($item['is_overdue'])
                  <span class="pill pill-danger">Overdue</span>
                @elseif($item['status'])
                  <x-ui.status-badge :status="$item['status']" />
                @endif
                <a class="btn btn-small btn-outline" href="{{ $item['url'] }}">{{ $item['action'] }}</a>
              </div>
            </li>
          @endforeach
        </ul>
      @else
        <x-ui.empty-state icon="check-circle" title="Nothing here." :description="$key === 'deadlines' ? 'No assigned or incoming items are due in the next seven days.' : 'No items in this queue for your active committee.'" />
      @endif
    </x-ui.card>
  @endforeach

  <x-ui.card title="How counts stay private">
    <p class="muted" style="margin:0">Every count is calculated after committee, share, and assignment checks. Switching the active committee recalculates the page; counts never include records from another committee or a revoked share.</p>
  </x-ui.card>
</div>
@endsection
