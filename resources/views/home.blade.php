@extends('layout')
@section('content')
<h1>{{ $actor->club ?? 'Equipment handover' }}</h1>
<form method="post" action="/identity">@csrf
<label>Demo member <select name="member_id">@foreach($members as $member)<option value="{{ $member->id }}" @selected($actor?->id === $member->id)>{{ $member->club }} · {{ $member->name }} ({{ $member->role }})</option>@endforeach</select></label>
<button>Use member</button></form>
@if($actor)
<h2>Kit catalogue</h2>
@foreach($kits as $kit)
<section><h3>{{ $kit->name }}</h3>
<ul>@foreach(json_decode($kit->contents,true) as $item => $qty)<li>{{ $item }} × {{ $qty }}</li>@endforeach</ul>
@if($actor->role === 'custodian')
@if(!$loans->contains(fn($loan) => $loan->kit_id === $kit->id && $loan->state !== 'closed'))
<form action="/kits/{{ $kit->id }}/checkout" method="post">@csrf
<label>Borrower <select name="borrower_id">@foreach($borrowers as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select></label>
<button>Check out kit</button></form>
@endif
<details><summary>Edit catalogue counts</summary><form action="/kits/{{ $kit->id }}/catalogue" method="post">@csrf
@foreach(json_decode($kit->contents,true) as $item => $qty)<label>{{ $item }} <input name="counts[{{ $item }}]" type="number" min="0" max="999" value="{{ $qty }}" required></label>@endforeach
<button>Save catalogue</button></form></details>
@endif</section>
@endforeach
<h2>Handovers</h2><ul>@forelse($loans as $loan)<li><a href="/loans/{{ $loan->id }}">Handover #{{ $loan->id }}</a> · {{ ucfirst($loan->state) }}</li>@empty<li>No handovers yet.</li>@endforelse</ul>
@endif
@endsection
