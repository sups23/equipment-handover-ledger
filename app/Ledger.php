<?php
declare(strict_types=1);

namespace App;

use Illuminate\Support\Facades\DB;

final class Ledger
{
    public static function member(): object
    {
        $member = Workspace::actor(Workspace::installation());
        abort_unless($member, 403, 'Sign in to your club workspace.');
        return $member;
    }

    public static function loans(object $actor)
    {
        $query = DB::table('loans')->where('club_id', $actor->club_id);
        if ($actor->role === 'borrower') {
            $query->where('borrower_id', $actor->id);
        }
        return $query;
    }

    public static function kit(object $actor, int $id): object
    {
        $kit = DB::table('kits')->where('club_id', $actor->club_id)->find($id);
        abort_unless($kit, 404);
        abort_unless($actor->role === 'custodian', 403);
        return $kit;
    }

    public static function checkout(object $actor, int $kitId, int $borrowerId): int
    {
        return DB::transaction(function () use ($actor, $kitId, $borrowerId) {
            $kit = self::kit($actor, $kitId);
            $borrower = DB::table('members')->where('club_id', $actor->club_id)
                ->where('role','borrower')->find($borrowerId);
            abort_unless($borrower, 404);
            abort_if(self::loans($actor)->where('kit_id', $kitId)->where('state','<>','closed')->exists(), 409, 'Kit already on loan.');
            // Copy the catalogue now; a later kit edit must never change a signed packing list.
            $loanId = DB::table('loans')->insertGetId([
                'club_id' => $actor->club_id, 'kit_id' => $kitId, 'borrower_id' => $borrowerId,
                'snapshot' => $kit->contents, 'state' => 'awaiting',
            ]);
            self::event($loanId, $actor, 'Checked out to '.$borrower->name);
            return $loanId;
        });
    }

    public static function record(object $actor, int $id, string $action, array $input): void
    {
        DB::transaction(function () use ($actor, $id, $action, $input) {
            $loan = self::loans($actor)->find($id);
            abort_unless($loan, 404);
            $rules = ['confirm' => ['borrower','awaiting'], 'return' => ['custodian','confirmed'], 'resolve' => ['custodian','review']];
            abort_unless(isset($rules[$action]), 404);
            [$role, $source] = $rules[$action];
            abort_unless($actor->role === $role, 403);
            abort_unless($loan->state === $source, 409, 'Loan has already changed.');
            switch ($action) {
                case 'confirm':
                    $changes = ['state' => 'confirmed'];
                    $detail = 'Borrower confirmed contents';
                    break;
                case 'return':
                    $expected = json_decode($loan->snapshot, true, flags: JSON_THROW_ON_ERROR);
                    $counts = self::counts($input['counts'] ?? null, $expected);
                    $changes = ['returned' => json_encode($counts), 'state' => $counts === $expected ? 'closed' : 'review'];
                    $detail = $changes['state'] === 'review' ? 'Discrepancy recorded at return' : 'Returned in full';
                    break;
                case 'resolve':
                    $reason = $input['reason'] ?? null;
                    abort_unless(is_string($reason) && trim($reason) !== '' && mb_strlen($reason) <= 300, 422, 'Give a short resolution.');
                    $changes = ['state' => 'closed'];
                    $detail = 'Resolved: '.trim($reason);
                    break;
            }
            self::loans($actor)->where('id', $id)->update($changes);
            self::event($id, $actor, $detail);
        });
    }

    public static function counts(mixed $input, array $expected): array
    {
        abort_unless(is_array($input) && count($input) === count($expected), 422, 'Enter every item count.');
        $counts = [];
        foreach ($expected as $label => $quantity) {
            $value = $input[$label] ?? null;
            abort_unless((is_int($value) || is_string($value)) && preg_match('/^(0|[1-9][0-9]{0,2})$/D', (string)$value), 422, 'Use whole counts from zero to 999.');
            $counts[$label] = (int)$value;
        }
        return $counts;
    }

    private static function event(int $id, object $actor, string $detail): void
    {
        DB::table('events')->insert(['loan_id' => $id, 'actor_id' => $actor->id, 'detail' => $detail]);
    }
}
