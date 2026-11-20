@props(['brand', 'brandRole' => null, 'brandUrl', 'navLabel', 'sections' => [], 'links' => [], 'profileUrl' => null, 'liveSiteUrl' => null, 'logoutAction', 'logoutFormId', 'workspace' => false])
<div class="sidebar-head">
  <a class="brand" href="{{ $brandUrl }}"><x-brand-logo size="md" /><span class="brand-copy"><span class="brand-full">{{ $brand }}</span>@if($brandRole)<span class="brand-role">{{ $brandRole }}</span>@endif<span class="visually-hidden"> dashboard</span></span></a>
  <button type="button" class="sidebar-close" @if($workspace) data-close-modal @else id="sidebarClose" @endif aria-label="Close navigation"><x-icon name="x" /></button>
</div>
<nav class="side-links" aria-label="{{ $navLabel }} sections">
  @foreach($sections ?: [['label' => null, 'items' => $links]] as $section)
    @if(!empty($section['label']))
      <p class="nav-section-label">{{ $section['label'] }}</p>
    @endif
    @foreach($section['items'] ?? [] as $link)
      <a href="{{ $link['url'] }}" title="{{ $link['label'] }}" aria-label="{{ $link['label'] }}"
        class="side-link {{ !empty($link['active']) ? 'active' : '' }}"
        @if(!empty($link['active'])) aria-current="page" @endif
        @if(!empty($link['blank'])) target="_blank" rel="noopener" @endif><x-icon :name="$link['icon']" /><span class="side-label">{{ $link['label'] }}</span>@if(!empty($link['badge']))<span class="nav-badge" aria-label="{{ $link['badge'] }} pending">{{ $link['badge'] > 99 ? '99+' : $link['badge'] }}</span>@endif</a>
    @endforeach
  @endforeach
</nav>
<div class="sidebar-bottom">
  <button type="button" class="btn btn-quiet side-link" data-open-modal="uimHelpCenter" aria-haspopup="dialog" title="Help center" aria-label="Help center"><x-icon name="info" /><span class="side-label">Help center</span></button>
  @php($shellUser = auth()->user())
  @if($shellUser)
    <div class="sidebar-profile" title="{{ $shellUser->name }}">
      <x-avatar :user="$shellUser" size="sm" />
      <span class="sidebar-profile-copy">
        <span class="sidebar-profile-name">{{ $shellUser->name }}</span>
        <span class="sidebar-profile-role">{{ $shellUser->isAdmin() ? 'Administrator' : 'Member' }}</span>
      </span>
      @if(!$profileUrl && $liveSiteUrl)
        <a class="sidebar-profile-link" href="{{ $liveSiteUrl }}" target="_blank" rel="noopener" title="View published site" aria-label="View published site"><x-icon name="live" /></a>
      @endif
    </div>
  @endif
  <form id="{{ $logoutFormId }}" method="POST" action="{{ $logoutAction }}"
    data-confirm data-confirm-title="Log out?"
    data-confirm-message="You will need to sign in again to continue."
    data-confirm-action="Log out" data-confirm-variant="default">
    @csrf
    <button class="btn btn-quiet side-link" type="submit" title="Log out" aria-label="Log out"><x-icon name="logout" /><span class="side-label">Log out</span></button>
  </form>
</div>
