@props(['value'])
@if($value)
  <time datetime="{{ $value->toIso8601String() }}">{{ $value->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A') }} PHT</time>
  <span> · {{ $value->isPast() ? 'Expired' : 'Expires' }} {{ $value->diffForHumans() }}</span>
@else
  <span>No expiry date</span>
@endif
