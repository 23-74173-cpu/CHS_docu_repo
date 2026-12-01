@props(['steps', 'label' => 'Request progress'])
<ol {{ $attributes->merge(['class' => 'request-progress', 'aria-label' => $label]) }}>
  @foreach($steps as $step)
    @php($state = in_array($step['state'] ?? '', ['done', 'current', 'pending', 'declined'], true) ? $step['state'] : 'pending')
    <li class="request-progress-step is-{{ $state }}" @if($state === 'current') aria-current="step" @endif>
      <span class="request-progress-name">{{ $step['label'] }}</span>
      @if(!empty($step['detail']))<small>{{ $step['detail'] }}</small>@endif
    </li>
  @endforeach
</ol>
