# Task: UIM Migration Release-Safety Review

## Goal
Before any Documents Workspace work: establish whether real development data exists and what it
contains (read-only), compare it with the synthetic rehearsal, root-cause and fix the `000832`
`down()` (1553) defect on isolated disposable DBs only, and produce
`UIM_DOCUMENTS_MIGRATION_RELEASE_SAFETY_RESULTS.md` with a GO/NO-GO verdict. No dev-DB writes,
no resets/migrations on dev, no commit/push/deploy.

## Phases
- [x] Phase A: Read prior evidence; refresh planning files (carried context from the folder-integrity acceptance).
- [x] Phase B: Prove Boost MCP identity, target database, and read-only enforcement with controlled zero-effect probes.
- [x] Phase C: Read-only inspection of the real dev DB (`chs_uim`) — migrations history, folders, documents, indexes, collision probes.
- [x] Phase D: Compare dev DB with rehearsal assumptions; enumerate conflicts/risks (found the applied-vs-repo 000832 divergence and the 1906 write-path blocker).
- [x] Phase E: Reproduce 1553 on a fresh disposable; fix `000832` down() (reorder only); author `000900` normalization; verify the full matrix on MySQL 8.0.45 + MariaDB 13.0.2 (dev-exact) disposables.
- [x] Phase F: Write the release-safety report — verdict **GO** (conditions: deploy of corrections needs authorization).

## Decisions
| Decision | Rationale | Date |
|---|---|---|
| Never trust the Boost label; verify identity + enforcement first with provably-zero-effect probes. | User explicitly demanded tool verification. | 2026-10-30 |
| Only statement-shaped probes with zero-row/no-durable effect were tested (UPDATE-no-op, DO, SET); CREATE/DROP/DELETE shapes never sent. | Do not modify the development database. | 2026-10-30 |
| Spin up a dedicated disposable MariaDB 13.0.2 container (dev-exact version) for verification; never create test schemas on the dev server instance. | "Separately confirmed disposable database" requirement; engine-flavor fidelity. | 2026-10-30 |
| Touch only `down()` of the untracked `000832` (up() byte-identical, diff-verified). | Applied-migration immutability; smallest change. | 2026-10-30 |
| Correct dev's applied stored-generated root_owner_key via NEW evolution migration `000900` (detect → convert → backfill by runtime contract → marker for faithful down()), NOT by rewriting applied 000832 up(). | The applied variant rejects all folder inserts (error 1906) — service writes `root_owner_key` explicitly; conversion unifies semantics with the fresh-environment chain; reversible via marker table. | 2026-10-30 |
| Build the dev-shape replica by temporarily swapping `000832` (restore saved byte-exact afterwards, hash-recorded). | Only way to exercise the applied variant without touching dev; provenance preserved. | 2026-10-30 |

## Errors / Risks
| Issue | Status |
|---|---|
| `000832` down() 1553 (index needed by owner FK). | ROOT-CAUSED + FIXED (reorder); verified on both engines; repro schema preserved. |
| Applied dev variant makes `root_owner_key` STORED GENERATED → service inserts fail 1906 under dev's strict mode. | ROOT-CAUSED; proven on dev-shaped replica; corrected via `000900`; battery green on replica. |
| Engine flavor masked: `application-info` says "mysql" but dev server is MariaDB 13.0.2. | Verified via SELECT DATABASE()/VERSION/@@sql_mode; disposable MariaDB container spun up for exact-version matrix. |
| Dev DB contains data not in the rehearsal? | None: dev rows are a strict subset of rehearsal-covered shapes; collision probe 0/0; orphans 0. |
| `UatAuthorizationTest` unverified (guard) — carried. | Documented; no bypass. |
