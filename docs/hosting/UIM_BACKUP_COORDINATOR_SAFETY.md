# UIM Backup Coordinator — Safety Contract

Status: DESIGN ONLY — NOT EXECUTABLE
Phase: 7.5 / Stage C2f

## Preconditions

- Explicitly identified deployment and Compose project.
- No active production backup already running.
- Verified database and persistent-volume mappings.
- Verified backup encryption credentials.
- Adequate temporary and destination storage.
- Independently protected application secrets.
- Confirmed local document storage configuration.
- Confirmed maintenance-window authorization.

## Write-quiescence boundary

1. Block new application writes and uploads.
2. Allow active HTTP requests to finish.
3. Drain queue workers or safely preserve unfinished jobs.
4. Pause the scheduler and verify scheduled jobs finished.
5. Verify no remaining write-capable application processes.
6. Keep MySQL online for the logical database export.
7. Capture MySQL and filesystem data without allowing
   application writers to resume between them.

A Docker stop request alone does not prove all writes
have stopped. Background jobs and external writers
must also be accounted for.

## Backup capture

- Export a transactionally consistent MySQL dump.
- Include all required persistent application files.
- Verify dump success and file coverage.
- Capture both resources in one Restic snapshot.
- Include a manifest and application revision.
- Protect the backup with Restic encryption.
- Never package production secrets in ordinary
  application backups.

## Recovery from failure

- Record original service states before maintenance.
- Never restart services merely because a backup
  command exited; first assess capture state.
- Restore intended service availability after
  safe completion or a documented abort.
- Distinguish backup failure from restore failure.
- Never automatically restore into production.
- Never remove existing backups during failure cleanup.
- Report any service that could not be restarted.
- Retain failure evidence without exposing secrets.

## Verification

- Verify repository and snapshot metadata.
- Perform periodic complete data integrity checks.
- Restore into independently authorized disposable
  environments.
- Verify database/document references.
- Verify private document access restrictions.
- Verify account roles and request workflows.
- Verify scheduler and queue functionality.
- Record RPO, RTO and test results.

## Unresolved prerequisites

- Runtime verification of Docker image with pcntl.
- Application-specific graceful shutdown test.
- Validated write-quiescence implementation.
- Full persistent-resource inventory.
- Off-host backup destination and credential policy.
- Backup retention and monitoring.
- Institutional recovery ownership approval.

Deployment verdict: NO-GO.
