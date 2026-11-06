@php
  $code = $code ?? 503;
  $title = $title ?? 'Service unavailable';
  $explanation = $explanation ?? 'This service is temporarily unavailable. If you submitted a change, check its current state before trying again. Do not repeat an uncertain change.';
  $primaryUrl = $primaryUrl ?? '/';
  $primaryLabel = $primaryLabel ?? 'Back to home';
@endphp
@extends('errors.layout')
