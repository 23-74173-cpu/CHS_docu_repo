# CHS SC · UIM — Backup and Disaster Recovery

Status: DESIGN ONLY — NOT PRODUCTION READY
Phase: 7.5
Target: Laravel 13 / MySQL 8 / Docker Compose

## Verified baseline

- GitHub Actions: PASS
- AMD64 Docker build: PASS
- Storage permissions: PASS
- Synthetic encrypted archive rehearsal: PASS
- Isolated MySQL dump/restore: PASS
- Production recovery: NOT VERIFIED

## Persistent resources

- MySQL: uim_mysql
- Laravel storage: uim_storage
- Private documents: storage/app/private/documents
- Public uploads: storage/app/public
- Other application-managed persistent files:
  inventory required before final coverage approval

Database records, document versions, requests,
access grants and associated binaries must remain
consistent after restoration.

## Backup consistency requirements

1. Prevent new application writes.
2. Drain or safely stop running queue jobs.
3. Stop scheduled mutation jobs.
4. Confirm in-flight writes have completed.
5. Establish a verified recovery boundary.
6. Capture the MySQL database and file data.
7. Verify database and document references.
8. Encrypt with authenticated encryption.
9. Verify hashes and an integrity manifest.
10. Transfer a verified copy off-host.
11. Restore normal services only after checks.

Exact coordination commands remain unimplemented.
Do not assume maintenance mode alone stops writes.

## Recovery requirements

- Restore only into explicitly authorized targets.
- Never overwrite existing databases by default.
- Verify backup authenticity before extraction.
- Restore compatible application code and schema.
- Restore documents and public uploads.
- Protect APP_KEY and other secrets separately.
- Reconcile document references and stored files.
- Verify roles, downloads and private-file access.
- Validate queue and scheduler recovery.
- Record recovery test evidence.

## Operational safeguards

- No destructive database commands.
- No automatic production restoration.
- No secrets committed to Git.
- No unverified off-host backup assumptions.
- No automated deletion without retention safeguards.
- No production deployment before acceptance.

## Outstanding work

- Complete persistent-data inventory
- Write-coordination implementation
- Authenticated encrypted backup scripts
- Separate encryption key management
- Off-host destination and retention
- Backup monitoring and alerts
- Full isolated restore rehearsal
- ARM64 runtime verification
- Institutional approval and recovery ownership

Deployment verdict: NO-GO.

## Stage C2b — Integrated Recovery Evidence

Date: November 1, 2026
Result: PASS — synthetic environment only

Verified:
- Isolated MySQL 8 fixture creation
- Transactionally consistent logical export
- Encrypted Restic snapshot
- Full repository data integrity check
- Exact filesystem restoration
- Independent MySQL restoration
- Database-to-document reference resolution
- Cleanup of disposable test resources

Limitations:
- No concurrent writes were present.
- Actual UIM schema was not restored.
- Production Compose volumes were not accessed.
- Off-host backup storage was not tested.
- Live application recovery remains unverified.

Next: Stage C2c — guarded write coordination
and production backup integration.

Deployment verdict: NO-GO.
