# Known Limitations — Phase 2–3

Date: 2026-10-24

## Policy and product scope

1. **Council Shared policy is provisional.** The implementation uses
   deny-by-default explicit grants, with view and manage separated. Final membership,
   grant authority, and sharing rules require council sign-off.
2. **Grants exist at the Council Shared root only.** Child folders inherit the root
   grant. There is no child-level grant UI, per-folder owner, or per-folder grant
   delegation.
3. **Any active committee member can organize that committee's folders.** This is the
   agreed shared-team model, not per-folder ownership. It should be revisited if the
   council wants folder-level custodianship.
4. **Demo committees remain synthetic.** The seven `demo-*` roots are labelled
   `DEMO / UNVERIFIED` and appear only when `committees.allow_demo` is true. They are
   not evidence of real council onboarding.
5. **Production root provisioning is config-time.** The migration provisions roots
   for the committee config present at migration time. A later committee-config change
   needs a deliberate provisioning run (`FolderProvisioner::ensureAll()` or an
   equivalent command); request-time side effects are intentionally avoided.

## Data and operations

6. **No recursive permanent deletion.** Only archive/restore or delete-empty is
   supported. There is no bulk delete, bulk move, bulk upload, or folder download.
7. **Folder metadata is not recoverable after a full folder-migration rollback.**
   Rolling back drops custom folders, grants, and folder activity. Documents, binaries,
   statuses, and shares remain. Production rollback needs a backup and maintenance
   decision.
8. **Unknown-committee documents remain unfiled.** The backfill only files documents
   whose committee key is known at migration time. They fail closed for folder-scoped
   discovery.
9. **Root provisioning is application-idempotent but not protected by a dedicated
   root uniqueness constraint.** Sibling names are constrained by
   `(parent_id, name_normalized)`; root rows have a null parent, so concurrent
   provisioning relies on `FolderProvisioner` checks and normal migration/seeder
   execution.
10. **Grant rows rely on application serialization.** `FolderService::grant()` locks
    the shared root and updates an existing subject grant, but there is no database
    unique constraint on `(folder_id, user_id, committee_key)`.
11. **The grant user picker is capped at the first 100 users.** Larger deployments
    need a searchable picker or directory lookup; the server still validates every
    selected user ID.
12. **Folder activity UI is a recent-8 disclosure.** It is not a full audit browser,
    export, or retention policy. Folder activity survives folder deletion with a null
    folder pointer, but there is no UI for deleted-folder activity.
13. **Folder events do not send notifications.** Grant, archive, and move actions are
    audited but do not queue mail/database notifications.

## Verification

14. **Two Playwright suites were not run.** `accessibility-responsive.mjs` and
    `responsive-layout.mjs` require `UAT_PASSWORD`, which was not available without
    reading `.env.uat` (forbidden). The full aggregate `npm run test:browser:full`
    therefore was not run; the relevant individual suites were run instead.
15. **No true multi-process concurrency stress test.** Transactions, row locks,
    stale-writer rejection (409), and forced-audit-failure rollback are covered, but
    OS-level lock scheduling and high-contention behavior were not load-tested.
16. **Screen-reader audit is not included.** The folder suite checks keyboard focus,
    labels, responsive overflow, and reduced motion; it is not a manual NVDA/VoiceOver
    pass.
17. **Production deployment assumptions are not exercised.** No staging/production
    target was available. The private disk remains the existing single-node
    configuration; folder moves never move bytes, so cross-process storage behavior is
    unchanged.

## Out of scope

- Real council onboarding or public membership changes.
- Final shared-area policy sign-off.
- Production rollback execution.
- Commits, pushes, deployments, or live email.
