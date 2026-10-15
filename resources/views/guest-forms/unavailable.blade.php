@extends('layouts.base')

@section('title', 'Form not available yet')

@section('body')
<main class="wrap" style="max-width:42rem;padding-top:clamp(3rem,12vh,8rem)">
  <x-ui.card>
    <div class="ui-stack">
      <p class="muted">CHS Student Council</p>
      <h1>Form not available yet</h1>
      <p class="muted">This committee's public request form is not available yet. Please check back later or contact the council.</p>
      <div><a class="btn btn-primary" href="{{ route('home') }}">Back to home</a></div>
    </div>
  </x-ui.card>
</main>
@endsection
