@extends('layout')
@section('content')
<a href="/">Club workspace</a>
<h1>Handover #{{ $loan->id }}</h1>
<p>{{ $kit->name }} · Borrowed by {{ $borrower->name }} · <strong>{{ ucfirst($loan->state) }}</strong></p>
<h2>Checkout snapshot</h2>
<table><thead><tr><th>Item</th><th>Issued</th><th>Returned</th></tr></thead>
<tbody>@foreach(json_decode($loan->snapshot,true) as $item => $qty)<tr><th scope="row">{{ $item }}</th><td>{{ $qty }}</td><td>{{ json_decode($loan->returned ?? '{}',true)[$item] ?? 'Pending' }}</td></tr>@endforeach</tbody></table>
@if($actor->role === 'borrower' && $loan->state === 'awaiting')
<form action="/loans/{{ $loan->id }}/confirm" method="post">@csrf<button>Confirm received contents</button></form>
@elseif($actor->role === 'custodian' && $loan->state === 'confirmed')
<h2>Record return</h2><form action="/loans/{{ $loan->id }}/return" method="post">@csrf
@foreach(json_decode($loan->snapshot,true) as $item => $qty)<label>{{ $item }} returned <input name="counts[{{ $item }}]" type="number" min="0" max="999" required></label>@endforeach
<button>Record counts</button></form>
@elseif($actor->role === 'custodian' && $loan->state === 'review')
<form action="/loans/{{ $loan->id }}/resolve" method="post">@csrf
<label>Resolution reason <input name="reason" maxlength="300" required></label><button>Resolve discrepancy</button></form>
@endif
<h2>Audit history</h2><ol>@foreach($events as $event)<li>{{ $event->detail }} · {{ $event->name }} <small>{{ $event->created_at }}</small></li>@endforeach</ol>
@endsection
