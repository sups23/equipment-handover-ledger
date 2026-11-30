# Equipment handover ledger

A club custodian checks out a kit, the assigned borrower confirms its contents and the custodian records the return against the original packing list. A catalogue correction during a loan is the failure case. The audit trail records who confirmed, which counts were returned and how a discrepancy was resolved.

## Start locally

Use PHP 8.2+ with PDO SQLite and the extensions reported by Composer. From this directory run

```sh
composer install
composer check-platform-reqs
php setup.php
php -S 127.0.0.1:8715 -t public
```

Open [the club workspace](http://127.0.0.1:8715). Setup generates a local application key, creates a SQLite database and seeds two clubs. Repeating setup preserves existing loans. All identities are fictional and selectable for demonstration. Keep the server bound to loopback. The identity selector is a demo convenience. Real membership authentication and a deployment review are prerequisites for a shared pilot.

## Demo the changed packing list

1. Select **North Photo Club · Sam (custodian)**. Check out the field camera kit to Ari. Its checkout snapshot contains one camera and two batteries.
2. Return to **Club workspace**. Edit catalogue counts, change **Battery** to **1** and save.
3. Switch to **Ari (borrower)**. Open the handover and confirm the original two batteries. Switch back to Sam and reopen it.
4. Record one camera and one battery returned. The ledger shows **Review**, with two batteries issued and one returned. Enter a resolution reason such as “Replacement battery supplied” and resolve. Four attributed events remain visible.
5. Switch to **River Film Club · Jules**. The North handover is absent. Visiting its previous link with the River identity returns HTTP 404.

For a fresh demo, set `DB_DATABASE` to a new **absolute** SQLite path in the environment for both the setup and server commands. An exact return closes immediately. A partial return remains active until resolved, preventing another checkout of that kit.

## What was verified

```sh
python3 tests/workflow.py
```

Two HTTP workflow tests passed through the normal Laravel routes using temporary databases and real session/CSRF handling. They exercise checkout, duplicate checkout, confirmation by the wrong role, stale confirmation, incomplete counts, catalogue changes, discrepancy resolution, exact return, subsequent checkout, cross-club reads and writes, and access by an unassigned borrower. Host Chrome also completed the four-event discrepancy workflow and verified the rendered battery row retained the original quantity. The three-minute demonstration length is a target.

## Pilot protocol

Ask one consenting club custodian and borrower to use fictional kit contents in a supervised session. Each should independently explain what they are confirming. Change the catalogue during the loan and ask the custodian to record a missing accessory. Collect only anonymized notes with permission. For each issue, record the observed action, expected outcome, resulting change and follow-up observation. No pilot participants, feedback or pilot-driven changes have been recorded.

See [release scope](PLAN.md) and [implementation tasks](implementation.md).
