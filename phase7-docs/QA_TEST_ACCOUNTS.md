# UIM QA Test Accounts

These accounts are fictional, synthetic UAT identities. They are used only by
the isolated unified QA environment and must never be used with production or
the retained Phase 2 resources.

## Login and credential handling

All accounts use the shared UAT password stored outside the repository:

- Private handoff: maintained outside the repository in a permission-restricted
  local QA directory.
- Required permissions: directory `700`, credential file `600`
- Retrieve it only in a private shell:

```bash
: "${UIM_QA_SECRET_DIR:?Set this to the private QA secret directory}"
export UIM_QA_HANDOFF_FILE="${UIM_QA_HANDOFF_FILE:-$UIM_QA_SECRET_DIR/credentials.env}"
test -r "$UIM_QA_HANDOFF_FILE"
set -a
source "$UIM_QA_HANDOFF_FILE"
set +a
```

`UIM_QA_SECRET_DIR` and `UIM_QA_HANDOFF_FILE` are local-only settings and must
not be recorded with machine-specific values in this document, source control,
or shared terminal history. The default handoff filename is created by the
guarded provisioning script.

Do not print the environment, password, database passwords, or password hashes.
Browser suites receive `UAT_PASSWORD` from this private handoff. Database
credentials are selected separately by the guarded QA scripts and must not be
copied into this document.

The current working UAT password must not be rotated unless the approved
synthetic fixture set is backed up and a password-repair authorization is
provided. The environment has separate persistent-browser and disposable
browser-write schemas.

## Approved synthetic identities

| Email | Portal / role | Committee assignment or access level | Purpose |
|---|---|---|---|
| `uat.cfim.member@example.test` | Member | CFIM member | CFIM document visibility and member workflow checks |
| `uat.chear.member@example.test` | Member | CHEAR member | Shared-document access and committee scoping |
| `uat.cads.member@example.test` | Member | CADS facilitating officer | CADS workflow authority and final-decision checks |
| `uat.multi.committee@example.test` | Member | CFIM Auditor; CHEAR Facilitating Officer; CADS Project Head | Active-committee switching and multi-committee visibility |
| `uat.cads.secretariat@example.test` | Member | CADS Secretary General / Facilitating Officer | CADS secretariat request and workflow checks |
| `uat.higher.executive@example.test` | Admin | Executive; President | Executive dashboard, committee-request and document oversight |
| `uat.vp.internal@example.test` | Admin | Executive; VP Internal | Executive-role boundary checks |
| `uat.vp.external@example.test` | Admin | Executive; VP External | Executive-role boundary checks |
| `uat.adviser@example.test` | Admin | Adviser | Adviser oversight and authorized admin read access |
| `uat.unassigned@example.test` | Member | No committee assignment | Unassigned-user denial and empty-scope checks |

## URLs and boundaries

- Shared login URL: local UAT host and port from the private environment
- Member landing page after login: `/member/dashboard`
- Admin landing page after login: `/admin/dashboard`

The host and port are for the isolated UAT server only. Member accounts must
not be used to infer admin access from sidebar visibility; authorization is
verified at the route and policy boundaries. Admin accounts retain their
role-specific restrictions, especially the executive and adviser management
surfaces.

## Secure backup and restore

Keep the handoff and any backup in the private QA directory outside the
repository, never inside the repository, `/tmp`, shell history, screenshots,
or reports.

```bash
install -d -m 700 "$UIM_QA_SECRET_DIR/backups"
cp --preserve=mode "$UIM_QA_HANDOFF_FILE" \
  "$UIM_QA_SECRET_DIR/backups/credentials.env"
chmod 600 "$UIM_QA_SECRET_DIR/backups/credentials.env"
```

For a system reinstall, restore the file into the same private directory,
verify ownership and modes, and run the guarded QA preflight before starting
any migration or browser suite. Do not reconstruct credentials from memory.
If the handoff is missing or corrupt, stop and obtain operator authorization
for recovery or credential rotation; do not guess or expose secret values.
