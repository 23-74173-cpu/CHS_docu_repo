# Security and RBAC Regression

- UAT Playwright matrix passed for CFIM, CHEAR, CADS, multi-committee, CADS Secretariat, executive, VP internal, VP external, Adviser, and unassigned member. Direct route responses were asserted: authorized pages 200 and unauthorized routes 403; details in `evidence/logs/browser-uat-roles.log`.
- Committee workflow browser test uses distinct Project Head reviewer and Facilitating Officer approver fixtures. It submits, claims, completes review, and records a separate approval; `evidence/logs/browser-committee-requests.log`.
- Document approval/sharing and guest signed-flow UI checks passed in `document-workflow`, `committee-request-details`, and `guest-requests` suite logs.
- Existing policies, CSRF, signed links, private storage, and single active session code were not weakened.
- Client manually verified authenticated navigation across port-8000 sections after the schema/cache repairs. This is client-observed, not an automated route-matrix result.
- Normal `chs_uim` migration took place only after a verified pre-migration backup and explicit user approval. No row-count changes were observed in affected tables.
- Client-observed manual verification: client reports port-8000 authenticated navigation healthy after schema and cache remediation. This is recorded separately from automation; automated session-based testing against normal accounts was not performed.
