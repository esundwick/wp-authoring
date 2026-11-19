# Technical handoff: WordPress editorial AI playground

Last source inspection: **2026-11-19**. This is an implementation handoff for the next agent, not a production deployment guide.

## Start here

1. Read [architecture and review API](architecture.md) for ownership, data flow, and invariants.
2. Read [OpenRouter integration](openrouter-routing.md) before touching models, capability metadata, or AI tools.
3. Use [local operations](local-development.md) to start and diagnose the playground.
4. Use [verification and continuation](verification-and-continuation.md) to validate changes and identify unfinished work.
5. Consult [requirements](../editorial-reviewer-requirements.md) for user intent and [source references](references.md) for upstream documentation.

## Product intent and boundaries

An editor manually requests contextual advice about links and newsletter callouts inside WordPress. The team's final policy is still to be defined. The custom review is advisory: it never edits, saves, schedules, or publishes content. It has no URL-fetching tools and does not claim to verify facts or conversion performance.

The separate WordPress AI plugin has its own tools and editorial interactions. Our shared adapter changes their model selection; it does **not** replace their workflows or guarantee that every upstream tool is advisory. Do not apply the custom reviewer's no-mutation contract to upstream tools that offer rewrites or other actions.

## Implementation timeline and repository state

| Stage | Result |
| --- | --- |
| Initial playground | Core upgraded from 6.8.2 to 7.1.5; separate SQLite playground; custom review sidebar, settings, REST endpoint, tests, and local scripts. |
| OpenRouter follow-up | Scoped compatibility model for `openrouter/free`, using Connectors authentication and core AI Client transport. |
| Editorial Notes fix | Native AI plugin notes were using a different prompt-builder path; connected that path to the adapter. |
| Shared routing | Replaced the one-off hook with one handler for 17 known text-producing AI tools. Added JSON, vision-to-text, failure-closed, and incomplete-output coverage. |

At this inspection, HEAD is `12f828c` on `WP-Studio-Build` (remote: `https://github.com/esundwick/wp-authoring`). That initial playground/adapter commit was previously pushed. The later Editorial Notes/shared-routing changes and this handoff are local changes, not included in that commit. Recheck Git before acting; this is a dated snapshot.

There are extensive unrelated third-party plugin updates in the working tree. Do not stage all files or discard them. Stage only task-owned paths after inspecting the diff. The user previously requested that implementation commit messages identify Codex, for example `Implemented by Codex.`

## Ownership map

Paths below are relative to the repository root.

| Path | Responsibility |
| --- | --- |
| `wp-content/plugins/editorial-reviewer/editorial-reviewer.php` | Plugin bootstrap; post/page editor assets; shared AI hooks. |
| `wp-content/plugins/editorial-reviewer/includes/review.php` | Review REST endpoint, authorization, prompt, schema, validation, errors. |
| `wp-content/plugins/editorial-reviewer/includes/settings.php` | Starter policy and Settings API field. |
| `wp-content/plugins/editorial-reviewer/includes/openrouter-free.php` | Scoped model subclass, request adaptation, completion checks, model factory. |
| `wp-content/plugins/editorial-reviewer/includes/ai-routing.php` | Explicit tool list and common prompt-builder filter. |
| `wp-content/plugins/editorial-reviewer/assets/editor.js` | Sidebar, current unsaved snapshot, pending/error/result state. |
| `wp-content/plugins/editorial-reviewer/assets/state.js` | Pure stale-snapshot comparison; browser/CommonJS export. |
| `wp-content/plugins/editorial-reviewer/assets/editor.css` | Sidebar presentation. |
| `scripts/` | Setup, loopback server, protected router, sample draft seed. |
| `tests/` | Backend, transport fixtures, upstream builder integration, state/router checks. |
| `wp-config.php` | Loads optional ignored local override before base configuration. |

The custom plugin declares version 0.1.2, WordPress >=7.0 and PHP >=8.2. Installed source inspected here: WordPress 7.1.5, WordPress AI 1.5.0, OpenRouter provider 1.0.0. Minimum declared support is not evidence of a full version compatibility matrix.
