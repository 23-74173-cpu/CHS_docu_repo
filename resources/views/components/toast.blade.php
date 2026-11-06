{{--
  Styled flash messages. Renders session('status') as success and $errors as
  error summaries. Success auto-dismisses; errors remain until dismissed;
  each toast also has a manual close button.aria: success = role="status",
  errors = role="alert".
--}}
@php
  $pending = session('status_outcome') === 'committed_pending';
  $recovery = session('_uim_form_recovery');
  $formErrors = $errors->getBag($recovery['bag'] ?? 'default');
@endphp
@if(session('status'))
  <div class="toast {{ $pending ? 'toast-warning' : 'toast-ok' }}" role="status" data-toast @if($pending) data-toast-persistent @endif>
    <x-icon :name="$pending ? 'warning' : 'check'" />
    <div>@if($pending)<strong>Saved — cleanup needs attention. Do not repeat this change.</strong>@endif
      <p>{{ session('status') }}</p>
    </div>
    <button type="button" class="toast-x" data-toast-close aria-label="Dismiss notification"><x-icon name="x" /></button>
  </div>
@endif
@if($formErrors->any())
  <div class="toast toast-err" role="alert" data-toast data-error-summary>
    <x-icon name="x" />
    <div>
      <strong>Check the highlighted fields.</strong>
      <ul class="errors">
        @foreach($formErrors->messages() as $field => $messages)
          @foreach($messages as $error)
            <li data-error-field="{{ $field }}">{{ $error }}</li>
          @endforeach
        @endforeach
      </ul>
      @if($recovery)
        <script type="application/json" data-form-recovery>@json($recovery)</script>
      @endif
    </div>
    <button type="button" class="toast-x" data-toast-close aria-label="Dismiss errors"><x-icon name="x" /></button>
  </div>
@endif
