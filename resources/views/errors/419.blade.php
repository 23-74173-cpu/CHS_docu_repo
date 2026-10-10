@extends('errors.layout')

@section('extra')
  @if(!empty($intendedPreserved))
    <p class="err-note" style="flex-basis:100%">Signing in takes you back to the page you were on.</p>
  @endif
@endsection
