@props(['as' => 'div'])
<{{ $as }} {{ $attributes->class(['explorer-toolbar']) }}>
  {{ $slot }}
</{{ $as }}>
