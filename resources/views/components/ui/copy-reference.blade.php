@props(['value', 'label' => 'reference'])
<span data-copy-control><span class="cr-token">{{ $value }}</span><button type="button" class="btn btn-small btn-quiet" data-copy-text="{{ $value }}" aria-label="Copy {{ $label }}">Copy {{ $label }}</button><span role="status" data-copy-status></span></span>
