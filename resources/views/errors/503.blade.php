@php
  $code = $code ?? 503;
  $title = $title ?? 'Back soon';
  $explanation = $explanation ?? "We're doing brief maintenance. Nothing is lost — try again in a few minutes.";
  $primaryUrl = $primaryUrl ?? '/';
  $primaryLabel = $primaryLabel ?? 'Try again';
@endphp
@extends('errors.layout')
