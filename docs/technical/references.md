# Source references and earlier design records

[Handoff index](README.md)

These are the documentation/project links recorded during implementation and the local source locations inspected for this handoff. Links are retained as research provenance; external pages were not revalidated during this documentation-only pass. For future SDK/API changes, check current official docs and the exact installed source together.

## Upstream documentation

| Source | Relevance |
| --- | --- |
| [OpenRouter free model page](https://openrouter.ai/openrouter/free) | User-supplied entry point for the free router. |
| [OpenRouter Free Router guide](https://openrouter.ai/docs/guides/routing/routers/free-router) | Free routing and capability-based model selection. |
| [OpenRouter Structured Outputs](https://openrouter.ai/docs/guides/features/structured-outputs) | JSON schema wrapper and parameter-compatible routing. |
| [WordPress AI Client introduction](https://make.wordpress.org/core/2026/03/24/introducing-the-ai-client-in-wordpress-7-0/) | Core prompt builder and provider abstraction. |
| [WordPress Connectors introduction](https://make.wordpress.org/core/2026/03/18/introducing-the-connectors-api-in-wordpress-7-0/) | Provider connection and credential management. |
| [PluginSidebar reference](https://developer.wordpress.org/block-editor/reference-guides/slotfills/plugin-sidebar/) | Block editor sidebar extension point. |
| [WordPress AI repository](https://github.com/WordPress/ai) | Native tool implementations and their evolution. |
| [SQLite integration](https://wordpress.org/plugins/sqlite-database-integration/) | Local SQLite database support. |
| [OpenAI provider](https://wordpress.org/plugins/ai-provider-for-openai/) | Initial provider and unavailable-provider regression precondition. |
| [WordPress releases](https://wordpress.org/download/) | Core release source. |
| [WP-CLI official build](https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar) | Setup script download source. |

## Local source of truth

Paths are relative to the repository root; inspect the installed version before assuming upstream HEAD matches it.

- `wp-includes/ai-client/class-wp-ai-client-prompt-builder.php`: WordPress prompt builder, capability checks, generation error handling.
- `wp-includes/php-ai-client/src/Providers/OpenAiCompatibleImplementation/AbstractOpenAiCompatibleTextGenerationModel.php`: inherited request formatting and response parsing.
- `wp-includes/php-ai-client/src/Providers/ProviderRegistry.php`: authentication and model dependency binding.
- `wp-content/plugins/ai/includes/abilities/`: native tool builders and tool-specific output handling.
- `wp-content/plugins/ai-provider-for-openrouter/`: provider registration/authentication integration.
- `wp-content/plugins/editorial-reviewer/`: all custom review and routing code described in this handoff.

## Repository design history

- [Consolidated requirements and original research links](../editorial-reviewer-requirements.md)
- [Original approved design](../superpowers/specs/2026-11-18-editorial-reviewer-design.md)
- [Original implementation plan](../superpowers/plans/2026-11-18-editorial-reviewer.md)
- [Shared routing plan](../superpowers/plans/2026-11-19-shared-ai-routing.md)
- [Operational README](../../README.md)

Historical documents describe earlier scope. Use the technical handoff for the inspected implementation and the requirements' latest follow-up sections for accepted scope changes.
