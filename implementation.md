# Technical tasks

## 1. Establish the club boundary

- Seed two organizations with custodian and borrower identities, plus a kit catalogue per organization. Use fictional data and a session-based local demo identity selector. The session determines organization and role on every request.
- Scope lookups by the active member's organization and borrower assignment. Use the same boundary for reads, writes and event history. A foreign loan ID should give the same response as a missing ID.
- Verify by switching clubs and requesting a known loan, then attempting to mutate it. Verify no event or stock count changed.

## 2. Implement the loan state machine

- At checkout, copy item labels and quantities into the loan and append its opening audit event. A uniqueness constraint or atomic guard must keep a kit from being checked out twice while outstanding.
- Let the assigned borrower confirm the displayed snapshot. During the demo change the catalogue quantity of a kit item; the loan must retain its original expected count.
- Accept integer return counts for every snapshotted item. Exact returns close automatically. Mismatches enter review, preserving expected and actual quantities. Resolve only from review, with a nonblank reason. Write each transition and attributed event in the same transaction.
- Test wrong roles, duplicate commands and catalogue edits between checkout and return. Verify the audit chronology on successful and rejected requests.

## 3. Build the local workflow and pilot

- Render scoped kit, loan and event details with Blade. Present only actions available for the current role and state, and enforce the same restrictions on the server. Use CSRF-protected forms for all mutations.
- Supply a reproducible seed/start path and a three-minute demo walkthrough with the sample identities. Record actual checks separately from planned checks.
- Have a consenting custodian/borrower pair run a real handover. Collect anonymized notes about confirmation, item counts and dispute resolution. Track observed issue, chosen change, and follow-up outcome in the README only once observed.

## Commenting

Explain ownership and transactional invariants next to the query or constraint that enforces them. Document why item history is snapshotted at checkout and why stale transitions are rejected. In tests, describe the real-world failure and assert its externally visible effects. Keep routine getters, forms and framework conventions self-explanatory. In review comments, identify the affected role, current state, attempted operation and expected evidence.

## 4. Onboard the first pilot club

- Split schema installation from demo seeding. Store a fixed mode and installation identifier in SQLite. Preserve prior demo data on setup and refuse to repurpose an existing database as a pilot. Verify a demo setup command against a pilot cannot recreate demo access.
- Add operator-only CLI provisioning for a named club, custodian and borrower. Generate a separate credential for each member, persist its password hash, and issue both membership and credential in one transaction. Expose login/logout with form protection and throttle failed sign-ins.
- Bind the session to its database installation. Derive role, borrower assignment and club from the server-side membership. Protect direct URLs and reject the demo identity endpoint in pilot mode. Test a foreign club, a logged-out borrower and an old session presented after a database change.
- Provide a custodian form for a kit name and counted item lines. Validate labels and quantities before writing the kit. Use the established checkout snapshot and audit flow for that new kit. Verify in Chrome with separate custodian and borrower sign-ins, and keep real pilot feedback pending until a participant actually provides it.
