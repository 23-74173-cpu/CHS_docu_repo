@props(['user' => null, 'name' => null, 'src' => null, 'size' => 'md'])
{{--
  Avatar: profile photo when available, otherwise initials on a colored circle.
  Sizes: sm (2rem) / md (2.75rem) / lg (5rem).
  Usage: <x-avatar :user="$member" size="lg" />
--}}
@php
  $displayName = $name ?? $user->name ?? '?';
  $photo = $src ?? $user->photo_path ?? $user->avatar ?? null;
  // Google-hosted avatars need no-referrer to load reliably; uploaded
  // photos stay on the default policy. photo_path always wins over avatar.
  $isGoogleAvatar = $src === null && empty($user->photo_path ?? null) && ! empty($user->avatar ?? null);
  // Pixel box matching the avatar-* CSS sizes (prevents layout shift).
  $px = ['sm' => 32, 'md' => 44, 'lg' => 80][$size] ?? 44;
  // Deterministic muted cool tint from the name (no brown/tan hues: the
  // authenticated UI stays on neutral + pine surfaces).
  $hues = [ [90, 32, 26], [150, 28, 24], [180, 30, 24], [200, 30, 24], [260, 22, 28] ];
  $pick = $hues[abs(crc32($displayName)) % count($hues)];
  // Given + surname initials (matches the public directory convention);
  // single-word names render one initial.
  $words = collect(explode(' ', trim($displayName)))->filter()->values();
  $initials = mb_strtoupper(mb_substr($words->first() ?? '?', 0, 1)).($words->count() > 1 ? mb_strtoupper(mb_substr($words->last(), 0, 1)) : '');
@endphp
@if($photo)
  <x-ui.img :src="$photo" :alt="'Photo of '.$displayName" :width="$px" :height="$px" class="avatar avatar-{{ $size }}" :referrerpolicy="$isGoogleAvatar ? 'no-referrer' : null">
    <x-slot:fallback>
      <span class="avatar avatar-{{ $size }} avatar-fallback" style="background:hsl({{ $pick[0] }} {{ $pick[1] }}% {{ $pick[2] }}%);color:#fff" aria-hidden="true">{{ $initials }}</span>
    </x-slot:fallback>
  </x-ui.img>
@else
  <span class="avatar avatar-{{ $size }} avatar-fallback" style="background:hsl({{ $pick[0] }} {{ $pick[1] }}% {{ $pick[2] }}%);color:#fff" aria-hidden="true">{{ $initials }}</span>
@endif
