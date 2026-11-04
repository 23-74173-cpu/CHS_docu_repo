@props(['label' => 'View'])
<div class="list-view-toggle" role="group" aria-label="{{ $label }}">
  <button type="button" data-list-view-button="cards" aria-label="Card view" title="Card view" aria-pressed="false"><x-icon name="grid" /></button>
  <button type="button" data-list-view-button="table" aria-label="Table view" title="Table view" aria-pressed="false"><x-icon name="list" /></button>
</div>
