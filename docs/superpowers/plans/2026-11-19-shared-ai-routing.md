# Shared AI text routing

User request: connect the other AI tools to the custom router or apply the integration universally.

Implementation: one shared callback registered for all 17 current text-producing WordPress AI ability hooks. Preserve per-tool prompt/schema, select the free model, apply bounded request options, and fail closed without the connection. Extend metadata for plain text and vision-to-text; support JSON without a schema. Leave image/audio generation and unknown tools independently configured. No third-party file changes and no automatic feature activation.

Validation: actual installed builders exercised with HTTP substitutes for all 17 tools; payload checks for schemas/plain text/vision; missing connection tested with preattached models for every route. Existing tests pass. One live synthetic title request completed. No real posts were sent or changed for that check.

The explicit ability list is a compatibility boundary, not a global interception of arbitrary AI calls. New upstream text tools can be added to the shared list after confirming their capabilities.
