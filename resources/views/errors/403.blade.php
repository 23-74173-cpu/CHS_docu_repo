@php
  $code = $code ?? 403;
  $title = $title ?? 'Not allowed here';
  $explanation = $explanation ?? "You don't have access to this page. If you think you should, ask an administrator.";
  $primaryUrl = $primaryUrl ?? '/';
  $primaryLabel = $primaryLabel ?? 'Back to home';
@endphp
@extends('errors.layout')
