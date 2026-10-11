@php
  $code = $code ?? 500;
  $title = $title ?? 'Something went wrong';
  $explanation = $explanation ?? "Sorry — something broke on our side. We've logged the problem and will look into it.";
  $primaryUrl = $primaryUrl ?? '/';
  $primaryLabel = $primaryLabel ?? 'Back to home';
@endphp
@extends('errors.layout')
