@foreach($rows as $committeeKey => $row)
  @php
    $signalTotal = collect(array_keys($states))->sum(fn (string $key): int => (int) ($row[$key] ?? 0));
    $ariaSummary = collect($states)->map(fn (array $state, string $key): string => $state[0].': '.(int) ($row[$key] ?? 0))->implode('; ');
    $hasOpenWork = $signalTotal > 0;
  @endphp
  @if($hasOpenWork)
    <div class="dashboard-workload-row" role="group" aria-label="{{ $row['label'] }} workload: {{ $ariaSummary }}. Signals may overlap." data-workload-entry data-workload-row="{{ $row['label'] }}" data-workload-committee="{{ $committeeKey }}" data-workload-open="true">
      <strong class="dashboard-workload-name" title="{{ $row['label'] }}">{{ $row['label'] }}</strong>
      <div class="dashboard-workload-stack" aria-hidden="true">
        @foreach($states as $key => [$label, $state])
          @php($value = (int) ($row[$key] ?? 0))
          @if($value > 0)
            <span class="dashboard-workload-segment is-{{ $state }}" style="width: {{ ($value / $signalTotal) * 100 }}%" title="{{ $label }}: {{ number_format($value) }}"></span>
          @endif
        @endforeach
      </div>
      <strong class="dashboard-workload-total" title="Open requests">{{ number_format((int) ($row['pending'] ?? 0) + (int) ($row['awaiting_completion'] ?? 0)) }}</strong>
      <ul class="dashboard-workload-values visually-hidden">
        @foreach($states as $key => [$label, $state])
          @php($value = (int) ($row[$key] ?? 0))
          <li class="is-{{ $state }}@if($value === 0) visually-hidden @endif" data-workload-state="{{ $key }}" data-workload-value="{{ $value }}" @if($value > 0) aria-label="{{ $label }} {{ number_format($value) }}" title="{{ $label }}: {{ number_format($value) }}" @endif>
            @if($value > 0)
              <span aria-hidden="true">{{ number_format($value) }}</span>
            @else
              {{ $label }} 0
            @endif
          </li>
        @endforeach
      </ul>
    </div>
  @else
    <div class="dashboard-workload-inactive dashboard-workload-row" role="group" aria-label="{{ $row['label'] }} workload: no open work in this period" data-workload-entry data-workload-row="{{ $row['label'] }}" data-workload-committee="{{ $committeeKey }}" data-workload-open="false">
      <strong class="dashboard-workload-name" title="{{ $row['label'] }}">{{ $row['label'] }}</strong><span class="dashboard-workload-stack" aria-label="No open work in this period"></span><strong class="dashboard-workload-total">0</strong>
    </div>
  @endif
@endforeach
