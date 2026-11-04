# Phase 8 findings

The prior request-card and My Requests work is preserved.
The knowledge graph is absent, so direct scoped source inspection is used.
Known release CI/provider gates remain unresolved; this work cannot authorize a
release. No new transition-phase behavior is in scope.

## Implementation map
- A: `components/topbar`, `components/confirm-modal`, `components/app-shell`,
  `uim-confirm.js`, `PortalIndicators`, NotificationController and notification
  routes own header, confirmation and read state. Read actions retain rows.
- B: member ProfileController/profile/tasks and the two request detail partials;
  reuse `x-page-header` and `editor-tabs.js` rather than new dialog/tab engines.
- C: `_folder-browser`, `_folder-nav`, `document-filter.js`, document detail
  partials and existing workspace CSS own folder context, filters and file UI.
- D: Recent/Starred/Network/Trash in `_folder-nav` are inert spans. Folder pins
  persist via UserPinnedFolder; that does not establish starred-file semantics.
  New persistence/sharing/trash contracts require approval. Existing archive is
  not permanent deletion or a general trash destination.
- Options badges originate in filter-toggle countActive: non-empty sorting/view
  selectors are incorrectly included as active filters. Notification/task counts
  have separate scoped sources and must not be hidden.
- Confirm runtime compares a stack entry object with a modal DOM node during
  delayed focus, so intended initial focus never executes; fix the comparison.
- Member profile editing exists. No admin self-edit route exists; provide only a
  read-only admin self-profile until editing rules are approved.
