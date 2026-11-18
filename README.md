# WordPress editorial AI playground

A local WordPress 7.1.5 install with a portable **Editorial Reviewer** plugin. Editors request feedback on links and newsletter callouts; feedback never edits or publishes the draft.

## Start locally

Requires PHP 8.2+ with SQLite/PDO SQLite, curl, mbstring, DOM and JSON. Tested with PHP 8.5.12. From this repository:

```sh
sh scripts/setup-local.sh
sh scripts/dev.sh
```

Open http://127.0.0.1:8080/wp-admin/ and sign in as `editorial-admin` with the password chosen during setup. Existing local login details are in ignored `.local/login.txt`. Stop the foreground server with Ctrl-C. Setup is repeatable; it will not reset a database. The local runtime suppresses PHP deprecation notices from upstream dependencies, but still reports errors and warnings.

The original `wp-content/database/.ht.sqlite` is preserved. The playground uses `.local/database/playground.sqlite`; backups are in `.local/backups`. Do not run PHP's bare server without the supplied router: it blocks databases, configuration and other private paths. Local configuration is in ignored `wp-config-local.php`. This setup is for loopback development only.

## Try the reviewer

1. Open **Settings → Connectors** and connect the installed **AI Provider for OpenRouter** using your API key. The reviewer is explicitly pinned to `openrouter/free`, with no paid model fallback. Keys belong in Connectors, never source control.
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
python3 tests/router.py
node tests/editor-state.cjs
php -d error_reporting=22527 .local/tools/wp-cli.phar --skip-plugins=ai-provider-for-openrouter eval-file tests/provider-unavailable.php
```

Run these only in this local playground. The provider test substitutes HTTP responses inside that CLI process and never sends a live AI request. It verifies the real WordPress AI Client/provider parsing, unsaved content, malformed/empty/error responses, no retries, and unchanged posts. The fixture is not active in the site. A live request with synthetic article text succeeded through `openrouter/free` on November 18, 2026, returning sourcing and newsletter-placement suggestions. That verifies connectivity, not consistent editorial quality across models.

Core files were checked against WordPress.org's 7.1.5 checksums. SQLite integration and the provider plugins come from the official plugin directory. Existing unrelated plugins remain installed and inactive. Obsolete core files were moved to `.local/backups/obsolete-core` during the upgrade.

The portable code lives in `wp-content/plugins/editorial-reviewer`. Before installing on the team's existing instance, inspect its WordPress/PHP versions, editorial roles, custom blocks and provider policy.

## OpenRouter compatibility adapter

`wp-content/plugins/editorial-reviewer/includes/openrouter-free.php` adapts the core WordPress AI Client for this reviewer only. It supplies the free router's structured-output capabilities, wraps the JSON schema with `name`/`strict`/`schema`, and requires parameter-compatible routing. Authentication comes from the registered OpenRouter provider through Connectors. No third-party provider files are modified. The separately installed WordPress AI plugin keeps its own model settings.

If OpenRouter is disconnected or its provider plugin is inactive, the reviewer reports a setup error; it does not choose another provider or paid model. The single `editorial_reviewer_create_model()` factory is the replacement point for a future provider. Free model availability and response times vary; failures remain visible and are not automatically retried.

References: [Free Router](https://openrouter.ai/docs/guides/routing/routers/free-router), [Structured Outputs](https://openrouter.ai/docs/guides/features/structured-outputs).
