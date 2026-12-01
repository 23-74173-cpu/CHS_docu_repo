<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><meta name="robots" content="noindex,nofollow"><title>UIM receipt confirmation</title><link rel="stylesheet" href="{{ asset('css/ui.css') }}"></head>
<body><main class="stack" style="max-width:36rem;margin:3rem auto;padding:1.5rem">
@if($confirmed ?? false)
<h1>Receipt confirmed</h1><p>Thank you. Your request is now fulfilled.</p>
@else
<h1>Confirm receipt</h1><p>Confirm only after you have received the requested document or tracking number. Opening this page does not confirm receipt.</p>
<form method="POST" action="{{ request()->fullUrl() }}">@csrf<button class="btn btn-primary" type="submit">Confirm receipt</button></form>
@endif
</main></body>
</html>