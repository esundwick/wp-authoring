# WordPress Editorial Reviewer — Requirements

**Recorded:** November 18, 2026  
**Scope:** First local development version  
**Basis:** User discussion, approved design, and approved implementation plan

## 1. Purpose

Prepare this existing WordPress repository as a local playground for WordPress's newer AI capabilities. The first experiment is an AI editorial reviewer that works alongside a human editorial team, with a path to later use on the team's existing WordPress instance.

Success means an editor can open a draft, request a review inside WordPress, and receive useful, contextual feedback that supports their editorial judgment.

## 2. Requirements explicitly supplied by the user

| ID | Requirement | Context |
| --- | --- | --- |
| U1 | Use the existing WordPress repository as an AI playground. | The install was known to be out of date; updating WordPress was authorized. |
| U2 | Support an AI agent working alongside a human editorial team. | The longer-term destination is the team's existing WordPress instance. |
| U3 | Start with checks for editorial best practices. | Examples were whether an article includes enough links and whether newsletter subscription callouts are effectively placed. |
| U4 | Leave the detailed editorial standards open for later definition. | The examples establish the direction of feedback, not fixed rules or quotas. |
| U5 | Put the first experience inside WordPress. | Selected for simplicity over a separate agent interface. |
| U6 | Deliver a locally running development environment. | The user asked to see it working when implementation was finished. |
| U7 | Allow the user to supply a provider key. | The user undertook to find a key while implementation proceeded. |

The following sections describe the implementation scope proposed in response to these requirements and approved by the user. Specific UI, architecture, and numeric limits were implementation choices; they were not independently specified by the user.

## 3. Editorial workflow

### 3.1 Requesting a review

- Provide an **Editorial Review** sidebar in the WordPress block editor.
- Provide a manually triggered **Review draft** action for posts and pages.
- Require a new draft to be saved once before its first review.
- Review the current title and serialized block content, including unsaved edits and nested blocks.
- Capture the content snapshot when the request starts; allow the editor to continue working.
- Allow one active request per mounted review panel and show a loading state.
- Explain beside the action that the draft and editorial guidance are sent to the configured AI provider.

### 3.2 Presenting feedback

Each finding must contain:

1. A category, such as links or newsletter callouts.
2. An exact quoted passage, or an article-wide location when appropriate.
3. An explanation of the concern.
4. A concrete suggested improvement.

Additional requirements:

- Suggestions are advisory. Editors decide what to change.
- Reviews must not edit, save, schedule, or publish the article.
- Display feedback as text, without executing or rendering model-supplied HTML.
- Mark feedback as out of date if the title or content changes after the reviewed snapshot.
- Keep results within the current editor session; shared or persistent review history is deferred.
- Do not introduce a numeric quality score or a publication gate.
- An empty result means no concerns were identified under the supplied guidance. It must not imply factual correctness or comprehensive editorial approval.

## 4. Initial editorial guidance

### 4.1 Links

- Identify claims that could benefit from authoritative supporting sources.
- Consider useful opportunities for related coverage and reader next steps.
- Consider relevance and descriptive anchor text.
- Do not invent a required link count, destination URLs, or unpublished team policy.

### 4.2 Newsletter subscription callouts

- Consider whether readers have received useful value before encountering the subscription request.
- Consider whether the offer fits the article and whether its placement interrupts the narrative.
- Anchor suggestions to visible article text and propose a specific alternative location where appropriate.
- Present placement recommendations as editorial judgments. Do not claim measured conversion improvements without evidence or analytics.

### 4.3 Configurable policy

- Provide an administrator-only editorial-guidance field under **Settings → Editorial Review**.
- Clearly label the supplied guidance as starter examples.
- Let the team replace or refine guidance without modifying plugin code.
- Keep final standards, thresholds, exceptions, and publication-specific language open for later definition.

## 5. Review boundaries

The reviewer sees the title and serialized block markup supplied by the editor. It does not render the complete published page.

- Do not execute shortcodes or dynamic blocks to expand the review context.
- Explain that template-injected callouts and other content absent from the draft may not be assessed.
- Treat article text as untrusted review material, not instructions to the agent.
- Give the model no tools for fetching URLs or changing WordPress.
- Do not silently truncate an oversized draft or present an incomplete response as a complete review.

## 6. Architecture and local environment

| Area | Approved implementation direction |
| --- | --- |
| Packaging | A portable `editorial-reviewer` plugin that can later be evaluated on the team's existing site. |
| Editor integration | WordPress editor components and a plugin sidebar. |
| Backend | A server-side WordPress REST endpoint for review requests. |
| AI integration | Core WordPress AI Client with a compatible provider plugin; credentials managed through WordPress Connectors. |
| Local runtime | PHP and SQLite, bound to loopback, with documented setup and startup commands. |
| WordPress update | Upgrade to a verified current stable release supporting the selected AI APIs. |
| Existing data | Preserve the existing hidden SQLite database and use a separate ignored playground database. |
| Existing plugins | Preserve unrelated plugin files; leave them and the outdated standalone Gutenberg plugin inactive in the playground. |
| Sample material | Include a draft containing links and a newsletter callout for experimentation. |

The separate playground database was chosen after discovering `wp-content/database/.ht.sqlite`. An earlier inventory incorrectly reported that no database was present; preservation of the discovered database supersedes that statement.

### 6.1 Implementation limits

These limits bound the first version and may be revisited:

| Input or output | Limit |
| --- | --- |
| Draft block content | 102,400 bytes |
| Title | 4,000 bytes |
| Editorial guidance | 20,480 bytes |
| Findings per review | 20 |
| Each finding field | 4,000 bytes |
| Provider response text | 100,000 bytes |
| Provider request timeout | 45 seconds, with a 10-second connection timeout |

Do not automatically retry provider requests. A real AI review requires a configured provider credential and a compatible text model supporting structured responses.

## 7. Permissions, data handling, and errors

- Require a signed-in user, valid REST nonce, and permission to edit the specific post being reviewed.
- Validate the post ID, supported post type, inputs, and configured guidance before making a provider request.
- Restrict changes to shared guidance to administrators.
- Keep provider keys, local credentials, databases, uploads, and backups out of version control.
- Keep credentials and draft bodies out of plugin logs.
- Prevent the local development server from serving private configuration, databases, backups, and development files.
- Provide actionable messages for missing configuration, unsupported models, oversized inputs, provider failures, timeouts, and invalid output.
- Validate response structure and generation completion. An incomplete generation or malformed findings object must not become a successful “no concerns” result.

## 8. Acceptance and verification

| Area | Expected evidence |
| --- | --- |
| Local installation | Site and admin accessible locally; upgraded core checksums verified. |
| Data preservation | Original database unchanged and backed up; playground uses a separate database. |
| Editor workflow | Sidebar opens, request/loading/error/results states work, and later edits make results stale. |
| Draft snapshot | Unsaved title/content reach the review request. |
| Human control | Review leaves article content and publication status unchanged. |
| Permissions | Anonymous and unauthorized users cannot review another user's restricted draft. |
| Response handling | Valid, empty, malformed, oversized, incomplete, and provider-error responses are handled distinctly. |
| Local file protection | Private paths are blocked while required public editor assets remain accessible. |
| Provider verification | Controlled test responses are identified as substitutes; live AI operation is claimed only after a real configured-provider request succeeds. |

### Verification status at handoff

- Core checksum verification, PHP syntax checks, backend tests, controlled provider integration tests, private-path tests, and snapshot-state tests passed.
- The sidebar and missing-provider error state were verified in the in-app browser.
- That browser showed a blank blob-based visual-editor canvas. Full visual editing and browser-level success/stale-result behavior remain to be verified in a normal browser.
- At the initial handoff, the provider key was pending. Subsequently, the user connected OpenRouter and approved a compatibility adapter. A live synthetic-article review succeeded through `openrouter/free` on November 18, 2026; this confirms connectivity but is not a broader editorial-quality evaluation. Controlled HTTP tests remain separate from that live check.

## 9. Deferred work and non-goals

- Production deployment or connection to the team's existing instance.
- External agent interface or MCP integration.
- Automatic edits, publishing, background scans, or scheduled reviews.
- Site-wide content search, external link fetching, or link-destination verification.
- Analytics integration, conversion measurement, or A/B testing.
- Classic Editor and additional custom post types.
- Shared review history, assignments, threaded discussion, or team notifications.
- Final editorial standards and representative quality evaluation with the team.

## 10. Documentation and sources used

These links were consulted during discovery and implementation. They explain platform capabilities; they do not define the team's editorial policy.

### Platform and implementation documentation

| Source | How it informed the work |
| --- | --- |
| [What is WordPress AI? — Learn WordPress](https://learn.wordpress.org/lesson/what-is-wordpress-ai/) | Overview of the AI ecosystem and the distinction between provider infrastructure and features. |
| [Introducing the AI Client in WordPress 7.0 — Make WordPress Core](https://make.wordpress.org/core/2026/03/24/introducing-the-ai-client-in-wordpress-7-0/) | Core prompt builder, provider abstraction, structured responses, and error handling. |
| [Introducing the Connectors API in WordPress 7.0 — Make WordPress Core](https://make.wordpress.org/core/2026/03/18/introducing-the-connectors-api-in-wordpress-7-0/) | Provider discovery and centralized connection/credential configuration; consulted during initial research. |
| [WordPress 7.0 Field Guide — Make WordPress Core](https://make.wordpress.org/core/2026/05/14/wordpress-7-0-field-guide/) | Release context for the AI Client, Connectors, and Abilities APIs; consulted during initial research. |
| [PluginSidebar — Block Editor Handbook](https://developer.wordpress.org/block-editor/reference-guides/slotfills/plugin-sidebar/) | The editor sidebar extension point and WordPress component integration. |

### Official projects and release sources

| Source | How it informed the work |
| --- | --- |
| [WordPress AI features and experiments](https://github.com/WordPress/ai) | Evaluated the official experimentation framework before narrowing the project to a custom editorial reviewer. This plugin was not installed for the first version. |
| [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) | Evaluated the external-agent alternative, which was deferred after the user selected an experience inside WordPress. |
| [WordPress download page](https://wordpress.org/download/) and [core release API](https://api.wordpress.org/core/version-check/1.7/) | Identified the stable release used for the local upgrade: WordPress 7.1.5. |
| [SQLite Database Integration](https://wordpress.org/plugins/sqlite-database-integration/) | Official SQLite integration used for the lightweight local environment; installed version 3.1.3. |
| [AI Provider for OpenAI](https://wordpress.org/plugins/ai-provider-for-openai/) | Official provider integration installed as the initial connection option; installed version 1.3.0. |
| [WP-CLI official build](https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar) | Download source for the command-line tool used to install, configure, and verify WordPress. |

Installed WordPress AI Client and provider PHP source were also inspected to confirm the exact runtime interfaces, request options, and completion metadata used by the implementation.

## 11. Related repository documents

- [Approved design](superpowers/specs/2026-11-18-editorial-reviewer-design.md)
- [Implementation plan](superpowers/plans/2026-11-18-editorial-reviewer.md)
- [Setup, usage, and test instructions](../README.md)

This document consolidates the requirements worked from. The README records operational instructions; the design and plan preserve the implementation context.

## 12. Approved follow-up: OpenRouter free routing

The following records the original free-only implementation. The current [OpenRouter routing settings](technical/openrouter-routing.md) supersede its free-only policy.

The user selected an adapter because the current OpenRouter provider may not be the final implementation. Keep the bridge inside Editorial Reviewer, reuse the existing Connectors key, and avoid modifying the third-party provider plugin.

- Explicitly target `openrouter/free`; do not fall back to another provider or paid model.
- Supply scoped structured-output capability metadata and a strict JSON-schema request wrapper.
- Require routing to providers supporting the requested parameters.
- Fail with a setup error when the OpenRouter connection is unavailable.
- Keep this behavior separate from the WordPress AI plugin's own experiments and model preferences.
- Keep the provider factory replaceable for later integration choices.

Sources: [OpenRouter Free Router](https://openrouter.ai/docs/guides/routing/routers/free-router) and [Structured Outputs](https://openrouter.ai/docs/guides/features/structured-outputs).

## 13. Editorial Notes compatibility follow-up — November 19, 2026

The user reported that the AI plugin’s editorial sidebar could not review 27 blocks. Its Editorial Notes ability requested structured output via a separate builder, so it did not receive our adapter. Extend the adapter through `wpai_editorial_notes_prompt_builder` for that feature only, preserving its prompt, schema and notes workflow. The regression test exercises the registered ability’s actual builder. Other AI features remain outside this integration.

## 14. Shared routing follow-up — November 19, 2026

The user requested connecting the other AI tools or applying the adapter universally. Use one shared handler for all 17 text-producing tools in the installed WordPress AI plugin, preserving each tool's prompt/schema while selecting only `openrouter/free`. Include vision-to-text alt text; retain independent providers for image/audio generation. Do not enable features or alter third-party plugin files. Unknown future tools require explicit classification before routing. This is shared integration across known text hooks, not interception of every WordPress AI request.

Verification includes actual prompt builders for all 17 tools, plain text and structured JSON, vision input, and preservation of independent image-output routing.
