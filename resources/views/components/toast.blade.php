{{--
  Styled flash messages. Renders session('status') as success and $errors as
  error toasts. Auto-dismisses after 6s (see public/js/uim-confirm.js);
  each toast also has a manual close button.aria: success = role="status",
  errors = role="alert".
--}}
@if(session('status'))
  <div class="toast toast-ok" role="status" data-toast>
    <x-icon name="check" />
    <span>{{ session('status') }}</span>
    <button type="button" class="toast-x" data-toast-close aria-label="Dismiss notification"><x-icon name="x" /></button>
  </div>
@endif
@if($errors->any())
  <div class="toast toast-err" role="alert" data-toast>
    <x-icon name="x" />
    <span>
      <ul class="errors">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </span>
    <button type="button" class="toast-x" data-toast-close aria-label="Dismiss errors"><x-icon name="x" /></button>
  </div>
@endif
