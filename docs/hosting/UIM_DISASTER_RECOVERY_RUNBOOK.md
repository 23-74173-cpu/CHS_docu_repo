# CHS SC · UIM — Disaster Recovery Runbook

## Status

**PREPARATION ONLY — NOT HOSTINGER/PRODUCTION-VERIFIED**

Application: CHS SC Unified Internal Mechanism
Production target: Laravel 13 / PHP 8.5 / MariaDB on Hostinger Premium.
Local synthetic recovery uses isolated MySQL 8 containers and is not Hostinger
or MariaDB acceptance.
Scope: Complete loss or replacement of the application server

This document describes the intended recovery procedure.
It does not authorize running restoration against live data.

## 1. Recovery objectives

Recovery Point Objective (RPO): **TBD — Council approval required**

Recovery Time Objective (RTO): **TBD — Hosting and restore testing required**

Backup frequency: **TBD**

Responsible recovery operator: **TBD**

Backup storage owner: **TBD**

No recovery-time or maximum-data-loss guarantee can be
claimed until remote backups and timed restores are tested.

## Local synthetic rehearsal boundary

`scripts/backup/test-synthetic-recovery.sh` is the existing isolated rehearsal:
it generates fictional SQL/files, uses network-disabled disposable MySQL containers
and a local encrypted Restic repository, verifies a manifest and restored document
reference, then removes only its identity-checked synthetic containers and temporary
workspace. It does not use Laravel's real schema, project storage, Hostinger, or
production credentials. Its cleanup is destructive only to those generated temporary
resources; execution still requires explicit scoped authorization. Retain sanitized
results outside Git and do not infer Hostinger acceptance.

## Local synthetic rehearsal result — 30 November 2026

Executed the existing script once after confirming Docker, the already-present `mysql:8.0`
image, and no name collisions. **PASS:** both disposable containers passed network-none,
tmpfs-only, no-bind/no-port/no-mount checks; the manifest verified all 3 payload files;
Restic `check --read-data` found no errors; restored filesystem and manifest matched;
the independent MySQL restore returned the expected fictional document row and its file
reference resolved. Restored 13 files/directories (2.716 KiB). The script reported cleanup
complete; a post-run Docker check found no `uim-c2i` containers. Sanitized command output:
`/tmp/opencode/chs-uim-synthetic-recovery-20261130.log`.

This is only a local synthetic mechanics rehearsal using MySQL 8 and a local Restic
repository. It does **not** verify Laravel's production schema, MariaDB compatibility,
Hostinger, off-host transfer, concurrent-write coordination, approved RPO/RTO, or
production recovery.

## 2. Incident declaration

Examples:
- Complete server or storage failure
- Database corruption
- Loss of uploaded documents
- Compromised hosting credentials
- Unrecoverable application deployment

Before recovery:

1. Record the incident time and suspected cause.
2. Prevent traffic to the failed application.
3. Prevent automated services from creating additional writes.
4. Preserve logs and remaining evidence.
5. Identify the last known-good backup.
6. Obtain authorized approval for recovery.
7. Determine whether credentials may be compromised.

Do not overwrite the original environment during investigation.

## 3. Required recovery materials

- Trusted UIM source-code release or verified commit
- Matching application deployment configuration
- Compatible PHP runtime and required extensions
- Docker Compose and container images
- MySQL-compatible database recovery environment
- Independent Restic backup repository
- Restic repository credentials and encryption key
- Verified database export
- Uploaded private documents and public assets
- Laravel APP_KEY from protected recovery records
- Required SMTP and OAuth configuration
- DNS, TLS and domain-management access
- Application storage and file-permission requirements

Never commit, print, or embed production secrets
inside this runbook or the Git repository.

If the original APP_KEY cannot be recovered, encrypted
Laravel data may become unreadable. Do not silently
generate a replacement for an existing database.

## 4. Establish isolated replacement environment

1. Provision a clean replacement host.
2. Apply operating-system security updates.
3. Install compatible Docker and Compose tooling.
4. Obtain the trusted application release.
5. Confirm application image includes all required
   PHP extensions, including pcntl for worker signals.
6. Configure private environment variables.
7. Restore necessary credentials securely.
8. Block public application traffic.
9. Keep queue workers and scheduler disabled.
10. Verify storage mounts and database persistence.

Do not start public-facing application traffic yet.

## 5. Select and verify backup

1. Authenticate to the independent backup repository.
2. Enumerate available Restic snapshots.
3. Select the authorized last known-good snapshot.
4. Run repository integrity verification.
5. Restore into an empty isolated staging directory.
6. Locate the expected payload and manifest.
7. Verify all SHA-256 manifest entries.
8. Check for missing or unexpected backup files.
9. Confirm database-export format and compatibility.

Do not restore an unverified or ambiguous snapshot.

## 6. Recover database

1. Create a new, isolated MySQL destination.
2. Ensure the database contains no production records.
3. Restore the verified SQL export.
4. Check import exit status and database consistency.
5. Validate expected schema and critical data.
6. Verify committee accounts and authorization data.
7. Confirm document and request relationships.
8. Preserve the original SQL export for investigation.

Do not apply unreviewed migrations or seeders.
Do not import into the existing development/QA database.

## 7. Recover persistent storage

Restore the documented application storage layout:

- storage/app/private/documents
- storage/app/public

Also restore any additional persistent application data
identified by the deployment's verified storage inventory.

Verify file checksums, file ownership, permissions,
and document-to-database references.

Ensure private documents are not exposed through
public web-server paths.

## 8. Restore application runtime

1. Load verified application configuration.
2. Confirm the recovered APP_KEY.
3. Confirm database connection points to the
   replacement recovery database.
4. Confirm correct storage paths.
5. Apply required storage permissions.
6. Verify application startup and health checks.
7. Keep background writers disabled initially.
8. Validate critical authenticated workflows.
9. Review logs for migration, queue, storage and
   authentication failures.

## 9. Acceptance testing

Minimum recovery checks:

- Login and role-based access
- Administrator and committee-member access boundaries
- All ten committee assignments and permissions
- Document inventory and download integrity
- Document authorization / private file isolation
- Committee request histories and statuses
- Council shared documents
- Session and authentication behavior
- Queue and scheduler configuration
- Database and document consistency
- Application error logs and health checks

Perform tests using an explicitly authorized isolated
recovery environment. Avoid test actions that alter
historical records unexpectedly.

## 10. Controlled return to service

Only after acceptance approval:

1. Record the verified restored snapshot identity.
2. Confirm background-writer readiness.
3. Confirm correct network and TLS configuration.
4. Restore services in an approved order.
5. Re-enable public traffic.
6. Monitor errors, queues, scheduled tasks and storage.
7. Record incident resolution and recovery duration.
8. Verify subsequent backups resume successfully.

Do not automatically restore previously stopped
services without reviewing their original state.

## 11. Recovery failure handling

If any recovery check fails:

- Keep the replacement environment isolated.
- Do not direct user traffic to it.
- Preserve logs and failure evidence.
- Do not repeatedly overwrite the same destination.
- Investigate the specific failing recovery stage.
- Select a different backup only with authorization.
- Revalidate database and files together.
- Escalate if encryption credentials or backup history
  are missing or compromised.

## 12. Current verification evidence

Verified in disposable/synthetic exercises:
- Isolated MySQL export-and-restore test
- Encrypted local Restic snapshot creation
- Restic repository integrity verification
- Restored payload SHA-256 verification
- Tampered document rejection
- Disposable Compose service-state restoration

Not yet verified:
- Independent off-host backup retrieval
- Full actual UIM application restore
- Full production database and document consistency
- Worker and scheduler drain under real workload
- Updated deployment image with pcntl
- Replacement-host deployment
- Complete timed RPO/RTO recovery rehearsal
- Disaster recovery under loss of original credentials

## 13. Production verdict

**NO-GO**

This runbook is a prepared recovery procedure,
not proof of operational disaster-recovery readiness.
