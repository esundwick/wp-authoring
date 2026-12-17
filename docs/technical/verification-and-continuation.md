# Verification and next-agent continuation

[Handoff index](README.md)

For Internal Guides, use the [plugin verification commands](../../wp-content/plugins/internal-guides/README.md). They cover guide permissions, autosave, editor behavior, and anonymous HTTP access. The HTTP check requires the local server.

## Editorial Reviewer verification

Run from the repository root against the local playground, with the custom plugin/provider active and `editorial-admin` and sample draft present. Native builder tests need AI 1.5.0; `editorial-notes.php` additionally needs Editorial Notes enabled so its ability is registered. The unavailable-provider regression currently uses the registered OpenAI provider class as a test precondition; ensure `ai-provider-for-openai` is available/active for that test.

```sh
php -d error_reporting=22527 tests/review.php
php -d error_reporting=22527 tests/provider.php
php -d error_reporting=22527 tests/openrouter-fallback.php
php -d error_reporting=22527 tests/request-budget.php
php -d error_reporting=22527 tests/editorial-notes.php
php -d error_reporting=22527 tests/ai-routing.php
php -d error_reporting=22527 .local/tools/wp-cli.phar --skip-plugins=ai-provider-for-openrouter eval-file tests/provider-unavailable.php
python3 tests/router.py
node tests/editor-state.cjs
php -l wp-content/plugins/editorial-reviewer/includes/openrouter-model.php
php -l wp-content/plugins/editorial-reviewer/includes/ai-routing.php
```

These are standalone scripts, not a PHPUnit/npm build pipeline. No asset build is required. Check exit codes as well as PASS lines. Run only on the development database: `review.php` temporarily creates posts/users and changes guidance, then restores/deletes them on the successful path. Early failure can leave temporary test state to inspect.

| Test | What it establishes |
| --- | --- |
| `review.php` | Findings validation, size/policy limits, anonymous/other-author denial, unsupported post types, no post mutation. |
| `provider-fixture.php` | Helper loaded by transport tests; intercepts HTTP in that CLI process, supplies fake registry auth and synthetic responses, blocks unrelated HTTP. Never load it into the running site. |
| `openrouter-fallback.php` | Both routing modes, credential separation, default free-only behavior, one fallback within the original budget, unchanged request payload, and Connectors logo resolution. |
| `request-budget.php` | Finite/unlimited PHP time budgets, five-second headroom, exhausted-budget rejection, bounded connect timeout, and immutable caller options. |
| `provider.php` | Real REST/SDK path with controlled responses: endpoint/auth, free route, schema, unsaved content, normal/empty/invalid/object/incomplete/network/rate-limit/timeout outcomes, eight requests without retry, unchanged article. |
| `editorial-notes.php` | Registered native notes ability's actual private builder supports structured output and reaches free router. |
| `ai-routing.php` | All 17 hooks and installed actual tool builders; text/JSON/schema/image formats; preservation of prompt instructions; unknown/image-output hooks unchanged; incomplete plain-text output rejected. |
| `provider-unavailable.php` | Missing provider produces 503; every shared hook discards a preattached model instead of falling back. Uses process-local plugin skipping, not site deactivation. |
| `router.py` | Executes router code in PHP subprocesses for private-path denial and public asset access; not a browser/network test. |
| `editor-state.cjs` | Pure snapshot staleness behavior; not full browser interaction coverage. |

## Evidence and limits

The November 19, 2026 implementation session reported these checks passing after the shared completion-parser fix. The browser checks below remain open.

Live synthetic checks previously succeeded:

- November 18: custom review through `openrouter/free` returned sourcing/newsletter findings.
- November 19: native Editorial Notes builder returned structured suggestions.
- November 19: native title builder returned a title with completion reason `stop`.

The 17-tool coverage is controlled-fixture coverage of actual builders, **not** 17 live end-to-end UI checks. No real newsroom article was needed for the recorded connectivity checks. Free model quality and availability are not established by those successes. Historical local helper scripts/logs under `.local` may exist but are ignored and are not portable test dependencies.

Core 7.1.5 checksums were verified during the earlier upgrade. For a future core update, rerun the official checksum check rather than treating that historical evidence as current.

## Browser acceptance still needed

In a normal browser, open the seeded draft and verify:

1. Review uses unsaved title/content and displays findings without modifying the post.
2. Editing during or after a request makes returned feedback stale.
3. Empty and error responses are understandable, and duplicate clicks do not create parallel requests from the same panel.
4. Native Editorial Notes works on one block before trying a whole document.
5. At least one other enabled text tool works in its real UI; image/speech tools keep separate configuration.

The earlier in-app browser showed the sidebar and setup error state but had a blank editor iframe. Do not describe normal-browser acceptance as complete without new evidence.

## Safe continuation checklist

- Recheck `git status` scoped to custom plugin, tests, scripts, and docs, then inspect wider changes without overwriting them.
- Confirm versions and active plugins from the actual environment; do not assume the dated handoff remains current.
- Read requirements sections 12–14 chronologically: section 14 supersedes earlier statements limiting the adapter to the reviewer/notes alone.
- For routing work, preserve the free-only default when no paid-route key is configured, the administrator-selected routing order, and at most one eligible fallback within the original request budget. Surface the final failure. The [current routing guide](openrouter-routing.md) supersedes historical free-only restrictions.
- For upstream updates, run actual-builder fixtures before live checks; inspect hook and SDK signature changes.
- For live checks, use a small synthetic prompt and report what was actually exercised. Do not log credentials or unpublished content.
- Inspect staged paths before committing. Evan requested the attribution `Implemented by Codex.` for implementation commits authored by Codex.

## Remaining work and intentional limits

- Define real editorial policy and evaluate quality with representative content and human editors.
- Verify full browser interactions and sustained/free-tier behavior.
- Before existing-site deployment, evaluate roles, custom post types, custom blocks, server/runtime versions, and provider data policy.
- Shared review history, collaboration/assignments, persistent audit trail, analytics, external agents/MCP, link fetching, and automatic publication are outside the current implementation.
- All text tools share a fixed token cap; there is no chunking, streaming, or global request scheduler. Configured routing allows one eligible fallback within the original request budget.
- The custom REST route accepts post/page records of any status if the caller can edit them; add a status restriction only if the intended product scope requires it.
- The setup script does not install/activate every optional AI feature dependency. Preserve that distinction when improving onboarding.

## Timeout-fix verification — November 19, 2026

A second loopback PHP server reproduced a real HTTP 500 caused by `Maximum execution time of 30 seconds exceeded` in the cURL transport. After the request-budget fix, a synthetic authenticated HTTP review returned 200 with seven findings. Request-budget, review, provider, all 17 routing builders, native notes, missing-provider and router checks passed during this debugging session. This does not establish that every free-model request completes before timeout; slow requests should now return handled errors. The router additionally suppresses stack arguments to avoid credential exposure in fatal diagnostics. The temporary diagnostic server was stopped after testing.

## Slow-response follow-up — November 19, 2026

The user subsequently saw handled provider failures. A synthetic request to the running server failed after exactly 25 seconds, matching the reduced budget under PHP's 30-second setting. The development router now sets PHP's execution budget to 60 seconds so the existing 45-second AI timeout is usable. The plugin's conservative timeout clamp remains intact for other environments. Provider fixtures now distinguish 429 rate limits and 504 recognized network timeouts from general 502 failures; raw provider messages are never returned. The test count is eight requests with no automatic retries. Free-model availability remains an external limit.

After this change, a live synthetic review through the running server returned HTTP 200 with four findings in 39.9 seconds—longer than the previous 25-second window. Provider, router, request-budget, review, and 17-tool routing tests passed. This is connectivity/timing evidence for one request, not a sustained availability guarantee.
