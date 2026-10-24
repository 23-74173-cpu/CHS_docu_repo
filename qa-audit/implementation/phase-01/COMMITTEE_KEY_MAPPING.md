# Committee Key Mapping

## Canonical registry

`config/committees.php` separates stable operational keys from presentation
labels. `app/Services/CommitteeRegistry.php` is the only canonical lookup.

| # | Stable key | Abbr | Configured name | Kind | Demo | Public directory mapping |
|---:|---|---|---|---|---|---|
| 1 | `cfim` | CFIM | Committee on Financial Integrity and Management | `funds` | No | `cfim` |
| 2 | `chear` | CHEAR | Committee on Honing and Enhancing Artistry and Representation | `assistance` | No | `chear` |
| 3 | `cads` | CADS | Committee on Academic Documents and Support | `tracking` | No | `cads` |
| 4 | `demo-cams` | CAMS | Demo / Unverified Committee Slot 04 (CAMS) | `tracking` | Yes | `directory-01` |
| 5 | `demo-caress` | CARESS | Demo / Unverified Committee Slot 05 (CARESS) | `tracking` | Yes | `directory-02` |
| 6 | `demo-cast` | CAST | Demo / Unverified Committee Slot 06 (CAST) | `tracking` | Yes | `directory-03` |
| 7 | `demo-ccape` | CCAPE | Demo / Unverified Committee Slot 07 (CCAPE) | `tracking` | Yes | `directory-04` |
| 8 | `demo-cdrrm` | CDRRM | Demo / Unverified Committee Slot 08 (CDRRM) | `tracking` | Yes | `directory-05` |
| 9 | `demo-core` | CORE | Demo / Unverified Committee Slot 09 (CORE) | `tracking` | Yes | `directory-06` |
| 10 | `demo-csdg` | CSDG | Demo / Unverified Committee Slot 10 (CSDG) | `tracking` | Yes | `directory-07` |

The three real keys are unchanged. The seven provisional public directory
records remain presentation-only and are not silently repurposed as trusted
operational IDs. `directory_id` is a deliberate, replaceable presentation
mapping.

## Loading and fail-closed rules

- `committees.operational` is always loaded.
- `committees.demo` is loaded only when `committees.allow_demo` is true.
- `allow_demo` defaults to true only when `APP_ENV` is `local` or `testing`;
  it defaults to false in production. The isolated UAT process explicitly sets
  `UIM_ALLOW_DEMO_COMMITTEES=true`.
- `CommitteeRegistry::all()` filters entries that are malformed, disabled, or
  missing required fields.
- Unknown keys, empty keys, and demo keys while demo is disabled are not known.
- A request submission for an unknown/disabled key is `404`; a known key with
  no configured eligible authorities is a validation error, not a submission.
- A demo-disabled key cannot be used to create an assignment, authority,
  request, picker option, or committee context.

## Kinds and forms

- `funds` and `assistance` keep the existing CFIM/CHEAR payloads.
- `tracking` is the shared project-tracking payload used by CADS and the seven
  demo slots.
- The member request picker lists all submission-enabled registry entries. The
  request form displays the registry abbreviation/name and a
  `DEMO / UNVERIFIED` warning for demo entries.
- Guest-facing request forms and CADS tracking remain limited to the three real
  committees. Demo slots are internal-only.

## Future reconciliation

When official names, abbreviations, and stable keys for slots 4–10 are
approved:

1. Replace the demo config entries with verified `operational` entries; do not
   reuse the `demo-*` keys as if they were official.
2. Map each new key to the approved public directory record.
3. Create active Project Head reviewer and Facilitating Officer approver
   authorities with separate people.
4. Migrate or archive demo requests/assignments deliberately; never run
   `DemoCommitteeSeeder` against production.
5. Remove `UIM_ALLOW_DEMO_COMMITTEES` from production and verify demo keys are
   unknown there.
