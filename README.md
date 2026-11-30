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

Open [the club workspace](http://127.0.0.1:8715). Setup generates a local application key, creates a SQLite database and seeds two clubs. Repeating setup preserves existing loans. All identities are fictional and selectable for demonstration. Keep the server bound to loopback. The identity selector is a demo convenience. The separate pilot setup below supports individual credentials and a blank club catalogue.

## Demo the changed packing list

1. Select **North Photo Club · Sam (custodian)**. Check out the field camera kit to Ari. Its checkout snapshot contains one camera and two batteries.
2. Return to **Club workspace**. Edit catalogue counts, change **Battery** to **1** and save.
3. Switch to **Ari (borrower)**. Open the handover and confirm the original two batteries. Switch back to Sam and reopen it.
4. Record one camera and one battery returned. The ledger shows **Review**, with two batteries issued and one returned. Enter a resolution reason such as “Replacement battery supplied” and resolve. Four attributed events remain visible.
5. Switch to **River Film Club · Jules**. The North handover is absent. Visiting its previous link with the River identity returns HTTP 404.

For a fresh demo, set `DB_DATABASE` to a new **absolute** SQLite path in the environment for both the setup and server commands. An exact return closes immediately. A partial return remains active until resolved, preventing another checkout of that kit.

## Onboard a club for a supervised local pilot

Use a fresh SQLite path outside the public directory. Run the following commands in one shell so the server and provisioning commands refer to the same installation. This example assumes the first club receives ID 1. The command prints the actual ID.

```sh
composer install
export DB_DATABASE="$PWD/database/pilot.sqlite"
php setup.php --pilot
php provision.php create-club 'Field Society'
php provision.php add-member 1 custodian 'Morgan' morgan
php provision.php add-member 1 borrower 'Clare' clare
php -S 127.0.0.1:8715 -t public
```

Each member command prints a generated password once. Give each participant only their own credential and keep it out of issue reports and version control. The ledger stores a password hash. An existing demo database can be upgraded by running the normal `php setup.php` again. A pilot requires a separate database. Its stored mode prevents reseeding demo identities or enabling the demo switcher, and changing databases expires the active identity. Web users cannot create a club or grant themselves a role.

1. Sign in as the custodian. Under **Add a kit**, enter its name, then one line per item, such as `1 Spotting scope` and `2 Rain covers`. Quantities range from 1 to 999 at creation. An item label can occur once per kit.
2. Check that kit out to a provisioned borrower. Sign out under **Club workspace**, then ask the borrower to sign in using their own credential and confirm the packing list.
3. Sign back in as the custodian to record the return and any discrepancy. The audit history lists the signed-in actors. Other clubs' members and loans stay outside this workspace.

This pilot setup runs on a supervised local machine. Public deployment, credential recovery and remote invitation delivery are outside this release.

## What was verified

```sh
python3 tests/workflow.py
```

Four HTTP workflow tests passed through the normal Laravel routes using temporary databases and real session/CSRF handling. They exercise checkout, duplicate checkout, confirmation by the wrong role, stale confirmation, incomplete counts, catalogue changes, discrepancy resolution, exact return, subsequent checkout, cross-club reads and writes, and access by an unassigned borrower. Host Chrome also completed the four-event discrepancy workflow and verified the rendered battery row retained the original quantity. Pilot tests additionally checked failed sign-in, the unreachable demo switcher, invalid kit labels, custodian and borrower permissions, club isolation and session invalidation on a database change. Host Chrome completed pilot sign-in, custom kit creation, checkout and a second member's signed confirmation, then signed out. The three-minute demonstration length is a target.

## Pilot protocol

Ask one consenting club custodian and borrower to use fictional kit contents in a supervised session. Each should independently explain what they are confirming. Change the catalogue during the loan and ask the custodian to record a missing accessory. Collect only anonymized notes with permission. For each issue, record the observed action, expected outcome, resulting change and follow-up observation. No pilot participants, feedback or pilot-driven changes have been recorded.

See [release scope](PLAN.md) and [implementation tasks](implementation.md).
