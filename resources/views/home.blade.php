@extends('layout')
@section('content')
<h1>{{ $actor->club ?? 'Equipment handover' }}</h1>
@if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
@if($demo)
<form method="post" action="/identity">@csrf
<label>Demo member <select name="member_id">@foreach($members as $member)<option value="{{ $member->id }}" @selected($actor?->id === $member->id)>{{ $member->club }} · {{ $member->name }} ({{ $member->role }})</option>@endforeach</select></label>
<button>Use member</button></form>
@elseif(!$actor)
<form method="post" action="/login">@csrf
<label>Username <input name="username" autocomplete="username" value="{{ old('username') }}" required></label>
<label>Password <input name="password" type="password" autocomplete="current-password" required></label>
<button>Sign in</button></form>
@else
<form method="post" action="/logout">@csrf<button>Sign out</button></form>
@endif
@if($actor)
<h2>Kit catalogue</h2>
@if($actor->role === 'custodian')
<details @if($errors->has('contents') || $errors->has('name')) open @endif><summary>Add a kit</summary>
<form method="post" action="/kits">@csrf
<label>Kit name <input name="name" maxlength="80" value="{{ old('name') }}" required></label>
<label>Kit contents <textarea name="contents" rows="4" maxlength="4000" aria-describedby="contents-format" required>{{ old('contents') }}</textarea></label>
<p id="contents-format">Enter a quantity and item name on each line, for example “2 Battery”.</p>
<button>Create kit</button></form></details>
@endif
@foreach($kits as $kit)
<section><h3>{{ $kit->name }}</h3>
<ul>@foreach(json_decode($kit->contents,true) as $item => $qty)<li>{{ $item }} × {{ $qty }}</li>@endforeach</ul>
@if($actor->role === 'custodian')
@if($borrowers->isNotEmpty() && !$loans->contains(fn($loan) => $loan->kit_id === $kit->id && $loan->state !== 'closed'))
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
