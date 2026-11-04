@props(['icon' => null, 'label' => null, 'type' => 'button', 'disabled' => false, 'loading' => false])
@php
  if (!is_string($icon) || trim($icon) === '' || !is_string($label) || trim($label) === '') {
      throw new \InvalidArgumentException('Icon buttons require an icon and accessible label.');
  }
  if (!in_array($type, ['button', 'submit', 'reset'], true)) {
      throw new \InvalidArgumentException('Unsupported icon button type.');
  }
@endphp
<button type="{{ $type }}" aria-label="{{ $label }}" {{ $attributes->class(['icon-btn', 'is-loading' => $loading])->except(['type', 'disabled', 'aria-label', 'aria-busy']) }} @disabled($disabled || $loading) @if($loading) aria-busy="true" @endif><x-icon :name="$icon" /></button>
