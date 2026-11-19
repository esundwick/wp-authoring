# OpenRouter free compatibility adapter

Approved direction: keep compatibility in Editorial Reviewer, reuse Connectors authentication, explicitly select `openrouter/free`, and never fall back to paid models. The provider plugin remains responsible for registering the connection; its source and other AI features remain unchanged.

1. Add test coverage through the actual WordPress AI Client HTTP boundary for the free model, JSON schema wrapper, parameter-aware routing, authentication, provider errors, incomplete/malformed responses, and no fallback/retries.
2. Implement a core OpenAI-compatible model subclass in `includes/openrouter-free.php`, with scoped capabilities, fixed OpenRouter URL/model, strict schema wrapper and `require_parameters`. Bind authentication from the registry. Select it only in this reviewer's prompt builder.
3. Run the existing suite and an independent review. Attempt one live review of the synthetic sample draft using the existing key; report failures honestly. Update operational and requirements documentation.

Sources: https://openrouter.ai/docs/guides/routing/routers/free-router and https://openrouter.ai/docs/guides/features/structured-outputs
