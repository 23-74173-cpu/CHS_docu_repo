{{-- CSS-only metric visual with an equivalent, keyboard-reachable data table. --}}
@props([
    'type' => 'bars',
    'label',
    'items' => [],
    'rows' => [],
    'compactRows' => false,
    'showTable' => true,
    'emptyTitle' => 'No data for this period.',
    'emptyDescription' => 'Adjust the selected period or committee to see results.',
])
@php
  $items = collect($items)->map(fn (array $item): array => [
      'label' => (string) ($item['label'] ?? ''),
      'value' => max(0, (int) ($item['value'] ?? 0)),
      'percent' => isset($item['percent']) ? max(0, (float) $item['percent']) : null,
      'class' => preg_replace('/[^a-z0-9_-]/i', '-', (string) ($item['class'] ?? 'neutral')),
  ])->values();
  $rows = collect($rows)->map(fn (array $row): array => [
      'label' => (string) ($row['label'] ?? ''),
      'segments' => collect($row['segments'] ?? [])->map(fn (array $segment): array => [
          'label' => (string) ($segment['label'] ?? ''),
          'value' => max(0, (int) ($segment['value'] ?? 0)),
          'class' => preg_replace('/[^a-z0-9_-]/i', '-', (string) ($segment['class'] ?? 'neutral')),
      ])->values(),
  ])->values();
  $maxValue = max(1, (int) $items->max('value'));
  $itemTotal = (int) $items->sum('value');
  $rowTotal = (int) $rows->sum(fn (array $row): int => (int) $row['segments']->sum('value'));
  $hasValues = $itemTotal > 0 || $rowTotal > 0;
  $itemSummary = $items->map(fn (array $item): string => $item['label'].': '.$item['value'])->implode('; ');
  $rowSummary = $rows->map(fn (array $row): string => $row['label'].': '.$row['segments']->map(fn (array $segment): string => $segment['label'].' '.$segment['value'])->implode(', '))->implode('; ');
  // One to three months read better as labelled horizontal bars than as a sparse column chart.
  $compactSeries = $type === 'columns' && $items->count() <= 3;
  $activeRows = $rows->filter(fn (array $row): bool => (int) ($row['segments']->firstWhere('label', 'Submitted')['value'] ?? 0) > 0)->values();
@endphp

<figure class="metric-chart metric-chart--{{ $type }}{{ $compactSeries ? ' metric-chart--compact-series' : '' }}" aria-label="{{ $label }}">
  @if(!$hasValues && !($type === 'stacked-rows' && $compactRows))
    <x-ui.empty-state icon="chart" :title="$emptyTitle" :description="$emptyDescription" size="sm" />
  @elseif($type === 'stacked-rows' && $compactRows)
    @php
      $workloadId = 'metric-workload-'.substr(md5($label), 0, 8);
    @endphp
    <div class="metric-chart-stacked-rows metric-chart-stacked-rows--compact" data-analytics-workload>
      <button type="button" class="analytics-workload-toggle" data-workload-show-all aria-pressed="false" aria-controls="{{ $workloadId }}"><x-icon name="committees" />Show all committees</button>
      @if($activeRows->isEmpty())
        <p class="metric-chart-workload-empty" data-workload-no-activity>No committee activity in this period.</p>
      @endif
      <div class="metric-chart-workload-list" id="{{ $workloadId }}">
        @foreach($rows as $row)
          @php
            $rowActive = (int) ($row['segments']->firstWhere('label', 'Submitted')['value'] ?? 0) > 0;
            $total = max(1, (int) $row['segments']->sum('value'));
            $summary = $row['segments']->map(fn (array $segment): string => $segment['label'].' '.$segment['value'])->implode(', ');
          @endphp
          @if($rowActive)
            <div class="metric-chart-workload-row" role="group" aria-label="{{ $row['label'] }}: {{ $summary }}. Status categories may overlap." data-workload-row data-workload-active="true">
              <strong class="metric-chart-workload-name" title="{{ $row['label'] }}">{{ $row['label'] }}</strong>
              <div class="metric-chart-workload-stack" aria-hidden="true">
                @foreach($row['segments'] as $segment)
                  @if($segment['value'] > 0)<span class="is-{{ $segment['class'] }}" style="width:{{ ($segment['value'] / $total) * 100 }}%"></span>@endif
                @endforeach
              </div>
              <ul class="metric-chart-workload-counts">
                @foreach($row['segments'] as $segment)
                  <li class="is-{{ $segment['class'] }}@if($segment['value'] === 0) visually-hidden @endif" @if($segment['value'] > 0) aria-label="{{ $segment['label'] }} {{ number_format($segment['value']) }}" title="{{ $segment['label'] }}: {{ number_format($segment['value']) }}" @endif>
                    @if($segment['value'] > 0)
                      <span aria-hidden="true">{{ number_format($segment['value']) }}</span>
                    @else
                      {{ $segment['label'] }} 0
                    @endif
                  </li>
                @endforeach
              </ul>
            </div>
          @else
            <div class="metric-chart-workload-row metric-chart-workload-row--inactive" data-workload-row data-workload-active="false" hidden>
              <strong class="metric-chart-workload-name" title="{{ $row['label'] }}">{{ $row['label'] }}</strong><span>No activity in this period</span>
            </div>
          @endif
        @endforeach
      </div>
    </div>
  @elseif($type === 'columns' && !$compactSeries)
    <div class="metric-chart-columns" role="img" aria-label="{{ $label }}. {{ $itemSummary }}">
      @foreach($items as $item)
        <div class="metric-chart-column">
          <strong>{{ number_format($item['value']) }}</strong>
          <span class="metric-chart-column-track"><i style="height:{{ $item['percent'] ?? (($item['value'] / $maxValue) * 100) }}%"></i></span>
          <span class="metric-chart-label">{{ $item['label'] }}</span>
        </div>
      @endforeach
    </div>
  @elseif($type === 'stacked')
    <div class="metric-chart-stacked" role="img" aria-label="{{ $label }}. {{ $itemSummary }}">
      <div class="metric-chart-stack">
        @foreach($items as $item)
          @if($item['value'] > 0)
            <span class="is-{{ $item['class'] }}" style="width:{{ ($item['value'] / max(1, $itemTotal)) * 100 }}%" title="{{ $item['label'] }}: {{ number_format($item['value']) }}"></span>
          @endif
        @endforeach
      </div>
      <ul class="metric-chart-legend">
        @foreach($items as $item)<li><i class="is-{{ $item['class'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span><strong>{{ number_format($item['value']) }}</strong></li>@endforeach
      </ul>
    </div>
  @elseif($type === 'stacked-rows')
    <div class="metric-chart-stacked-rows" role="img" aria-label="{{ $label }}. {{ $rowSummary }}. Categories may overlap.">
      @foreach($rows as $row)
        @php
          $total = max(1, (int) $row['segments']->sum('value'));
        @endphp
        <div class="metric-chart-row">
          <strong class="metric-chart-row-label">{{ $row['label'] }}</strong>
          <div class="metric-chart-stack">
            @foreach($row['segments'] as $segment)
              @if($segment['value'] > 0)<span class="is-{{ $segment['class'] }}" style="width:{{ ($segment['value'] / $total) * 100 }}%" title="{{ $segment['label'] }}: {{ number_format($segment['value']) }}"></span>@endif
            @endforeach
          </div>
          <span class="metric-chart-row-values">@foreach($row['segments'] as $segment){{ $segment['label'] }} {{ number_format($segment['value']) }}@if(!$loop->last) · @endif @endforeach</span>
        </div>
      @endforeach
      <ul class="metric-chart-legend">
        @foreach($rows->first()['segments'] ?? [] as $segment)<li><i class="is-{{ $segment['class'] }}" aria-hidden="true"></i><span>{{ $segment['label'] }}</span></li>@endforeach
      </ul>
    </div>
  @else
    <ol class="metric-chart-list metric-chart-list--{{ $compactSeries ? 'bars' : $type }}" @if($compactSeries) role="img" aria-label="{{ $label }}. {{ $itemSummary }}" @endif>
      @foreach($items as $index => $item)
        @php
          $barWidth = $item['percent'] ?? (($item['value'] / $maxValue) * 100);
        @endphp
        <li>
          @if($type === 'steps')<span class="metric-chart-step-number" aria-hidden="true">{{ $index + 1 }}</span>@endif
          <span class="metric-chart-row-label">{{ $item['label'] }}</span>
          <span class="metric-chart-track"><i class="is-{{ $item['class'] }}" style="width:{{ $barWidth }}%"></i></span>
          <strong>{{ number_format($item['value']) }}@if($item['percent'] !== null)<span class="metric-chart-percent">{{ number_format($item['percent'], 1) }}%</span>@endif</strong>
        </li>
      @endforeach
    </ol>
  @endif

  @if($showTable)
  <details class="metric-chart-table">
    <summary><span class="metric-chart-show-table">View as table</span><span class="metric-chart-show-visual">View as chart</span></summary>
    <div class="table-scroll">
      <table>
        @if($type === 'stacked-rows')
          @php
            $tableSegments = $rows->first()['segments'] ?? collect();
          @endphp
          <thead><tr><th scope="col">Committee</th>@foreach($tableSegments as $segment)<th scope="col">{{ $segment['label'] }}</th>@endforeach</tr></thead>
          <tbody>
            @forelse($rows as $row)
              <tr><th scope="row">{{ $row['label'] }}</th>@foreach($row['segments'] as $segment)<td data-label="{{ $segment['label'] }}" class="{{ $segment['value'] === 0 ? 'muted-zero' : '' }}">{{ number_format($segment['value']) }}</td>@endforeach</tr>
            @empty
              <tr><td colspan="{{ $tableSegments->count() + 1 }}"><x-ui.empty-state icon="chart" :title="$emptyTitle" variant="table" /></td></tr>
            @endforelse
          </tbody>
        @else
          <thead><tr><th scope="col">{{ $type === 'columns' ? 'Period' : 'Category' }}</th><th scope="col">Count</th>@if($items->contains(fn (array $item): bool => $item['percent'] !== null))<th scope="col">Share</th>@endif</tr></thead>
          <tbody>
            @forelse($items as $item)
              <tr><th scope="row">{{ $item['label'] }}</th><td data-label="Count" class="{{ $item['value'] === 0 ? 'muted-zero' : '' }}">{{ number_format($item['value']) }}</td>@if($items->contains(fn (array $entry): bool => $entry['percent'] !== null))<td data-label="Share" class="{{ $item['value'] === 0 ? 'muted-zero' : '' }}">{{ $item['percent'] !== null ? number_format($item['percent'], 1).'%' : '—' }}</td>@endif</tr>
            @empty
              <tr><td colspan="3"><x-ui.empty-state icon="chart" :title="$emptyTitle" variant="table" /></td></tr>
            @endforelse
          </tbody>
        @endif
      </table>
    </div>
  </details>
  @endif
</figure>
