{{--
  Shared KPI/stat card: one radius, border, padding spec.
  Props: value, label, href (optional link wrapper).
--}}
@props(['value', 'label', 'href' => null, 'description' => null])
<x-ui.stat-card :value="$value" :label="$label" :href="$href" :description="$description" {{ $attributes }} />
