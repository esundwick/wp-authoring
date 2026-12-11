# Local setup and troubleshooting

[Handoff index](README.md)

## Prerequisites and startup

Use this repository's loopback playground only. PHP >=8.2 requires SQLite/PDO SQLite, curl, mbstring, DOM, and JSON; the earlier runtime was tested with PHP 8.5.12. Node and Python 3 run the small frontend-state/router checks. WP-CLI is downloaded by setup if absent.

From the repository root:

```sh
sh scripts/setup-local.sh
sh scripts/dev.sh
```

Open `http://127.0.0.1:8080/wp-admin/`. Setup prompts for a password on first install; it does not automatically create `.local/login.txt`. That ignored file contains credentials from the existing local session if present. Never copy its contents into source-controlled documentation.

Setup writes `wp-config-local.php` only when absent, runs core installation only if needed, activates `editorial-reviewer` and `ai-provider-for-openrouter`, activates Twenty Twenty-Five, and runs the seed script. It does **not** activate the WordPress `ai` plugin. For native AI tools, ensure that plugin is installed, activate it, and enable the desired experiments in its UI:

```sh
php -d error_reporting=22527 .local/tools/wp-cli.phar plugin activate ai
```

The custom reviewer works independently of the native AI plugin's experiment UI. Set the free-route key in Settings → Connectors. Use the link to Settings → OpenRouter Routing to set a paid-route key and routing order. Refine the custom reviewer policy in Settings → Editorial Review. Reload the editor after code/plugin changes.

Setup is not a complete dependency/package installer and does not reset a database. The original checkout's database drop-in and necessary plugin files must exist. On a fresh clone, inspect `wp-content/db.php` and installed plugin availability before diagnosing SQLite bootstrap failures.

## State and preservation

| Path / option | Purpose |
| --- | --- |
| `wp-config-local.php` | Ignored override loaded by tracked `wp-config.php`; local URL, DB path, environment, disabled file editor. |
| `.local/database/playground.sqlite` | Playground database. |
| `wp-content/database/.ht.sqlite` | Original database, retained locally and untracked. |
| `.local/backups/` | Earlier original database backup and obsolete core files, if present. |
| `.local/tools/wp-cli.phar` | WP-CLI executable. |
| `.local/login.txt` | Existing session's local credentials, if present. |
| `editorial_playground_sample` | Option containing seeded sample post ID. |
| `editorial_reviewer_guidance` | Custom reviewer policy text. |

The seed script skips creation when the sample option is already set; it does not repair a deleted sample post. Discover the ID rather than assuming it is 6:

```sh
php -d error_reporting=22527 .local/tools/wp-cli.phar option get editorial_playground_sample
```

Original data, uploads, local config, keys, and backups must remain outside Git. Back up the actual database before migrations. Ignored files are still local files; do not remove `.local` as routine cleanup.

Studio can regenerate machine-specific configuration. Keep database-name overrides and debug settings in ignored `wp-config-local.php`; the tracked `wp-config.php` accepts a local `DB_NAME` override. The generated `wp-content/mu-plugins/99-studio-loader.php`, `wp-content/debug.log`, and WordPress upgrade working directories are also ignored. Keep these files on disk when cleaning Git status. The SQLite drop-in (`wp-content/db.php`) and SQLite integration source remain tracked dependencies; review their updates separately.

## Development server

`scripts/dev.sh` launches PHP on `127.0.0.1:8080` with `scripts/dev-router.php`. Stop the foreground process with Ctrl-C. Error reporting suppresses upstream deprecation notices, not ordinary errors/warnings. The router sets a 60-second PHP execution budget on each request so the AI transport can use its full 45-second timeout. This takes effect on the next request without restarting the server; it is local runtime configuration, not a production plugin override.

The router blocks hidden/private paths, config files, databases, scripts/tests/docs, traversal outside the root, and direct PHP execution under `wp-content`/`wp-includes`. It permits an explicit static-extension allowlist and dispatches application requests through WordPress. Do not substitute a bare `php -S` command or expose this server publicly. It is not a production web-server configuration. The router also enables `zend.exception_ignore_args` so fatal-error traces omit function arguments that can contain provider credentials.

## Diagnosis table

| Symptom | Checks / next step |
| --- | --- |
| “Editorial notes generation failed” or no text-generation provider | Confirm `editorial-reviewer`, `ai`, and the OpenRouter provider are active; confirm the tool's hook is listed in `ai-routing.php`; check Connectors; run the notes/shared-routing fixture tests. A saved key alone does not verify capability routing. |
| “27 blocks could not be reviewed” | Native notes may issue one request per block. Test one block, inspect provider quota/availability, and distinguish routing capability errors from upstream request failures. No automatic bulk retry is added. |
| Custom review returns 503 | Missing provider/authentication or unsupported client configuration. Verify plugin activation and Connectors. |
| Custom review returns 429 or 504 | 429 identifies a provider rate limit; 504 identifies a recognized transport timeout. Wait before retrying; free-model capacity and response times vary. No automatic retries occur. |
| Custom review returns 502 | Other upstream HTTP failures, malformed JSON, or incomplete generation. Fixture tests isolate local integration; a controlled live synthetic request establishes connectivity. |
| Long translation/rewrite fails | Shared cap is 4,000 output tokens; incomplete results are rejected. Try a smaller selection. |
| Alt text fails while plain text works | A free model supporting image input must be available. Metadata support alone cannot guarantee availability. |
| Image or speech generation still cannot connect | These tools are deliberately outside the text router and need their own compatible provider. |
| New draft action disabled | Save once to establish the editable post record. |
| Stale results warning | Title/content/post ID differs from the reviewed snapshot; rerun review. |
| Blank canvas in in-app browser | Previously observed with the blob-based editor iframe. Test in a normal browser; sidebar visibility alone does not prove full editor behavior. |
| Port 8080 unavailable | Check the existing local server before launching another; do not terminate unrelated processes. |

Inspect secrets only through authorized local configuration tools; do not dump options tables, credential-bearing HTTP headers, or complete draft payloads into logs. A sandbox/network error can differ from an actual provider error; avoid treating DNS or environment restrictions as proof the key is invalid.
