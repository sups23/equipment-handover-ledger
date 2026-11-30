<?php

use App\Ledger;
use App\Workspace;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\RateLimiter;

Route::get('/', function () {
    $installation = Workspace::installation();
    $demo = $installation->mode === 'demo';
    $actor = Workspace::actor($installation);
    $members = $demo ? DB::table('members')->join('clubs', 'clubs.id', '=', 'members.club_id')
        ->select('members.*','clubs.name as club')->orderBy('members.id')->get() : collect();
    $kits = $actor ? DB::table('kits')->where('club_id', $actor->club_id)->get() : collect();
    $borrowers = $actor && $actor->role === 'custodian' ? DB::table('members')
        ->where('club_id', $actor->club_id)->where('role', 'borrower')->orderBy('name')->get() : collect();
    $loans = $actor ? Ledger::loans($actor)->orderByDesc('id')->get() : collect();
    return view('home', compact('demo','members','actor','kits','borrowers','loans'));
});
Route::post('/identity', function (Request $request) {
    $installation = Workspace::installation();
    abort_unless($installation->mode === 'demo', 404);
    $id = $request->integer('member_id');
    abort_unless(DB::table('members')->where('id',$id)->exists(), 422);
    Workspace::signIn($request, $installation, $id);
    return redirect('/');
});
Route::post('/login', function (Request $request) {
    $installation = Workspace::installation();
    abort_unless($installation->mode === 'pilot', 404);
    $data = $request->validate(['username' => 'required|string|max:48', 'password' => 'required|string|max:128']);
    $attempts = 'pilot-login:'.$installation->instance_key.':'.$request->ip();
    abort_if(RateLimiter::tooManyAttempts($attempts, 10), 429, 'Try again in a minute.');
    $credential = DB::table('credentials')->where('username', trim($data['username']))->first();
    // Use a valid dummy hash to keep the failure path comparable for unknown usernames.
    $dummy = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (!password_verify($data['password'], $credential->password_hash ?? $dummy) || !$credential) {
        RateLimiter::hit($attempts, 60);
        throw ValidationException::withMessages(['username' => 'Check your username and password.']);
    }
    Workspace::signIn($request, $installation, $credential->member_id);
    return redirect('/');
});
Route::post('/logout', function (Request $request) {
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
});
Route::post('/kits', function (Request $request) {
    $actor = Ledger::member();
    abort_unless($actor->role === 'custodian', 403);
    $data = $request->validate(['name' => 'required|string|max:80', 'contents' => 'required|string|max:4000']);
    $counts = App\KitContents::parse($data['contents']);
    DB::table('kits')->insert(['club_id' => $actor->club_id, 'name' => trim($data['name']),
        'contents' => json_encode($counts, JSON_FORCE_OBJECT | JSON_THROW_ON_ERROR)]);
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
