# UIM Agent Tooling Assessment

**Assessment date:** 1 November 2026  
**Scope:** Development-only assistants; nothing is bundled into UIM runtime
dependencies.

| Tool | Official source | State | Decision |
|---|---|---|---|
| Matt Pocock Skills | `github.com/mattpocock/skills` | Existing repository skills were inventoried; no duplicate installation performed | Keep existing skills; install only with separate approval |
| Context7 | `github.com/upstash/context7` | Not installed or invoked | Candidate for version-specific Laravel documentation |
| Chrome DevTools MCP | `github.com/ChromeDevTools/chrome-devtools-mcp` | Not installed or invoked | Candidate for local synthetic browser traces |
| REA | `github.com/morluto/rea` | Not installed or invoked | Hold pending permission/native-tool review |
| Agent Reach | `github.com/Panniantong/Agent-Reach` | Not installed or invoked | Hold pending network and data-handling review |
| CLI-Anything | `github.com/HKUDS/CLI-Anything` | Not installed or invoked | Not required for Laravel QA; hold |
| Replica 11 | Unverified | Not installed | Permanently hold unless an official source is established |

## Required integration boundary

Any future tool integration must use explicit tool identity and operator
authorization, read-only database access by default, exact disposable-schema
guards for destructive operations, redacted logs, surfaced failures, and
attributable audit evidence. Credentials, real-user records, and protected
schemas must never be sent to external tools.

No tool was installed during this audit. The next approval must name the
specific tool, official source/version, permissions, configuration backup, and
rollback plan.

