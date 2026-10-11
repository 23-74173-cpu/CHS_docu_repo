@php
  $code = $code ?? 404;
  $title = $title ?? 'Page not found';
  $explanation = $explanation ?? "We can't find that page or file. It may have been moved or deleted.";
  $primaryUrl = $primaryUrl ?? '/';
  $primaryLabel = $primaryLabel ?? 'Back to home';
@endphp
@extends('errors.layout')
