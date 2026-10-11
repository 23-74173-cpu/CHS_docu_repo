@php
  $code = $code ?? 401;
  $title = $title ?? 'Sign in required';
  $explanation = $explanation ?? 'You need to sign in to see this page.';
  $primaryUrl = $primaryUrl ?? '/login';
  $primaryLabel = $primaryLabel ?? 'Sign in again';
@endphp
@extends('errors.layout')
