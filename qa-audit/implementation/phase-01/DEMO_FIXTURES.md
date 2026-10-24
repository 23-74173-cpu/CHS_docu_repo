# Demo Fixtures

## What is seeded

`database/seeders/DemoCommitteeSeeder.php` creates synthetic accounts for every
configured committee. It is deterministic and idempotent (`updateOrCreate`).

| Fixture group | Count | Purpose |
|---|---:|---|
| Adviser / super admin | 1 | `demo.adviser@example.test`, role admin, `admin_role=adviser`; can view readiness and configure authorities |
| Per-committee member | 10 | One ordinary member per committee |
| Per-committee reviewer | 10 | `Project Head` assignment plus active review authority |
| Per-committee approver | 10 | `Facilitating Officer` assignment plus active approval authority |
| Multi-committee user | 1 | `demo.multi.committee@example.test`; assigned `demo-cams`/Member and `demo-cast`/Facilitating Officer, but not an authority, so it can switch context without bypassing review/approval eligibility |
| Unassigned user | 1 | `demo.unassigned@example.test`; no committee access |
| **Total demo users** | **33** | |

Across all ten committees this yields **32 demo assignments** and **20 demo
workflow authorities** (one reviewer and one approver per committee). The
reviewer and approver for each committee are different people. The seeder does
not change the existing `UatTestSeeder` counts; both seeders are run by
`scripts/uat.php seed`.

The demo catchment is `@example.test` only. Names begin with `Demo Committee`
or `Demo`, for example `Demo Committee 04 Reviewer`. No real student, officer,
or council identity is represented.

## Provenance markers

- Explicit `demo` flag in every registry entry.
- Explicit `DEMO / UNVERIFIED` label in the admin readiness page, member picker,
  and request form.
- `demo.` email prefix on every demo account plus the reserved `.example.test`
  domain.
- Names and emails are generated from the committee slot/key, not copied from
  a real roster.
- The seeder is guarded and is never run by production commands.

No `is_demo` database column was added. Provenance is carried by the registry
flag, the reserved naming/domain convention, and the guarded seeder. A future
schema marker is a recommended hardening step, not a prerequisite for this
guarded UAT phase.

## Seeding guard

`DemoCommitteeSeeder` aborts unless all of the following are true:

- `APP_ENV=testing`
- default connection is MySQL
- configured and actual database name are both `chs_uim_test`
- `committees.allow_demo` is true
- `config('uat.password')` is a string of at least 16 characters

The UAT password comes from the private `.env.uat` file via
`scripts/uat.php`. It is not hardcoded in source and is not printed by the
seeder, the smoke script, or this report.

## Commands

```bash
# Rebuild the isolated test database, then seed only in guarded UAT:
APP_ENV=testing php artisan migrate:fresh --force
php scripts/uat.php seed

# Serve the guarded app on 127.0.0.1:8001:
php scripts/uat.php serve
```

`php scripts/uat.php seed` runs `UatTestSeeder` and then
`DemoCommitteeSeeder`. Running it twice keeps the same fixture counts:

- users `43` (`10` UAT + `33` demo)
- assignments `39` (`7` UAT + `32` demo)
- authorities `22` (`2` UAT CADS authorities + `20` demo authorities)
- requests `3` (UAT fixtures only)

CADS shows two reviewers and two approvers in UAT because the existing UAT
fixture and the demo fixture both configure that committee. They are distinct
people; production authority selection remains a deliberate onboarding step.

## Cleanup / safety

- Demo fixtures exist only in `chs_uim_test`; they are disposable.
- `migrate:fresh` is allowed only against the guarded test database.
- Do not run this seeder in staging or production.
- Do not treat the demo password or session cookie as a production credential.
