<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Equipment handover ledger</title><link href="/ledger.css" rel="stylesheet"></head>
<body><header><a href="/">Kit ledger</a><span>{{ $actor->name ?? 'Club workspace' }} @if($actor) · {{ ucfirst($actor->role) }} @endif</span></header>
<main>@yield('content')</main></body></html>
