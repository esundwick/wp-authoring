# Internal Guides implementation plan

Goal: provide in-tool how-to guides with a single Save action, managed by administrators and read-only for Editors. Editors retain standard WordPress Post authoring permissions. Reuse WordPress's existing Editor role; no user accounts or passwords are created.

Architecture: standalone plugin with a nonpublic custom post type, block editor, capability-protected REST controller and an admin guide library. Separate guide capabilities from Posts. Preserve WordPress auto-drafts/autosave internally, but explicit saves are immediately available. No featured image, scheduling or draft workflow is presented. Public URLs, search and feeds must not reveal guides.

- [x] Add integration tests proving role boundaries, API access, save/trash behavior and exclusion from public surfaces; observe failure before implementation.
- [x] Register the type and role capabilities; add the admin library, reading view and simplified editor.
- [x] Activate locally after backing up SQLite, run integration tests and inspect the actual admin UI as administrator and Editor.
- [x] Document usage and limitations; review the diff and run relevant existing checks.

Review focus: anonymous REST collections/items; logged-in users without guide access; Editor mutations including autosaves/deletes; autosaves never publishing unfinished content; direct public queries and REST search; ordinary Post drafts retain their existing behavior. Uploaded media retains WordPress's normal attachment access rules.

Verification: guide integration, autosave, editor-state, anonymous HTTP, PHP/JS syntax, existing reviewer, existing editor-state and router checks passed. Browser verified administrator Save and simplified settings, guide library and reading view, Editor read-only view and denied editing URL. Temporary browser-test accounts and content were removed. Database backup retained in ignored `.local/backups/`.
