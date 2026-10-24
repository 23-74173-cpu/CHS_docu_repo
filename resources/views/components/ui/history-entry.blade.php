@props(['title', 'time' => null, 'datetime' => null, 'actor' => null, 'state' => null, 'note' => null])

<li class="ui-history-item">
  <span class="ui-history-marker" aria-hidden="true"></span>
  <div class="ui-history-content">
    <div class="ui-history-heading">
      <strong>{{ $title }}</strong>
      @if($time)<time @if($datetime) datetime="{{ $datetime }}" @endif>{{ $time }}</time>@endif
    </div>
    @if($actor)<p class="ui-history-actor">{{ $actor }}</p>@endif
    @if($state)<p class="ui-history-transition">{{ $state }}</p>@endif
    @if($note)<p class="ui-history-note">{{ $note }}</p>@endif
    {{ $notes ?? '' }}
  </div>
</li>
