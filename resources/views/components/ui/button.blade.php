@props(['type' => 'button', 'variant' => 'plain', 'size' => 'md', 'disabled' => false, 'loading' => false])
@php
  $variants = [
      'plain' => '',
      'primary' => 'btn-primary',
      'outline' => 'btn-outline',
      'quiet' => 'btn-quiet',
      'ghost' => 'btn-ghost',
      'danger' => 'btn-danger',
      'danger-solid' => 'btn-danger-solid',
  ];
  if (!array_key_exists($variant, $variants)) {
      throw new \InvalidArgumentException('Unsupported button variant.');
  }
  if (!in_array($type, ['button', 'submit', 'reset'], true) || !in_array($size, ['md', 'sm'], true)) {
      throw new \InvalidArgumentException('Unsupported button type or size.');
  }
@endphp
<button type="{{ $type }}" {{ $attributes->class(['btn', $variants[$variant] => $variant !== 'plain', 'btn-small' => $size === 'sm', 'is-loading' => $loading])->except(['type', 'disabled', 'aria-busy']) }} @disabled($disabled || $loading) @if($loading) aria-busy="true" @endif>{{ $slot }}</button>
