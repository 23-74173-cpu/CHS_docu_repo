@props([
    'id',
    'title',
    'reference',
    'status',
    'statusLabel',
    'requester',
    'submitted',
    'detailsUrl',
    'submittedLabel' => 'Submitted',
    'description' => null,
    'eyebrow' => 'Request overview',
    'facts' => [],
])
<x-modal :id="$id" :title="$title" size="default" panel-class="request-overview-modal" :labelled-by="$id.'-title'" data-request-overview-modal>
  <x-slot:header>
    <div class="request-overview-heading">
      <p class="request-overview-eyebrow">{{ $eyebrow }} · {{ $reference }}</p>
      <h2 class="uim-modal-title" id="{{ $id }}-title">{{ $title }}</h2>
      <x-ui.status-badge :status="$status" :label="$statusLabel" />
    </div>
    <button type="button" class="uim-modal-close request-overview-close cr-close" data-close-modal aria-label="Close request overview"><x-icon name="x" /></button>
  </x-slot:header>
  <dl class="request-overview-facts">
    <div><dt>Requester</dt><dd>{{ $requester ?: 'Not recorded' }}</dd></div>
    <div><dt>{{ $submittedLabel }}</dt><dd>{{ $submitted ?: 'Not recorded' }}</dd></div>
    @foreach($facts as $label => $value)
      @if($value !== null && $value !== '')
        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
      @endif
    @endforeach
  </dl>
  @if(is_string($description) && $description !== '')
    <p class="request-overview-summary">{{ \Illuminate\Support\Str::limit($description, 240) }}</p>
  @endif
  <x-slot:footer>
    <button type="button" class="btn btn-outline" data-close-modal>Close</button>
    <a class="btn btn-primary" href="{{ $detailsUrl }}">View full details<x-icon name="chevron-right" /></a>
  </x-slot:footer>
</x-modal>
