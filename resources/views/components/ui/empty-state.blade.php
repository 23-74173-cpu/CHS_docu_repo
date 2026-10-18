{{--
  Shared empty state for zero-row lists, blank modal/tab sections, empty
  dropdowns, and other "nothing to show" areas.

  Props:
    icon        Optional x-icon name (decorative; hidden from screen readers).
    title       Short headline (string). Required for a meaningful state.
    description Optional one-line explanation (string).
    variant     'table' | 'section' | 'modal'  (default: section).
                  table   - borderless/transparent, sits inside a <td>.
                  section - dashed card (default in-page lists).
                  modal   - quiet, compact, inside a dialog.
    size        'sm' | 'md'  (default: md).

  Slots:
    meta        Optional extra inline content (e.g. a status badge).
    action      Optional action button(s)/link(s).
    $slot       Legacy body/actions; still rendered inside the action area.

  Accessibility: role="status" so assistive tech reads the state; the icon is
  aria-hidden; all text is real text (never an icon-only signal).
--}}
@props([
    'icon' => null,
    'title' => null,
    'description' => null,
    'variant' => 'section',
    'size' => 'md',
])
@php
    $variant = in_array($variant, ['table', 'section', 'modal'], true) ? $variant : 'section';
    $size = $size === 'sm' ? 'sm' : 'md';
    $hasMeta = isset($meta) && ! $meta->isEmpty();
    $hasAction = (isset($action) && ! $action->isEmpty()) || ! $slot->isEmpty();
@endphp
<div class="ui-empty ui-empty--{{ $variant }} ui-empty--{{ $size }}" role="status" {{ $attributes }}>
  @if($icon)<span class="ui-empty__icon" aria-hidden="true"><x-icon :name="$icon" /></span>@endif
  @if($title)<p class="ui-empty__title">{{ $title }}</p>@endif
  @if($description)<p class="ui-empty__text">{{ $description }}</p>@endif
  @if($hasMeta)<div class="ui-empty__meta">{{ $meta }}</div>@endif
  @if($hasAction)<div class="ui-empty__action">{{ $action ?? '' }}{{ $slot }}</div>@endif
</div>
