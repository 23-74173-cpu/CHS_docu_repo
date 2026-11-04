@props(['extension' => '', 'folder' => false, 'shared' => false])
@php
  $extension = strtolower($extension);
  $kind = $folder ? 'folder' : match ($extension) {
      'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg' => 'image',
      'xls', 'xlsx', 'csv' => 'sheet',
      'pdf' => 'pdf',
      'doc', 'docx', 'txt', 'rtf' => 'text',
      'zip', 'rar', '7z' => 'archive',
      default => 'file',
  };
@endphp
{{-- Local Lucide 24px stroke geometry. Never requests a file preview or URL. --}}
<span {{ $attributes->class(['docs-file-icon', 'docs-file-icon--'.$kind]) }} aria-hidden="true">
  <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false">
    @if($folder)
      <path d="M20 20H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5l2 2h9a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2Z" />
      @if($shared)<path d="m9 13 2 2 4-4" />@endif
    @else
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" /><path d="M14 2v6h6" />
      @if($kind === 'image')
        <circle cx="10" cy="12" r="1" /><path d="m8 19 4-4 4 4M14 17l2-2 2 2" />
      @elseif($kind === 'sheet')
        <path d="M8 12h8M8 16h8M8 20h8M8 12v8M12 12v8M16 12v8" />
      @elseif($kind === 'pdf')
        <path d="M8 15h8M8 18h5" /><path d="m9 12 2-2 2 2" />
      @elseif($kind === 'text')
        <path d="M8 12h8M8 16h8M8 20h5" />
      @elseif($kind === 'archive')
        <path d="M10 8h2M10 12h2M10 16h2M12 10h2M12 14h2M12 18h2" />
      @endif
    @endif
  </svg>
</span>
