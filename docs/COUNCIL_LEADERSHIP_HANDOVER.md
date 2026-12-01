# Council leadership handover procedure

This is a manual annual/transition checklist using current UIM controls. It does not add a council-term module, move records between years, or delete accounts/history.

## Before the change

1. Confirm incoming and outgoing people against the council's approved roster. `CouncilRosterEntry` is a contact directory, not an account or authority grant.
2. Confirm the existing member/admin account identities. Do not create a duplicate account or infer identity from matching email alone.
3. Schedule changes so incoming coverage is in place before outgoing assignments or authority are removed.

## Apply existing controls

1. **Member committee assignments:** use Admin → Member accounts to activate incoming committee/position assignments and deactivate outgoing assignments. Confirm committee scope and operational position; assignments do not themselves grant Facilitating Officer or reviewer authority.
2. **Workflow authorities:** use Admin → Committee workflow authorities to set the authorized review/approval actors for each committee. Confirm the assigned active committee membership still satisfies the existing eligibility rules.
3. **Administrator scope:** use Admin → Administrator access to grant the incoming Adviser/Executive scope and remove the outgoing scope. Preserve the single-Adviser and unique-executive-position constraints. A persisted scope change revokes the target administrator's session; no-op scope saves retain current revocation behavior.
4. **Verify access:** inspect the current assignments and authority set, then test representative allowed/denied actions through an approved test environment. Keep role/policy checks authoritative; hidden navigation is not access control.
5. **Keep history:** retain existing users, request/document ownership, activity, and audit history. Record the handover date and approved roster outside credentials or sensitive password material.

## Important limitation

Assignment changes change authorization scope but do not provide a dedicated account suspension or guaranteed immediate member-session revocation control. Administrator scope changes do revoke admin sessions; member deletion also revokes a session but is destructive and must **not** be used as an offboarding shortcut. If immediate non-destructive member logout is required, obtain separate approval for that narrowly scoped control. No term archive, annual reset, or retention change is implied.
