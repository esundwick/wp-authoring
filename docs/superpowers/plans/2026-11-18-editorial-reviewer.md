# Editorial Reviewer Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Run an updated local WordPress playground with an editorial review sidebar and configurable review guidance.

**Architecture:** A portable WordPress plugin exposes a permission-checked review endpoint using the core AI Client. The editor sends a snapshot of current draft content and displays validated findings. A separate SQLite database isolates the playground from the existing site's hidden database.

**Tech Stack:** Current stable WordPress, PHP, SQLite integration, WordPress editor JavaScript components, WordPress AI Client and provider connector.

**Spec:** `docs/superpowers/specs/2026-11-18-editorial-reviewer-design.md`

## Global Constraints

- Manual review of block-editor posts and pages; no content mutation or publication.
- Editable administrator guidance; starter examples are not established publication policy.
- Database, credentials, uploads, and backups excluded from Git.
- Use WordPress Connectors for credentials; a real review needs a configured provider.
- Preserve the existing `.ht.sqlite` database and existing plugin files.
- Loopback-only local server, with private database/config paths denied by the router.
- No production deployment, MCP, external fetching, analytics, or shared review history.

## Review Focus

- Hidden database and upload files must never be exposed by PHP's development server: exercise private-path HTTP requests in Task 1.
- Unsaved edits and edits during a request must produce accurate stale-result state: browser checks in Task 3.
- A user who can edit one post must not review another user's restricted post: authorization checks in Task 2.
- Model output may be malformed or hostile HTML: response validation tests and literal-text browser rendering checks in Tasks 2–3.
- Missing keys and provider errors must remain distinguishable from successful empty reviews: endpoint and browser checks in Tasks 2–3.

### Task 1: Updated, isolated local WordPress runtime

**Files:** Update WordPress core and SQLite integration; add `scripts/dev-router.php`, `scripts/dev.sh`, `scripts/setup-local.sh`, `.gitignore` entries, and `README.md`. Adjust `wp-config.php` to read optional local configuration before database setup; ignored `wp-config-local.php` selects the playground database.

**Interfaces:** Local site at `http://127.0.0.1:8080`; WP-CLI available through an ignored project tool download. Separate ignored SQLite location and local credentials. Setup is repeatable and never resets an existing playground automatically.

- [ ] Inspect Git/worktree state, create appropriate isolation, and snapshot existing configuration/database before updates.
- [ ] Obtain the current stable core, compatible SQLite integration, WP-CLI, and official provider plugin from authoritative distributions; record installed versions. Preserve site configuration and wp-content during core replacement.
- [ ] Configure the separate playground database, install WordPress, activate the default block theme and required plugins only, and create a sample draft with links and a newsletter callout.
- [ ] Implement the local router with realpath containment, denial of dotfiles/config/database/private paths, static-file handling, and WordPress fallback routing. Document start/stop and login details without committing secrets.
- [ ] Run core checksum verification, confirm installation/database path, request the homepage/admin/REST routes, and assert sensitive paths return 403 or 404.

### Task 2: Review backend and editable guidance

**Files:** Create `wp-content/plugins/editorial-reviewer/editorial-reviewer.php`, `includes/review.php`, `includes/settings.php`, and `tests/review.php`.

**Interfaces:** POST `/editorial-reviewer/v1/review` consumes `{post_id:int,title:string,content:string}`. Success returns `{findings:[{category:string,passage:string,explanation:string,suggestion:string}]}`. WordPress errors carry appropriate HTTP status. `editorial_reviewer_validate_findings($decoded)` validates provider data. Settings store plain-text guidance via WordPress Settings API.

- [ ] Write tests for unauthenticated and unauthorized access, unsupported post types, content over 100 KB, guidance over 20 KB, malformed JSON, missing fields, more than 20 findings, and strings over 4,000 characters; run to confirm failure before implementation.
- [ ] Implement nonce/capability checks and bounded inputs. Validate post existence/type and `edit_post` permission. Preserve title and serialized nested block content as untrusted review material.
- [ ] Implement the AI Client adapter with structured output, bounded request duration, no tools, and no automatic retry. Validate all returned fields and provide actionable errors without exposing provider internals or credentials.
- [ ] Implement administrator guidance settings with starter link/callout criteria. Explain absent template/dynamic content limitations and avoid invented quotas, URLs, or measured conversion claims.
- [ ] Run the backend tests against WordPress using a controlled provider substitute, explicitly limited to tests. Verify review leaves post content/status unchanged.

### Task 3: Editor sidebar and local demonstration

**Files:** Create `wp-content/plugins/editorial-reviewer/assets/editor.js`, `assets/editor.css`, and update `README.md`.

**Interfaces:** Use WordPress's registered editor components, data store, and apiFetch. Capture title/content/post ID at click time; display results only for their captured post and track changed content. No frontend build dependency is required for the small plugin.

- [ ] Add the sidebar for posts/pages, Review draft action, provider-disclosure copy, loading/error/empty states, limitations, and one-request-at-a-time behavior.
- [ ] Render findings as text. Compare current title/content with the reviewed snapshot and visibly flag outdated feedback. Require a saved post ID before review.
- [ ] Verify browser behavior on the sample draft: unsaved text reaches the request, later edits mark results stale, error recovery works, feedback remains text, and no post changes occur.
- [ ] Configure a real provider through Connectors if credentials are available; otherwise demonstrate the UI and clear setup state, document the remaining credential step, and distinguish test-substitute results from real AI output.
- [ ] Run PHP lint, JavaScript syntax checks, backend tests, and final HTTP/browser smoke checks. Obtain an independent final code review, resolve findings, and leave the local server running with a usable URL and setup instructions.

## Execution

Recommended: native execution in this chat, with one independent final review. The runtime and plugin depend closely on each other; this avoids unnecessary handoffs. User approved native execution. Implementation and automated checks are complete. The sidebar and missing-provider state were verified in the in-app browser; the visual editor iframe remained blank there. Full visual editing and a real AI response still need verification in a normal browser with a configured key.
