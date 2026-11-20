# UIM client demo data guide

**Status: source preparation only. Do not run.** No database, storage, account, queue,
mail, or session changes have been made. The current Phase 8.9/8.10 handoffs require
independent environment acceptance and separate execution approval.

## What the prepared entry point does

`ClientDemoSeeder` is an explicit wrapper around the existing `DemoDataSeeder`; it is
not included by `DatabaseSeeder`. It checks for the exact `testing` environment,
`uim_client_demo_disposable` MySQL schema, matching active schema, array sessions/cache,
sync queue, log mail, and an isolated local documents root and manifest path. It then
delegates the synthetic workflow fixtures to the existing seeder. The reusable source
is in [DemoDataSeeder.php](../../database/seeders/DemoDataSeeder.php).

That fixture set currently covers approximately:

| Area | Approximate seeded records |
|---|---:|
| Demo users | 18 (5 admin personas, 12 committee roles, 1 cross-committee member) |
| Committee assignments / workflow authorities | 14 assignments; 6 authorities |
| Committee requests | 15 internal stage examples across five months plus 1 simulated import |
| Documents | 36 across CFIM, CHEAR, and CADS; all six supported statuses; 39 versions on a fresh target, including 3 controlled revision cycles |
| Document workspace folders | 9 committee folders plus 1 Council Shared child folder; 1 explicit expiring Council Shared committee grant when no matching grant exists |
| Document access requests | 4 (pending, approved, declined, and accepted offer) |
| Document shares | Approximately 4 (including separate explicit document grant and one expired share) |
| Guest requests / roster | 3 requests and 1 roster entry |
| Guest delivery | 1 approved-request delivery grant when the service permits it |
| Public CMS | Up to 5 supported content keys, with synthetic published content and a distinct footer draft, only for keys absent from the target |

Counts are approximate because the workflow services create history rows and reruns
reuse keyed fixtures. The document rows are distributed across six prior calendar
months; committee and document request histories span approximately five months.
Analytics totals and month buckets come from those persisted rows and activities.
Activities created through workflow services are explicitly synthetic demo events;
they do not represent real council decisions or activities. The explicit document
share and folder grant are independent: access to Council Shared never grants access
to a document. Identities and records carry Demo labels and use reserved `example.test`
addresses; CMS contact uses `example.invalid` and no real contact directory keys.

## Execution requirements

Before execution, an owner must independently verify and accept a fresh disposable
application and database, separate disposable private document storage, isolated
sessions/cache/queue/notifications/mail, synthetic-only configuration, and the exact
target. Explicitly confirm it contains no valuable/shared data and obtain the applicable
Phase 8.9 QA and database approvals. A source guard is not that acceptance. Do not use
the current UAT, historical QA, production, or ordinary development database. Do not
provision or alter accounts in the current environment.

The wrapper expects these runtime settings in the approved isolated process:

- `APP_ENV=testing`, MySQL database name `uim_client_demo_disposable`, and a matching
  `DB_DATABASE`.
- Queue `sync`, session/cache `array`, mail `log`.
- `documents` local disk rooted at `storage/app/private/client-demo-documents`.
- `DEMO_PASSWORD` supplied privately by the operator; it is never committed or printed.
- `DEMO_MANIFEST_PATH` set to the absolute path resolved by
  `storage_path('app/private/client-demo-manifest.json')` in the isolated application.

The above are technical preconditions only; they do not authorize provisioning or a
run. The wrapper does not prove the isolation of the host, database grants, network,
notifications, or document storage. Those require independent acceptance.

### Owner-run command — NOT YET AUTHORIZED

Only after all approvals and target checks, an authorized owner may run:

```sh
php artisan db:seed --class='Database\Seeders\ClientDemoSeeder' --no-interaction
```

Do not run this command as part of source review. It has not been run here.

## Secure demo accounts

The fixture generator creates named `Demo …` accounts and hashes the single private
`DEMO_PASSWORD` value. It does not print that value. The operator must generate and
deliver credentials through an approved private channel, require rotation before any
external use, and disable/remove these accounts when the disposable presentation
environment is retired. Login shortcuts remain controlled separately and are never
enabled in production. Do not use real student identities, Google accounts, or contact
details.

## Verification and cleanup

After separately approved execution, the owner can sign in using synthetic roles and
inspect the dashboards, committee workflow queues, document requests, guest request
queue, and activity records. Use the [presentation scenarios](UIM-CLIENT-PRESENTATION-SCENARIOS.md)
as the walkthrough. Runtime verification is not completed by this source change.

Source preparation now makes the remover include manifest-listed folder rows, folder
grants/activities, and CMS rows, and it checks the manifest format and recorded database.
This is not runtime verified or authorized for use. Cleanup must be separately reviewed
and approved; no reset, drop, migration, or cleanup command is authorized here.

## Existing development database: not enabled

The current `ClientDemoSeeder` remains restricted to the exact disposable testing schema.
The direct `DemoDataSeeder` local `chs_uim` path now fails closed unless the in-memory
`demo.existing_target_approval_validated` value is true; no environment variable enables
it and no verifier currently sets it. `chs_uim_test` and the guarded unified QA path retain
their existing checks. No existing local development database has been inspected, approved, or enabled. Do not
add its name to the allowlist or set an environment flag to bypass that guard. This
source work does not yet provide an independent approval issuer/verifier, a transactional
record ownership ledger, or atomic database/file rollback. Consequently the JSON manifest
is useful for review and guarded cleanup but is not sufficient proof of ownership after a
process crash, manifest tampering, partial run, or legacy run. Format 1 manifests are
refused by the new seed path; they are not converted automatically.

Before existing-schema support can be considered, require all of the following: an owner
selects the exact local target; an independently approved read-only target identity and
collision report are captured; a trusted approval verifier binds that target, source
revision, collision report and backup receipts; record ownership is committed durably with
created rows; all filesystem writes are collision-safe and recoverable; and database plus
private-storage restore is verified. No such approval authority or runtime integration is
currently provisioned. The existing disposable-database protections remain active.

### Collision behavior in prepared source

Demo account email, assignment/authority, fixture folder, committee/document/guest request,
roster, expired-share, document-hash, and demo document/attachment path collisions are
checked against the format 2 manifest in the current source. Matching fixture rows not
listed there abort rather than being updated or treated as owned. Some workflow-created
activity/history rows are not individually recorded, so this is not a complete ownership
ledger or cleanup guarantee. The mail sink and queue are forced to `log` and `sync` during the seeder
run, then restored. These are source-level safeguards, not proof that every notification
channel or host service is isolated. CMS keys already present remain preserved by
create-only behavior.

The manifest is written atomically after the database transaction, not in the same
transaction. A process or filesystem failure between commit and manifest replacement can
leave created rows/files without ownership evidence. Cleanup removes only listed IDs/files
and refuses older manifest formats, but it cannot safely discover or remove unlisted
orphans. Therefore the prepared cleanup is not a guarantee against partial-run residue.
Never hand-edit a manifest to claim ownership.

### Required backups and remaining approval boundaries

Before any future authorized run, take a consistent MySQL backup and a separate backup of
the effective private `documents` storage root, including a manifest copy. Coordinate or
quiesce writers so the two snapshots correspond; verify each backup can be restored to an
isolated destination. The backup must be held outside the application storage tree. No
backup was inspected or made in this task.

Still required: trusted approval issuer/verifier and review; exact target selection and
read-only collision preflight; a transactional ownership/recovery design; isolated mail,
queue, notification and private-storage acceptance; verified MySQL and file backups;
applicable Phase 8.9 approvals; and separate explicit authorization for any migration,
seeding, cleanup, or runtime verification. This document grants none of those permissions.

## Known fixture limitations

This reuses the existing demo fixture implementation to avoid duplicating workflow
rules. CMS seeding uses create-only behavior: if a supported key already exists, its
content is preserved and that key receives no demo replacement. In particular, an
environment prefilled by `SiteContentSeeder` will keep those existing values. Folder
and grant rows are recorded in the demo manifest, and the remover now includes manifest-
listed folder and CMS rows. Cleanup remains unverified and incomplete when activity/history
rows or files are left unlisted after a partial run. The dataset does not cover every supported access-grant
expiry/revocation state, an announcement module, or procurement as a distinct request
kind (there is no separate implemented kind). Do not describe those gaps as populated
features in a client walkthrough.
