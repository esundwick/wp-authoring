# WordPress editorial AI playground

A local WordPress 7.1.5 playground for editorial workflows inside the block editor.

- **Editorial Reviewer:** editors request feedback on links and newsletter callouts; feedback never edits or publishes the draft.
- **OpenRouter routing:** the reviewer and supported native AI text tools share configurable free/paid routing.
- **Internal Guides:** administrators write and save guides; Editors read and search the admin-only library while retaining their normal Post permissions. See the [Internal Guides README](wp-content/plugins/internal-guides/README.md) for activation, access rules, and tests.

## Technical handoff

Start with [AGENTS.md](AGENTS.md) for project decisions and resuming work on `main`. See [the agent handoff](docs/technical/README.md) for architecture, API contracts, shared routing, local operations, test coverage, and continuation notes.

## Start locally

Requires PHP 8.2+ with SQLite/PDO SQLite, curl, mbstring, DOM and JSON. Earlier checks used PHP 8.5.12; verify the installed runtime. Node and Python 3 are needed for the frontend-state and router tests.

**Existing installation:** first check http://127.0.0.1:8080/wp-admin/. If the site is not running, start it from the repository root:

```sh
sh scripts/dev.sh
```

**First-time setup:** read [local development](docs/technical/local-development.md), then run:

```sh
sh scripts/setup-local.sh
sh scripts/dev.sh
```

Setup preserves an existing database, but activates Editorial Reviewer and the OpenRouter provider, switches the theme to Twenty Twenty-Five, and seeds the example draft if absent. It does not activate Internal Guides or the native AI plugin; enable those under Plugins when needed. Avoid rerunning setup merely to restart the server.

Open http://127.0.0.1:8080/wp-admin/ and sign in as `editorial-admin` with the password chosen during setup. Existing local login details may be in ignored `.local/login.txt`; setup does not create that file. Stop the foreground server with Ctrl-C. Setup is repeatable; it will not reset a database. The local runtime suppresses PHP deprecation notices from upstream dependencies, but still reports errors and warnings. Its 60-second PHP execution budget allows the full 45-second AI request timeout.

The original `wp-content/database/.ht.sqlite` is preserved. The playground uses `.local/database/playground.sqlite`; backups are in `.local/backups`. Do not run PHP's bare server without the supplied router: it blocks databases, configuration and other private paths. Local configuration is in ignored `wp-config-local.php`. This setup is for loopback development only.

## Try the reviewer

1. Open **Settings → Connectors** and connect the installed **AI Provider for OpenRouter** using your API key. This key handles free requests. If you want to enable paid requests, open **Settings → OpenRouter Routing** from the Connectors screen, add a paid-route key, and choose the routing order.
2. Open the draft **How a community garden takes root** under Posts.
3. Click the **Editorial Review** toolbar icon, then **Review draft**.
4. Read the passage, explanation and suggested change. Apply any edits yourself; changed content marks old feedback as out of date.
5. Refine the starter policy under **Settings → Editorial Review**.

The review includes current unsaved text. New drafts must be saved once. Reviews are session-only and limited to posts/pages, 100 KB of block content, a 4 KB title and 20 KB of guidance. Rendered shortcodes, dynamic blocks and template-injected callouts are outside the review. Newsletter advice is contextual editorial judgment, not measured conversion optimization.

If the in-app browser shows a blank visual-editor canvas, open the same local URL in your normal browser. The sidebar itself and provider-configuration error state were verified in the in-app browser; its blob-based editor iframe did not display during testing.

## Validation

```sh
php -d error_reporting=22527 tests/review.php
php -d error_reporting=22527 tests/provider.php
php -d error_reporting=22527 tests/openrouter-fallback.php
python3 tests/router.py
node tests/editor-state.cjs
php -d error_reporting=22527 .local/tools/wp-cli.phar --skip-plugins=ai-provider-for-openrouter eval-file tests/provider-unavailable.php
```

Run these only in this local playground. The provider test substitutes HTTP responses inside that CLI process and never sends a live AI request. It verifies the real WordPress AI Client/provider parsing, unsaved content, malformed, empty and error responses, and unchanged posts. The fallback test checks both routing orders, both credentials, and the free-only default. The fixture is not active in the site. A live request with synthetic article text succeeded through `openrouter/free` on November 18, 2026, returning sourcing and newsletter-placement suggestions. That verifies connectivity, not consistent editorial quality across models.

Core files were checked against WordPress.org's 7.1.5 checksums. SQLite integration and the provider plugins come from the official plugin directory. Existing unrelated plugins remain installed and inactive. Obsolete core files were moved to `.local/backups/obsolete-core` during the upgrade.

Project-owned plugins live in `wp-content/plugins/editorial-reviewer` and `wp-content/plugins/internal-guides`. The installed OpenRouter provider also contains project-specific routing settings in `wp-content/plugins/ai-provider-for-openrouter/src/routing-settings.php`; preserve those changes during upstream updates. Before installing on the team's existing instance, inspect its WordPress/PHP versions, editorial roles, custom blocks and provider policy.

## OpenRouter routing

| Mode | Behavior |
| --- | --- |
| Free first, with optional paid fallback | Uses the Connectors key with `openrouter/free`. Saving a paid-route key enables a single fallback to `openrouter/auto` on eligible failures. Remove that key to restore free-only operation. |
| Paid first, with free fallback | Uses the paid-route key with `openrouter/auto` first. On eligible failures it tries `openrouter/free` once with the Connectors key. Both fields must be configured. |

A new or upgraded installation defaults to **Free first**. OpenRouter allows multiple keys in the same account, with a spending limit per key. You can also enter the same standard key in both fields. The route determines whether a request can spend credits. Auto Router charges at the selected model’s rate. See the [OpenRouter key setup](https://learn.openrouter.ai/courses/first-request/create-an-api-key) and [Auto Router pricing](https://openrouter.ai/openrouter/auto).

## OpenRouter compatibility adapter

`wp-content/plugins/editorial-reviewer/includes/openrouter-model.php` adapts the core WordPress AI Client for this reviewer and the explicitly integrated WordPress AI text tools. It declares structured-output capabilities, wraps the JSON schema with `name`/`strict`/`schema`, and requires parameter-compatible routing. The connector owns the routing settings and provides the primary WordPress credential for free calls. All 17 current text-producing WordPress AI tools use this adapter through one shared handler in `includes/ai-routing.php`. This includes title/excerpt/slug/meta description, translation/resizing/summarization/classification, comment analysis/replies, editorial notes/updates, type-ahead, revision summaries, container labels, image prompts and alt text. Image generation and speech retain their own providers because the free router returns text only.

The reviewer reports setup errors when the connector or a required key is missing. The adapter can attempt the other configured route once for authentication, credit, availability, rate-limit, or network failures within the original request budget. See the [technical routing guide](docs/technical/openrouter-routing.md) for the full conditions.

References: [Free Router](https://openrouter.ai/docs/guides/routing/routers/free-router), [Structured Outputs](https://openrouter.ai/docs/guides/features/structured-outputs).

### Editorial Notes connection fix (November 19, 2026)

The message “Editorial notes generation failed” came from the AI plugin’s structured-output capability check, even though the saved OpenRouter connection worked. The compatibility hook now supplies the shared adapter to Editorial Notes as well as the custom reviewer. Reload the editor before retrying. For a quick check, review one block first; a full-document review can issue many free-tier requests. Test the integration with `php -d error_reporting=22527 tests/editorial-notes.php` when the AI plugin and Editorial Notes feature are enabled.

### Shared text routing

The integration applies to the installed AI plugin's supported text prompt-builder hooks and our reviewer, not every arbitrary third-party AI plugin. It overrides these tools' model preferences with the selected OpenRouter route and preserves their prompts and output schemas. Plain text, JSON with or without a schema, and text-plus-image input are supported. No new features are automatically enabled.

New upstream tools require adding their text ability slug to `editorial_reviewer_ai_text_abilities()` after confirming their output type. Unknown tools are intentionally left alone. All routed tools share a maximum 45-second timeout (shortened when needed to finish before PHP’s execution limit) and 4,000-token output cap. Free models can still be rate-limited or unavailable. Incomplete responses are rejected centrally, including plain-text translations and rewrites; use a smaller selection when the output cap is reached.

Run `php -d error_reporting=22527 tests/ai-routing.php` to check all 17 installed builders and request formats using the HTTP fixture. No live requests are made by this test.

Recognized provider timeouts now return a specific timeout message (HTTP 504); rate limits return separate guidance (HTTP 429). The primary attempt and any fallback share the 45-second request window.
