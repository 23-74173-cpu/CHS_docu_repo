@extends('layouts.base')

@push('quick-actions')
  @if(!request()->routeIs('member.dashboard', 'member.requests*', 'member.committee-requests*') && auth()->user()->can('createRequest', \App\Models\DocumentRequest::class))
    <a class="qa-item" href="{{ route('member.requests') }}"><x-icon name="plus" /><span>New request</span></a>
  @endif
@endpush

@section('body')
<x-app-shell
  brand="CHS SC · UIM"
  nav-label="Member navigation"
  :workspace="request()->routeIs('member.documents*', 'member.folders*')"
  :brand-url="route('member.dashboard')"
  :sections="[
    ['label' => 'Overview', 'items' => [
      ['label' => 'Dashboard', 'icon' => 'dashboard', 'url' => route('member.dashboard'), 'active' => request()->routeIs('member.dashboard')],
      ['label' => 'My tasks', 'icon' => 'check-circle', 'url' => route('member.tasks'), 'active' => request()->routeIs('member.tasks')],
      ['label' => 'Search', 'icon' => 'search', 'url' => route('member.search'), 'active' => request()->routeIs('member.search')],
    ]],
    ['label' => 'Work', 'items' => [
      ['label' => 'Documents', 'icon' => 'documents', 'url' => route('member.documents'), 'active' => request()->routeIs('member.documents*')],
      ['label' => 'My requests', 'icon' => 'inbox', 'url' => route('member.my-requests'), 'active' => request()->routeIs('member.my-requests')],
      ['label' => 'Document requests', 'icon' => 'inbox', 'url' => route('member.requests'), 'active' => request()->routeIs('member.requests*'), 'badge' => $pendingRequests ?? 0],
      ['label' => 'Committee requests', 'icon' => 'content', 'url' => route('member.committee-requests'), 'active' => request()->routeIs('member.committee-requests*')],
    ]],
    ...(auth()->user()->can('viewAny', \App\Models\GuestRequest::class) ? [['label' => 'Historical work', 'items' => [
      ['label' => 'Legacy requests', 'icon' => 'inbox', 'url' => route('guest-requests.index'), 'active' => request()->routeIs('guest-requests.*')],
    ]]] : []),
    ['label' => 'Account', 'items' => [
      ['label' => 'View public site', 'icon' => 'live', 'url' => url('/'), 'active' => false, 'blank' => true],
    ]],
  ]"
  :logout-action="route('member.logout')"
  logout-form-id="logoutForm"
  :profile-url="route('member.profile')"
  notifications
>
  @php
    $memberCommitteeKeys = auth()->user()->committeeKeys();
    $memberCommitteeOptions = collect(\App\Services\CommitteeRegistry::all())->only($memberCommitteeKeys);
    $activeMemberCommittee = \App\Services\CommitteeContext::current(request(), auth()->user());
  @endphp
  @if($memberCommitteeOptions->count() > 1)
    <x-slot:topbar-context>
      <form method="POST" action="{{ route('member.committee-context.update') }}" class="topbar-committee" aria-label="Active committee">
        @csrf
        <label for="active-committee">Committee</label>
        <select id="active-committee" name="committee_key" data-committee-context>
          @foreach($memberCommitteeOptions as $key => $committee)
            <option value="{{ $key }}" {{ $activeMemberCommittee === $key ? 'selected' : '' }}>{{ $committee['abbr'] }}</option>
          @endforeach
        </select>
      </form>
    </x-slot:topbar-context>
  @endif
  @yield('content')
</x-app-shell>
@endsection
