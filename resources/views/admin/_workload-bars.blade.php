@foreach($rows as $row)
  @php
    $signalTotal = collect(array_keys($states))->sum(fn (string $key): int => (int) ($row[$key] ?? 0));
    $ariaSummary = collect($states)->map(fn (array $state, string $key): string => $state[0].': '.(int) ($row[$key] ?? 0))->implode('; ');
  @endphp
  <div class="dashboard-workload-row" data-workload-row="{{ $row['label'] }}">
    <strong class="dashboard-workload-name">{{ $row['label'] }}</strong>
    <div class="dashboard-workload-stack" role="img" aria-label="{{ $row['label'] }} workload signals: {{ $ariaSummary }}. Signals may overlap.">
      @foreach($states as $key => [$label, $state])
        @php($value = (int) ($row[$key] ?? 0))
        @if($value > 0)
          <span class="dashboard-workload-segment is-{{ $state }}" style="width: {{ ($value / $signalTotal) * 100 }}%" title="{{ $label }}: {{ number_format($value) }}" aria-hidden="true"></span>
        @endif
      @endforeach
    </div>
    <ul class="dashboard-workload-values">
      @foreach($states as $key => [$label, $state])
        @php($value = (int) ($row[$key] ?? 0))
        <li data-workload-state="{{ $key }}" data-workload-value="{{ $value }}"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></li>
      @endforeach
    </ul>
  </div>
@endforeach
