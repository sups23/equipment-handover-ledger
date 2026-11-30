<?php

use App\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $members = DB::table('members')->join('clubs', 'clubs.id', '=', 'members.club_id')
        ->select('members.*','clubs.name as club')->orderBy('members.id')->get();
    $actor = $members->firstWhere('id', session('member_id'));
    $kits = $actor ? DB::table('kits')->where('club_id', $actor->club_id)->get() : collect();
    $borrowers = $actor ? $members->where('club_id', $actor->club_id)->where('role', 'borrower') : collect();
    $loans = $actor ? Ledger::loans($actor)->orderByDesc('id')->get() : collect();
    return view('home', compact('members','actor','kits','borrowers','loans'));
});
Route::post('/identity', function (Request $request) {
    $id = $request->integer('member_id');
    abort_unless(DB::table('members')->where('id',$id)->exists(), 422);
    $request->session()->regenerate();
    $request->session()->put('member_id', $id);
    return redirect('/');
});
Route::post('/kits/{id}/checkout', function (Request $request, int $id) {
    $loan = Ledger::checkout(Ledger::member(), $id, $request->integer('borrower_id'));
    return redirect("/loans/$loan");
})->whereNumber('id');
Route::post('/kits/{id}/catalogue', function (Request $request, int $id) {
    DB::transaction(function () use ($request, $id) {
        $actor = Ledger::member();
        $kit = Ledger::kit($actor, $id);
        $counts = Ledger::counts($request->input('counts'), json_decode($kit->contents,true));
        DB::table('kits')->where('club_id', $actor->club_id)->where('id', $id)->update(['contents' => json_encode($counts)]);
    });
    return redirect('/');
})->whereNumber('id');
Route::get('/loans/{id}', function (int $id) {
    $actor = Ledger::member();
    $loan = Ledger::loans($actor)->find($id);
    abort_unless($loan, 404);
    $kit = DB::table('kits')->where('club_id', $actor->club_id)->find($loan->kit_id);
    $borrower = DB::table('members')->where('club_id', $actor->club_id)->find($loan->borrower_id);
    $events = DB::table('events')->join('members', 'members.id','=','events.actor_id')
        ->where('events.loan_id',$loan->id)->where('members.club_id',$actor->club_id)
        ->orderBy('events.id')->get(['members.name','events.created_at','events.detail']);
    return view('loan', compact('actor','loan','kit','borrower','events'));
})->whereNumber('id');
Route::post('/loans/{id}/{action}', function (Request $request, int $id, string $action) {
    Ledger::record(Ledger::member(), $id, $action, $request->only(['counts','reason']));
    return redirect("/loans/$id");
})->whereNumber('id');
