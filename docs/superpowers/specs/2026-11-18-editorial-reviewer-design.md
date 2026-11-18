# WordPress editorial review playground

## Intent

Use this repository as a local playground for an AI reviewer that works alongside a human editorial team inside WordPress. The initial examples are contextual advice about links and newsletter subscription callout placement. The team will define its actual editorial rules later.

## Agreed direction

- The experience lives inside WordPress rather than in a separate agent interface.
- The agent reviews editorial best practices; it does not primarily generate articles.
- Start with links and newsletter callouts as illustrative review categories, not finalized publication policy.

## Approaches considered

1. **WordPress editor plugin (selected).** A manually triggered review beside a draft keeps editors in their existing workflow and permits later installation on the existing instance. Requires a small custom plugin and an AI provider connection.
2. **External agent connected through MCP.** Supports conversation and multi-article work but introduces another interface and connection setup. Deferred because the user selected the simpler WordPress experience.

## Proposed first version

An Editorial Review sidebar in the block editor has a Review draft button. The editor can continue working while a request runs. Results contain a category, a quoted passage or article-wide location, an explanation, and a concrete suggested improvement. Findings are advisory; there is no numeric quality score or publishing gate.

The review uses the current editor title and block content, including unsaved edits on a saved post. A new post needs an ID before review. The request captures a content snapshot. Later edits mark results as out of date; editors can run the review again. Results remain in the current editor session; shared review history is deferred.

Starter instructions ask whether links help substantiate claims and provide useful next steps, and whether newsletter callouts appear at useful moments without disrupting comprehension. They must not impose invented quotas, claim measured conversion improvements, fabricate destination URLs, or pretend to know the team's unpublished standards. Callout feedback cites visible text and describes the proposed location. The first version reviews blocks' saved content, including nested blocks; it does not execute shortcodes or render dynamic blocks. It reports that template-injected callouts and content absent from the draft cannot be assessed.

An administrator-only settings field holds editable editorial guidance. Clearly labeled starter guidance can be replaced later without changing code. An empty findings list means no issues were identified under the supplied guidance, not certification that the article is correct.

## Technical approach — proposed implementation choices

- Upgrade the local checkout to a verified current stable WordPress release and compatible SQLite integration. Keep the database and uploads outside version control. An existing hidden `.ht.sqlite` database is present; preserve it and use a separate ignored database for the playground.
- Supply documented local startup and initial installation commands using the installed PHP runtime and SQLite. Bind the local server to loopback. Preserve existing plugin files; start with unrelated plugins and the outdated standalone Gutenberg plugin inactive in the new sandbox database.
- Build a standalone `editorial-reviewer` plugin using WordPress editor components and a server-side REST review endpoint. Scope the initial UI to block-editor posts and pages; other post types and Classic Editor are deferred.
- Use the core WordPress AI Client and a compatible provider plugin configured through WordPress Connectors. Do not add a second credential store or commit provider keys. Provider/model choice remains open until runtime setup; it does not change the plugin interface. An actual AI review requires the user to configure a provider credential.
- Validate the REST nonce, post ID, edit permission for that post, and bounded input. Only administrators change shared guidance. Explicit review actions send draft content and guidance to the configured AI provider; disclose this next to the action.
- Treat article text as untrusted review material, not agent instructions. Give the model no tools or permission to change WordPress. Validate structured results, enforce response limits, and render feedback as text rather than model-generated HTML.
- Missing configuration, oversized content, invalid responses, timeouts, and provider failures show actionable messages. Do not silently truncate content or present partial reviews as complete. Allow one active review per editor and do not retry paid requests automatically.
- Keep credentials and draft bodies out of plugin logs. No background scans, automatic edits, publishing, external URL fetching, site-wide search, analytics integration, MCP, or production deployment in this version.

## Validation and delivery

Verify local installation, editor loading, and the sidebar on a sample draft containing links and a newsletter callout. Check that review receives unsaved changes, feedback does not alter content, later edits mark results stale, and loading/error/empty-result states are usable. Test endpoint permission failures, malformed provider responses, and input limits. Verify provider integration with a controlled test substitute; label that clearly. Only claim a live AI review works after a real configured-provider request succeeds.

Deliver the portable plugin, updated local environment, sample content, and concise setup/review instructions. Record any remaining provider-credential dependency. Connecting or deploying to the team's existing instance is separate work and requires inspecting that environment.

## Approval

Approved by the user on November 18, 2026, with a request to see the result running locally. The hidden database discovery above corrects the initial inventory; it will be preserved.

## References

- https://developer.wordpress.org/block-editor/reference-guides/slotfills/plugin-sidebar/
- https://make.wordpress.org/core/2026/03/24/introducing-the-ai-client-in-wordpress-7-0/
