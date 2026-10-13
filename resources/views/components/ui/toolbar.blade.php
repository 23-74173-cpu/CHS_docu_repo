{{--
  Shared action toolbar: keeps related buttons in one horizontal group.
--}}
@props(['label' => null])
<div class="ui-toolbar" @if($label) aria-label="{{ $label }}" @endif {{ $attributes }}>
  {{ $slot }}
</div>
