@props(['filters' => [], 'sort' => null])
@if(count($filters) || $sort)
  <p class="list-context" role="note" aria-label="Selected filters and sorting">
    <span class="list-context-label">{{ count($filters) ? 'Filters' : 'Sort' }}</span>
    @foreach($filters as $label => $value)
      <span class="list-context-item"><strong>{{ $label }}</strong> {{ $value }}</span>
    @endforeach
    @if($sort)
      <span class="list-context-item list-context-sort"><strong>Sort</strong> {{ $sort }}</span>
    @endif
  </p>
@endif
