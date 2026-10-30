# Findings — Migration Release-Safety Review (final state)

## Baseline / Method
- HEAD `a6260474b660dd3948809b3047f61b2c24732f91`; all 78 worktree entries preserved (one more than the 77 in the folder-integrity phase: new `000900` migration).
- Boost `database-query` verified before trust: SELECT allowed; UPDATE-no-op / DO / SET / EXPLAIN-UPDATE all rejected pre-protocol by a static write-sniffer; no persistent pooled sessions (probe variable didn't leak). Dev identity: `chs_uim`, `chs_app@localhost`, port 3306 → **MariaDB 13.0.2**, NOT MySQL (`application-info`'s "mysql" claim is wrong in flavor). Dev sql_mode includes STRICT_TRANS_TABLES.

## Dev DB reality (read-only inventory, re-verified at end: 49 migrations / batch 20 / 11 folders — untouched)
- Real data: 19 users (13 member/6 admin), 12 active assignments, 9 documents (7 approved/1 pending_review/1 draft) + 9 versions + 3 shares + 39 activities + 16 status histories, 2 committee requests, 4 guest requests. Folder rows: 11 active roots only (cfim/chear/cads + 7 demo-* + shared; owner NULL, rok 0, no children/archived/personal/placements). No orphans anywhere. `000832` APPLIED (batch 20); `001000` NOT applied.
- Collision probe with the exact 001000 hash expression: 0 colliding groups on active AND full table → pending 001000 accepts dev data.

## Applied-vs-repo divergence (the core finding)
- Dev applied variant of 000832 (batch 20): `root_owner_key GENERATED ALWAYS AS (coalesce(parent_id, owner_id, 0)) STORED`. Worktree 000832 (untracked): plain column + backfill 0 (MySQL-8 errno-1215 workaround). Byte-shape replica of the applied variant verified as a `SHOW CREATE TABLE` match.
- **1906 blocker (proven)**: every folder insert writes `root_owner_key` (FolderService 55/96, Provisioner 49/72) → QueryException 1906 under dev strict mode on the stored column; personal provisioning broken TODAY on dev. Proven on replica, then proven FIXED (probe created the root after 000900).
- Prior disposables had run the worktree variant → applied-variant shape never tested until this review.

## Corrections (all in untracked files; up() of 000832 untouched — diff-verified)
- `000832` down() reorder fix (dropConstrainedForeignId('owner_id') first) → 1553 eliminated; verified rollback --step=3 on fresh MySQL 8.0.45 AND MariaDB 13.0.2 chains (001000 ↓, 000900 no-op ↓, 000832 ↓, then forward re-apply).
- NEW `2026_10_30_000900_normalize_root_owner_key_column.php`: information_schema detection; generated → drop composite/colummn, re-add plain, backfill by tree-root inheritance COALESCE(owner_id,0) via temporary stage table (6 depth expansions), recreate composite; plain envs no-op; empty marker table created ONLY on conversion paths so down() faithfully restores the stored-generated column where one existed (verified: down()/up() cycle on dev replica), and ordering guards refuse to run while 001000's sibling_key exists.
- Verification matrix summary: full chains forward on both engines; 000900 conversion on dev replica + probe + **PersonalFolderTest+FolderDmsTest 43/43 (294 assertions) green on the converted dev-shaped MariaDB replica and on the final-files MySQL schema**; 000900 down/up fidelity cycle; backfill values sanity (11 roots → 0).
- Environments (new, disposable, preserved): `uim-mariadb-release-safety` container (mariadb:13.0.2, port 3312, private volume + creds in /tmp/opencode/uim-mysql-verification/) with schemas `test_uim_release_safety_mariadb`, `test_uim_release_safety_devreplica`, `test_uim_release_safety_mariadb_final`; MySQL container 3311 schemas `test_uim_release_safety_20261030` (1553 repro state) and `test_uim_release_safety_fix_20261030`. Temp file swap restored byte-exact (backup hash recorded; diff shows only down() lines).

## Carried from the folder-integrity phase
- 001000 verified (19/19 + 154/154 battery + SQL probes + concurrency race); archived-personal restore policy gap; `UatAuthorizationTest` unverified; personal repair of 000832 now superseded by the deeper findings above.

## Open items / recommendations
- Deploy authorization needed: `000900` then `001000` on dev (order enforced), plus post-deploy fingerprint + smoke test. Until then dev's folder write path stays 1906-blocked (no data harm).
- Commit the corrected chain (currently untracked); reconcile any other checkouts holding the original stored-variant file.
- Docs/AGENTS say "MySQL" but the dev/test server (3306) is MariaDB 13.0.2 — future verification containers should state the dialect; this review's MariaDB matrix closes the flavor gap for the current chain.
- Product gates unchanged (OPEN_DECISIONS.md; archived-personal restore policy).
