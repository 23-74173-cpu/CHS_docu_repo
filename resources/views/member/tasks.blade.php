@extends('layouts.member')

@section('title', 'My Tasks')

@section('content')
<div class="ui-stack">
  <x-page-header title="My Tasks" subtitle="Your review, approval, access, and committee work in {{ $activeCommitteeName }}." />

  <x-ui.stat-grid label="Action summary">
    <x-ui.stat-card :value="$tasks['counts']['open']" label="Open actions" icon="check-circle" tone="pending" />
    <x-ui.stat-card :value="$tasks['counts']['reviews']" label="Document reviews" icon="documents" />
    <x-ui.stat-card :value="$tasks['counts']['approvals']" label="Document approvals" icon="check" />
    <x-ui.stat-card :value="$tasks['counts']['access']" label="Access decisions" icon="inbox" />
    <x-ui.stat-card :value="$tasks['counts']['committee']" label="Committee actions" icon="content" />
    <x-ui.stat-card :value="$tasks['counts']['deadlines']" label="Due soon / overdue" icon="clock" tone="danger" />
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
