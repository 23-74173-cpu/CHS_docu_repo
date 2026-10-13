{{--
  Shared status badge: one pill spec.
  Props: tone (default|muted|danger|success).
--}}
@props(['tone' => 'default'])
@php($class = $tone === 'muted' ? 'badge badge-muted ui-badge ui-badge--muted' : 'badge ui-badge')
<span class="{{ $class }}" {{ $attributes }}>{{ $slot }}</span>
