@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member')
@section('title', 'Notifications')
@section('content')
<div class="ui-stack notification-center">
  <x-page-header title="Notifications" subtitle="Your notification history remains available after you mark messages as read." :crumbs="[['label' => 'Dashboard', 'url' => route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'member.dashboard')], ['label' => 'Notifications']]">
    @if($unreadCount)
      <x-slot:actions><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button type="submit" class="btn btn-outline">Mark all as read</button></form></x-slot:actions>
    @endif
  </x-page-header>
  <x-ui.connected label="Notification history">
    <x-ui.tabs label="Notification state" data-link-tabs>
      @foreach(['all' => 'All notifications', 'unread' => 'Unread', 'read' => 'Read'] as $value => $label)
        <x-ui.tab :href="route('notifications.index', ['state' => $value])" :active="$state === $value" :badge="$value === 'unread' ? $unreadCount : null">{{ $label }}</x-ui.tab>
      @endforeach
    </x-ui.tabs>
    <x-ui.tab-panels>
      <ul class="notification-history">
        @forelse($notifications as $notification)
          @php($destination = \App\Support\NotificationLinks::local($notification->data['url'] ?? null))
          <li class="notification-history-item{{ $notification->read_at ? '' : ' is-unread' }}">
            <div><span class="notification-state">{{ $notification->read_at ? 'Read' : 'Unread' }}</span>
              <h2>{{ $notification->data['title'] ?? 'Notification' }}</h2>
              @if(!empty($notification->data['body']))<p>{{ $notification->data['body'] }}</p>@endif
              <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</time>
            </div>
            <div class="notification-history-actions">
              @if($destination)<a class="btn btn-small btn-outline" href="{{ $destination }}">View related item<x-icon name="chevron-right" /></a>@endif
              @unless($notification->read_at)<form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf<button class="btn btn-small btn-ghost" type="submit">Mark as read</button></form>@endunless
            </div>
          </li>
        @empty
          <li><x-ui.empty-state icon="inbox" title="No notifications to show." description="Messages in this category will appear here. Reading a message does not delete it." variant="section" /></li>
        @endforelse
      </ul>
      {{ $notifications->links() }}
    </x-ui.tab-panels>
  </x-ui.connected>
</div>
@endsection
