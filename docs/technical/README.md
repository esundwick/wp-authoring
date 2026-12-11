# Technical handoff: WordPress editorial AI playground

Source and Git history checked December 8, 2026 on `WP-Studio-Build`, through `be5edda`. Start with the [project instructions](../../AGENTS.md) for a short introduction to the playground.

## Start here

1. Read [architecture and review API](architecture.md) for ownership, data flow, and invariants.
2. Read [OpenRouter integration](openrouter-routing.md) before touching models, capability metadata, or AI tools.
3. Use [local operations](local-development.md) to start and diagnose the playground.
4. Use [verification and continuation](verification-and-continuation.md) to validate changes and identify unfinished work.
5. Consult [requirements](../editorial-reviewer-requirements.md) for user intent and [source references](references.md) for upstream documentation.
6. For the admin guide library, read the [Internal Guides README](../../wp-content/plugins/internal-guides/README.md) for roles, Save behavior, and plugin-specific tests.

## Product intent and boundaries

An editor manually requests contextual advice about links and newsletter callouts inside WordPress. The team's final policy is still to be defined. The custom review is advisory: it never edits, saves, schedules, or publishes content. It has no URL-fetching tools and does not claim to verify facts or conversion performance.

The separate WordPress AI plugin has its own tools and editorial interactions. Our shared adapter changes their model selection; it does **not** replace their workflows or guarantee that every upstream tool is advisory. Do not apply the custom reviewer's no-mutation contract to upstream tools that offer rewrites or other actions.

## Landed work on WP-Studio-Build

| Commit | What landed |
| --- | --- |
| `12f828c` | WordPress playground, separate SQLite database, review sidebar and REST endpoint, and the initial OpenRouter adapter. |
| `b615fbd` | Shared free routing for 17 text tools, including native Editorial Notes, request limits, provider error handling, tests, and the technical handoff. |
| `063363c` and `257e00e` | WordPress Studio configuration was separated from tracked code. Plugin and SQLite integration updates landed separately. |
| `be5edda` | Internal Guides added a library in the WordPress dashboard where Editors can read guides and Administrators can create and edit them. |

For changes since this inspection, run `git log --oneline be5edda..HEAD`. Use `git status --short --branch` for the current checkout.

## Ownership map

Paths below are relative to the repository root.

| Path | Responsibility |
| --- | --- |
| `wp-content/plugins/editorial-reviewer/editorial-reviewer.php` | Plugin bootstrap; post/page editor assets; shared AI hooks. |
| `wp-content/plugins/editorial-reviewer/includes/review.php` | Review REST endpoint, authorization, prompt, schema, validation, errors. |
| `wp-content/plugins/editorial-reviewer/includes/settings.php` | Starter policy and Settings API field. |
| `wp-content/plugins/editorial-reviewer/includes/openrouter-model.php` | Scoped model subclass, request adaptation, completion checks, model factory. |
| `wp-content/plugins/ai-provider-for-openrouter/src/routing-settings.php` | Connectors link, routing mode, and paid-route credential. |
| `wp-content/plugins/editorial-reviewer/includes/ai-routing.php` | Explicit tool list and common prompt-builder filter. |
| `wp-content/plugins/editorial-reviewer/assets/editor.js` | Sidebar, current unsaved snapshot, pending/error/result state. |
| `wp-content/plugins/editorial-reviewer/assets/state.js` | Pure stale-snapshot comparison; browser/CommonJS export. |
| `wp-content/plugins/editorial-reviewer/assets/editor.css` | Sidebar presentation. |
| `wp-content/plugins/internal-guides/` | Guide library, role capabilities, REST controller, and block-editor Save behavior. |
| `scripts/` | Setup, loopback server, protected router, sample draft seed. |
| `tests/` | Backend, transport fixtures, upstream builder integration, state/router checks. |
| `wp-config.php` | Loads optional ignored local override before base configuration. |

The inspected checkout contains WordPress 7.1.5, WordPress AI 1.5.0, and OpenRouter provider 1.0.0. Editorial Reviewer 0.1.2 and Internal Guides 0.1.0 both declare WordPress 7.0 and PHP 8.2 as minimums. Check plugin activation in the installation you are using.
