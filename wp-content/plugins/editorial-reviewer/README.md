# Editorial Reviewer

A WordPress block-editor sidebar for human-led feedback on links and newsletter callouts, plus shared OpenRouter routing for the installed WordPress AI plugin's text tools.

## Requirements and setup

- WordPress 7.0+ and PHP 8.2+; tested in this playground on WordPress 7.1.5.
- Activate Editorial Reviewer and AI Provider for OpenRouter, then enter the free-route key under **Settings → Connectors**. Use **Settings → OpenRouter Routing** to add a paid-route key or choose paid-first operation.
- For native AI tools, activate the WordPress AI plugin and enable the desired features. The integration was tested against AI 1.5.0.
- Set your team's starter policy under **Settings → Editorial Review**.

Open a post or page, save it once, open **Editorial Review**, and click **Review draft**. The review sends the current title, block content (including unsaved edits), and guidance to OpenRouter. Findings are advisory and session-only; this sidebar does not edit or publish the article. Changed content marks existing feedback as stale.

## Provider rate limits are shown to editors

**The final provider rate limit is passed through to the editor.** When the final attempt returns HTTP 429, the custom review endpoint retains that status and the sidebar displays this safe, actionable message:

> OpenRouter has reached a rate limit. Wait before trying the review again.

This is an upstream capacity or quota limit. When both routes are configured, the adapter can try the other route once. Wait before requesting another review if the limit persists. Reviewing many blocks with native Editorial Notes can generate multiple provider requests.

“Passed through” means preserving the failure status and displaying an editor-facing explanation; raw provider response bodies, headers, and credentials are not forwarded. Native WordPress AI tools retain their own error presentation, so their messages may differ from this custom sidebar.

## Timeouts and other failures

Recognized transport timeouts return HTTP 504 with a specific timeout message. Other provider failures and malformed or incomplete reviews return HTTP 502; missing provider setup returns HTTP 503. The review never treats a failed or partial response as a successful empty review.

AI requests allow up to 45 seconds with a 10-second connection timeout and a 4,000-token output cap. The adapter shortens timeouts when PHP's remaining execution budget is lower, reserving five seconds for error handling. The repository's local development router gives PHP 60 seconds so the full AI timeout is available. Free-model responses may still time out or hit rate limits.

## Routing scope

The adapter uses the selected OpenRouter routing order and preserves callers’ prompts and schemas. Free calls use the Connectors key with `openrouter/free`. Paid calls use the paid-route key with `openrouter/auto`. It covers this reviewer and 17 explicitly listed text-producing tools in `includes/ai-routing.php`, including native Editorial Notes, excerpts, translation, and image alt text.

Image generation, speech, unknown future hooks, and arbitrary third-party plugins are outside this routing layer. The integration does not enable features or change their editorial workflows. Incomplete generations are rejected centrally, including plain-text rewrites.

## Boundaries and developer handoff

The custom review supports posts/pages and a maximum of 100 KB of serialized content. It cannot see rendered dynamic blocks, shortcodes, or template-injected callouts. Newsletter suggestions are editorial judgments, not measured conversion results. Final editorial standards remain configurable.

- [Repository setup and test commands](../../../README.md)
- [Technical handoff and source map](../../../docs/technical/README.md)
- [Routing implementation and extension guidance](../../../docs/technical/openrouter-routing.md)
- [Verification runbook](../../../docs/technical/verification-and-continuation.md)
- [Requirements](../../../docs/editorial-reviewer-requirements.md)
