# Equipment handover ledger

## User and smallest release

A club custodian hands a camera kit to a borrower. Both need a record of what left the storeroom and what came back. A catalogue correction after checkout must never erase a missing item from an active loan. The release covers two synthetic clubs, two roles, one kit per club and a complete checkout, confirmation, return and resolution timeline.

## Architecture and milestones

1. Use Laravel with Blade and SQLite. Bind an explicitly selected demo member to a server-side session. Scope every loan, catalogue and history query to memberships. Restrict each command by role and borrower assignment.
2. Freeze the kit contents at checkout. Store returned quantities and immutable event records alongside each state transition inside one transaction. Allow one outstanding checkout per kit.
3. Demonstrate a catalogue edit during a loan, then return one item short and resolve it with a reason. Test cross-club reads, commands and stale submissions. Invite a club to pilot only after the local flow is verified.

## Acceptance

A borrower can review their checkout items and confirm once. A custodian can record the return against the original snapshot and resolve a discrepancy. The timeline preserves the original kit, counts, actor, time and reason through a catalogue change. A member of the second club cannot read or mutate the first club's loan. Target demonstration length is under three minutes after setup. A real pilot and resulting product changes require actual participants.

## Supervised pilot release

An operator creates a fresh club workspace and individual accounts locally. Each custodian can enter a kit's actual composition. The pilot database records its installation mode, and the browser session binds to that installation. The existing demo stays available separately. Acceptance covers password-based login, a custodian-created multi-item kit, confirmation by a distinct borrower and attributed audit events. Collect participant observations only after a real session.
