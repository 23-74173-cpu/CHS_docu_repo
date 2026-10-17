@extends('errors.layout')

@section('extra')
  @if(!empty($retryAfter))
    <p class="err-note" style="flex-basis:100%" id="errRetryNote">You can try again in <span id="errRetryIn">{{ $retryAfter }}</span> seconds.</p>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
    (function () {
      var left = {{ (int) $retryAfter }};
      var node = document.getElementById('errRetryIn');
      var note = document.getElementById('errRetryNote');
      if (!node || left <= 0) return;
      var t = setInterval(function () {
        left -= 1;
        if (left <= 0) {
          clearInterval(t);
          if (note) note.textContent = 'You can try again now.';
          return;
        }
        node.textContent = left;
      }, 1000);
    })();
    </script>
  @endif
@endsection
