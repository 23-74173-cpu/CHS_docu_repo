# Demo Walkthrough (localhost only)

Fictional demonstration dataset for the CHS SC · UIM member/admin portals.
Everything here uses reserved `.example.test` addresses, `[DEMO]` subjects,
and clearly marked demo files — no real student identities, no real council
documents, no production form, no real emails (log mailer).

## 0. One-time credential setup

The seeder needs a local-only password shared by all demo accounts. It is
never committed (`.env` is gitignored) and never printed:

```sh
# generate and store privately (value is not displayed afterwards)
php artisan tinker --execute='$line = "DEMO_PASSWORD=".bin2hex(random_bytes(24)).PHP_EOL; file_put_contents(base_path(".env"), $line, FILE_APPEND); chmod(base_path(".env"), 0600); echo "DEMO_PASSWORD stored.";'
php artisan config:clear
```

Seed (idempotent — safe to re-run; existing data is never modified):

```sh
php artisan db:seed --class=DemoDataSeeder --no-interaction
```

Requires `DEMO_PASSWORD` (min 8 chars) in your gitignored local `.env`.

Remove only demo rows/files afterwards (never touches legitimate data):

```sh
php artisan demo:remove
```

Log in at `/login` with any address below + the `DEMO_PASSWORD` you stored.
Google sign-in is not used for demo accounts.

For one-click sign-in during demonstrations, set in local `.env` only:

```dotenv
DEMO_LOGIN_SHORTCUTS=true
```

The login page then shows grouped shortcut buttons (Administration, CFIM,
CHEAR, CADS, Cross-committee) with an initials avatar per account. Each
button posts only the account email; the server signs that demo account in
directly when the app runs locally with the flag on. No password ever
appears in the page. The route 404s in any other environment, with the
flag off, or for non-`demo.*` addresses. Keep this flag off outside
localhost demonstrations.

## 1. Demo accounts

| Name | Email | Role / committee | Workflow responsibility |
|---|---|---|---|
| Demo Adviser | demo.adviser@example.test | Adviser (Super Admin) | Emergency overrides, authority config, all areas |
| Demo President | demo.president@example.test | Executive · President | Restricted visibility demo |
| Demo VP Internal | demo.vp.internal@example.test | Executive · VP Internal | Restricted visibility demo |
| Demo VP External | demo.vp.external@example.test | Executive · VP External | Restricted visibility demo |
| Demo Legacy Admin | demo.legacy@example.test | Legacy admin | Sensitive-admin functions |
| Demo CFIM Member | demo.cfim.member@example.test | CFIM · Member | Submits CFIM requests |
| Demo CFIM Project Head | demo.cfim.head@example.test | CFIM · Project Head | Reviews CFIM requests |
| Demo CFIM Facilitating Officer | demo.cfim.officer@example.test | CFIM · Facilitating Officer | Final CFIM decisions |
| Demo CHEAR Member | demo.chear.member@example.test | CHEAR · Member | Submits CHEAR requests |
| Demo CHEAR Project Head | demo.chear.head@example.test | CHEAR · Project Head | Reviews CHEAR requests |
| Demo CHEAR Facilitating Officer | demo.chear.officer@example.test | CHEAR · Facilitating Officer | Final CHEAR decisions |
| Demo CADS Member | demo.cads.member@example.test | CADS · Member | Submits CADS requests |
| Demo CADS Project Head | demo.cads.head@example.test | CADS · Project Head | Reviews CADS requests |
| Demo CADS Facilitating Officer | demo.cads.officer@example.test | CADS · Facilitating Officer | Final CADS decisions |
| Demo Cross-Committee Member | demo.cross@example.test | CFIM + CHEAR · Member | Cross-committee visibility |

## 2. Seeded records

- **Committee requests (16):** per committee (CFIM/CHEAR/CADS) — newly
  submitted, under Project Head review, awaiting Facilitating Officer
  decision, approved, declined — plus one simulated CFIM import
  (`[DEMO] Simulated Google Forms import — CFIM`, source `imported`,
  form id `demo-seed-form`; created locally, never sent anywhere).
- **Guest requests (3):** CHEAR pending review, CHEAR approved with a queued
  document delivery, CADS rejected.
- **Document requests (4):** CHEAR→CFIM pending, CHEAR→CFIM approved
  (share granted), CADS→CFIM declined, CFIM→CHEAR offer accepted.
- **Documents (6):** approved CFIM/CHEAR/CADS files, one restricted ledger
  (admin sharing only), one pending review, one draft, one expired share.
- Council roster entry, workflow authorities, notifications, and full
  activity/audit history for every transition above.

## 3. Scenario A — CFIM budget approval (core workflow)

1. Log in as **Demo CFIM Member** → **Committee Requests** → **CFIM request**.
   Submit a fund request (org, type, amount, description, consent).
2. Log in as **Demo CFIM Project Head** → open the `CR-` modal → **Claim
   and start review**, then **Complete review** assigning the CFIM
   Facilitating Officer with a handoff note.
3. Log in as **Demo CFIM Facilitating Officer** → open the request →
   **Approve** with a note.
4. Expected: status `Approved`, timeline shows submitted → review started →
   review completed → decision, audit history lists each actor, the member
   sees the imported-style decision, and Admin **Analytics** counts one more
   internal CFIM submission with a shorter/longer decision duration.

## 4. Scenario B — CHEAR assistance review

1. **Demo CHEAR Member** submits a CHEAR assistance request.
2. **Demo CHEAR Project Head** claims it and completes review.
3. **Demo CHEAR Facilitating Officer** declines it with a note.
4. Expected: status `Declined`, decision note visible to the member,
   `response_note` preserved in history.

## 5. Scenario C — CADS tracking + secretariat remarks

1. **Demo CADS Member** submits a CADS tracking request.
2. **Demo CADS Project Head** → claim → complete review → **Demo CADS
   Facilitating Officer** approves.
3. Log in as **Demo Adviser** → open the request → add secretariat remarks
   (CADS only).
4. Expected: approval recorded; remarks visible only where permitted.

## 6. Scenario D — cross-committee document sharing

1. **Demo CHEAR Member** → **Requests** → open
   `[DEMO] CHEAR requests the CFIM budget plan` (pending).
2. **Demo CFIM Project Head** → **Requests** → open it → **Approve**,
   selecting `DEMO CFIM Budget Plan 2026`.
3. **Demo CHEAR Member** → **Documents** now lists the shared file; opening
   the CFIM restricted ledger remains blocked (restricted = admin sharing
   only — try approving it to see the refusal).
4. **Demo CADS Member** → **Requests** shows the declined CADS request with
   its reason; no share was created.
5. Expected: shares carry source + expiry; the expired CHEAR→CADS-style
   example grants nothing but stays visible in history.

## 7. Scenario E — simulated import + guest delivery (no Google, no email)

1. **Demo CFIM Project Head** → **Committee Requests**: the
   `[DEMO] Simulated Google Forms import` row shows source `imported` and
   behaves exactly like a real import (same pipeline, receipt, idempotency).
   Advance it through review → decision to prove imports join the normal
   workflow.
2. **Demo CHEAR Facilitating Officer** → **Guest Requests**: the approved
   demo guest request shows its queued delivery grant; the delivery email
   sits in the log mailer (`storage/logs/laravel.log`), never sent.
3. **Demo CADS Facilitating Officer** → **Guest Requests**: the rejected
   demo guest request with its decision note.

## 8. Scenario F — notifications and analytics

1. Log in as each officer account and open the notification bell: claim,
   review, approval, decision, and share events are addressed to the right
   actors only.
2. **Demo Adviser** → **Analytics**: internal vs imported source split
   includes the demo import; decision durations reflect the seeded chain.
3. **Demo Cross-Committee Member** sees CFIM + CHEAR rows but no CADS rows;
   **Demo President** (executive) sees only directly assigned items.

## 9. Permission spot-checks (should all be denied)

- CFIM Member approving their own request → 403.
- CHEAR Member opening a CADS-only request → 404/not visible.
- Any member downloading the restricted ledger via URL → 403/404.
- Re-running the seeder → zero new rows (idempotent; verify with
  `demo:remove --force` + reseed counts if desired).
