# UIM — Off-host Backup Policy

Status: PREPARATION ONLY. Production execution remains disabled.

## Destination

Production backups must be stored on infrastructure independent
of the UIM application server.

Candidate types:
- Restic over SFTP to a separately managed backup host
- Restic to an appropriately secured object-storage repository

No provider or endpoint has been selected.

## Encryption and access

- Use encrypted Restic repositories.
- Keep passwords and recovery credentials outside Git.
- Prefer restrictive permissions on credential files.
- Restrict repository access to the backup identity.
- Protect an independent, securely stored recovery-key copy.
- Do not print credentials into terminal logs or reports.

## Retention baseline

Initial proposal, subject to council approval:
- 7 daily backups
- 4 weekly backups
- 3 monthly backups

Never run `restic forget --prune` against a real repository
until retention and independent recovery have been verified.

## Verification

- Verify repository access and integrity.
- Restore to an isolated destination.
- Verify database and filesystem manifests.
- Test recovery with original host unavailable.
- Record last successful backup and restore test.
- Alert on missing or failed backups.

## Outstanding dependencies

- Remote storage provider and account
- Approved spending and data-handling policy
- Actual off-host credentials
- Verified write-free application backup window
- Deployment image runtime verification
- End-to-end production recovery rehearsal

Verdict: NO-GO for live remote backups.
