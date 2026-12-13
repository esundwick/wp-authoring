# OpenRouter compatibility and shared routing

[Handoff index](README.md)

## Why the adapter exists

A saved OpenRouter key and a working provider connection were insufficient for the structured-output capability checks used by our review and the native Editorial Notes tool. The free router needed suitable capability metadata and the OpenRouter JSON-schema request shape. The native notes tool also constructed its own builder, so fixing only the custom REST endpoint did not fix that tool.

Editorial Reviewer owns the scoped model and reuses the WordPress AI Client transport and parser. AI Provider for OpenRouter owns the routing settings and supplies the official OpenRouter glyph through provider metadata.

## Settings and fallback

Under **Settings → Connectors**, save the free-route API key in the OpenRouter card. Then follow the routing link to **Settings → OpenRouter Routing**.

- **Free first** is the default and works with the existing Connectors key. It sends `openrouter/free` first. A saved paid-route key enables fallback to `openrouter/auto`.
- **Paid first** sends `openrouter/auto` with the paid-route key first. It can fall back to `openrouter/free` with the Connectors key. Both credentials must be present.
- Leave the paid-route password field blank to retain the saved key. To disable paid calls, select **Free first**, check **Remove the saved paid-route key**, and save.
- OpenRouter supports multiple standard keys per account with individual credit caps. The same key can also be used in both fields. The model route determines which requests can spend credits. Auto Router charges at the serving model’s rate. See [OpenRouter key setup](https://learn.openrouter.ai/courses/first-request/create-an-api-key) and [Auto Router pricing](https://openrouter.ai/openrouter/auto).

The connector keeps the routing configuration and paid key in the `openrouter_playground_routing` WordPress option. The Settings API form requires `manage_options` and a nonce. The paid key is used server-side, excluded from REST settings, and never rendered back into the form. The bundled Ink glyph comes from the [OpenRouter brand assets](https://openrouter.ai/brand/).

The scoped transport attempts the other configured route once on HTTP 401, 402, 404, 408, 429, 5xx, or an SDK network failure. The fallback keeps the original prompt, history, schema and provider parameters, switches the model and Authorization header, and gets only the time remaining in the original budget. It uses the final attempt’s result or error. Policy denials (403), rejected input (400), and invalid or incomplete successful responses do not trigger a fallback.

## Model factory and capability metadata

`editorial_reviewer_create_model()` in `includes/openrouter-model.php` checks the registered provider, the free-route authentication and the paid-route key when required. Missing configuration returns a 503 setup error. This checks configuration presence, not credential validity or upstream availability.

It constructs `Editorial_Reviewer_OpenRouter_Model`, binds dependencies via `ProviderRegistry::bindModelDependencies()`, and declares:

- Text generation and chat history.
- System instructions and max tokens.
- Output MIME types `text/plain` and `application/json`, plus output schema support.
- Text input or combined text/image input.
- Text output only.

These capabilities describe routing eligibility. They do not guarantee a suitable free model is available on every request.

## Wire-level adaptation

The subclass extends core `AbstractOpenAiCompatibleTextGenerationModel` and adapts three boundaries:

| Override | Behavior |
| --- | --- |
| `prepareResponseFormatParam()` | With schema: `type=json_schema`, wrapper containing `name=editorial_review`, `strict=true`, and the caller's schema. Without schema: `type=json_object`. Plain-text requests do not ask for JSON. |
| `createRequest()` | Accepts only `chat/completions` with an array payload; clamps HTTP/connect timeouts to the remaining PHP execution budget with five seconds of headroom (and rejects requests with less than one second left); uses the fixed OpenRouter HTTPS endpoint; sets the selected primary model; removes `models` and `route`; replaces `provider` with `require_parameters=true`. |
| `parseResponseToGenerativeAiResult()` | Calls the core parser, rejects no candidates, rejects any candidate whose finish reason is not `stop`. |

Endpoint: `https://openrouter.ai/api/v1/chat/completions`.

The schema wrapper name is constant even for other AI tools; the schema content remains the caller's. Core code still serializes messages, sends HTTP, parses provider errors, and translates responses into result DTOs. The model supplies route-specific authentication and a scoped fallback transport through getters because the prompt builder rebinds the registry defaults before generation.

The completion override matters because some upstream tools call `generate_text()` and discard result metadata. Without it, a translation or rewrite could silently return output truncated at the shared 4,000-token cap. Non-stop results now fail rather than returning partial article text. Streaming and tool-calling paths are not covered by this integration.

## Shared hook coverage

`includes/ai-routing.php` registers `editorial_reviewer_route_text_prompt` at priority 100 for `wpai_<slug>_prompt_builder` on these 17 slugs:

| Slug | Purpose |
| --- | --- |
| `title_generation` | Titles |
| `excerpt_generation` | Excerpts |
| `slug_generation` | Slugs |
| `meta_description` | Meta descriptions |
| `content_translation` | Translation |
| `content_resizing` | Length adjustment |
| `summarization` | Summaries |
| `content_classification` | Classification |
| `comment_analysis` | Comment analysis |
| `editorial_notes` | Native editorial notes |
| `editorial_updates` | Editorial updates |
| `type_ahead` | Type-ahead completion |
| `revision_change_summary` | Revision summaries |
| `block_container_label_generation` | Container labels |
| `suggest_reply` | Reply suggestions |
| `image_prompt_generation` | Text prompts for image generation |
| `alt_text_generation` | Image-to-text descriptions |

Non-`WP_AI_Client_Prompt_Builder` inputs pass through unchanged. For a valid builder, the handler preserves its prompt/history/schema, supplies the model, replaces request options with timeout 45/connect timeout 10, and sets max tokens to 4,000. This intentionally overrides feature-level model preferences and limits. It does not enable disabled experiments.

If the model factory fails, the handler returns a **fresh** builder targeting the nonexistent provider `editorial-reviewer-unavailable`. Merely applying `using_provider()` to the existing builder does not discard an already attached explicit model. The fresh builder prevents reuse of a paid/alternate model; tests reproduce that regression for every listed hook. Native features may translate this failure into their own generic error message.

## Scope limits

This is shared routing across the installed AI plugin's known text hooks and the custom reviewer, not a global interception of all WordPress AI traffic. Unknown future hooks and arbitrary third-party tools are unchanged. Later filters could replace the builder/model; this is a plugin integration, not a site-wide security policy.

Image generation and speech retain their independent providers. Alt text is covered because it outputs text even when its input is an image. Image-prompt generation is covered because it outputs a textual prompt, not an image.

Free availability, rate limits, latency, model selection, and quality vary. Block-by-block editorial review can make many separate requests; the custom reviewer's single-request payload limit does not impose a site-wide concurrency or quota policy.

## Extension and replacement procedure

To support a new upstream tool:

1. Inspect its actual builder and output modality in the installed AI plugin.
2. Confirm it uses a compatible `wpai_*_prompt_builder` hook before generation.
3. Add its exact text-tool slug to `editorial_reviewer_ai_text_abilities()`.
4. Extend actual-builder fixture coverage in `tests/ai-routing.php` and failure-closed coverage as needed.
5. Check formats, history, images, request limits, and non-stop responses. Keep image/audio output outside this text adapter.

To change provider, begin with `editorial_reviewer_create_model()` and its subclass, then update provider-specific wording in settings/sidebar/errors, request fixtures, documentation, and the shared routing policy. Do not edit vendor files or assume the factory is the only source of provider-specific UI text.

On AI Client or AI plugin upgrades, inspect protected method signatures, registry dependency binding, hook names/order, and tool builder arguments. Reflection tests intentionally couple to installed private builders and can fail when upstream refactors them.

## Web timeout correction — November 19, 2026

A real HTTP reproduction returned WordPress's critical-error response: PHP's 30-second execution limit expired in the cURL transport before the configured 45-second AI timeout. CLI tests did not reproduce this because CLI execution time was unlimited. The adapter now clones request options and limits the transport timeout to the smaller of its configured timeout and `max_execution_time - elapsed request wall time - 5`. Connection timeout is bounded by that total. If less than one second remains, it fails before HTTP. Unlimited PHP retains the configured 45-second timeout. This deliberately uses a conservative wall-clock budget; it does not increase server execution limits.

`tests/request-budget.php` verifies finite/unlimited budgets, exhausted requests, connection timeout, and unchanged caller options without live HTTP. The custom review endpoint returns 504 for recognized transport timeouts, 429 for provider rate limits, and 502 for other upstream failures. Fatal diagnostic responses can contain credential-bearing stack arguments: never print raw HTTP error bodies during diagnosis.
