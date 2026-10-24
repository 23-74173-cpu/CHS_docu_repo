# Remaining Work

| Priority | Item | Impact | Owner | Acceptance |
|---|---|---|---|---|
| P2 follow-up | Admin MFA (deferred) | Administrator credential compromise has no second factor | Product/security owner | Complete audited TOTP enrollment, recovery, backup codes, lockout controls, rate limits, and admin recovery; verify with tests |
| P2 cleanup | Reduce 195 Larastan baseline diagnostics | Existing type issues remain hidden by baseline | Engineering | Resolve diagnostics incrementally; baseline count trends down; analyzer remains blocking |
| Staging gate | OAuth, SMTP, queue worker, FrankenPHP, production asset/CSP checks | Integrations/runtime not exercised locally with authorized production-like services | Release owner | Complete runbook checks in authorized staging; collect sanitized evidence |
| P3 deferred | Legacy-null admin retirement and multi-node scaling | Legacy behavior/scaling are outside this P1/P2 remediation | Product/operations | Separate approved plan with migration/rollback and multi-node session/cache design |
