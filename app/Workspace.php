<?php
declare(strict_types=1);
namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Workspace
{
    public static function installation(): object
    {
        return DB::table('installation')->where('id', 1)->firstOrFail();
    }

    public static function actor(object $installation): ?object
    {
        // An earlier demo session can contain a member ID also used in a separate pilot database.
        if (session('instance_key') !== $installation->instance_key) return null;
        return DB::table('members')->join('clubs', 'clubs.id', '=', 'members.club_id')
            ->select('members.*','clubs.name as club')->where('members.id', session('member_id'))->first();
    }

    public static function signIn(Request $request, object $installation, int $memberId): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(['instance_key' => $installation->instance_key, 'member_id' => $memberId]);
    }
}
