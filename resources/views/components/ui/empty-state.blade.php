{{--
  Shared empty state: consistent dashed container.
  Props: icon, title. Slot: body/actions.
--}}
@props(['icon' => null, 'title' => null])
<div class="empty ui-empty" {{ $attributes }}>
  @if($icon)<p><x-icon :name="$icon" /></p>@endif
  @if($title)<p>{{ $title }}</p>@endif
  {{ $slot }}
</div>
