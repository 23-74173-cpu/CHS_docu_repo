# Deferred Decisions and Blockers

## Environment blocker

Runtime Phase 4–6 acceptance requires an explicitly authorized disposable MySQL target with:

- a unique `test_uim_*` schema;
- verified server identity and port;
- schema-scoped test account and permissions;
- authorization to run migrations and destructive test lifecycle operations;
- confirmation that no protected or retained fixture schema is reachable;
- credentials supplied outside the repository and omitted from logs.

The available containers (`hilom-db` and `hilom-db-test`) are unrelated to this repository and were not used.

## Council/product decisions

- Retention duration and permanent purge policy.
- Historical-version visibility after revision.
- Archive/reporting expectations and restoration semantics.
- Approval of optional governance features such as templates, saved filters, ownership transfer, or bulk actions.
- Formal client acceptance versus technical verification boundary.

## Scope decisions

No Phase 7, Phase 8, or Phase 9 implementation was started. No optional Phase 6 feature was added.
