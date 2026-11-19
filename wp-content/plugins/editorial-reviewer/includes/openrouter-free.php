<?php
/** Scoped compatibility bridge; does not alter the registered provider. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleTextGenerationModel;

/** Use the core transport and parser, adapting only OpenRouter's request contract. */
class Editorial_Reviewer_OpenRouter_Free_Model extends AbstractOpenAiCompatibleTextGenerationModel {
    protected function prepareResponseFormatParam( ?array $outputSchema ): array {
        if ( null === $outputSchema ) {
            throw new InvalidArgumentException( 'Editorial review requires an output schema.' );
        }
        return [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'editorial_review',
                'strict' => true,
                'schema' => $outputSchema,
            ],
        ];
    }

    protected function createRequest( HttpMethodEnum $method, string $path, array $headers = [], $data = null ): Request {
        if ( 'chat/completions' !== $path || ! is_array( $data ) ) {
            throw new InvalidArgumentException( 'Unsupported editorial review request.' );
        }
        // Enforce the free route even if model configuration supplies custom options.
        $data['model'] = 'openrouter/free';
        unset( $data['models'], $data['route'] );
        $data['provider'] = [ 'require_parameters' => true ];
        return new Request(
            $method,
            'https://openrouter.ai/api/v1/chat/completions',
            $headers,
            $data,
            $this->getRequestOptions()
        );
    }
}

/** Single replacement point if the playground changes provider later. */
function editorial_reviewer_create_model() {
    $registry = AiClient::defaultRegistry();
    if ( ! $registry->hasProvider( 'openrouter' ) || null === $registry->getProviderRequestAuthentication( 'openrouter' ) ) {
        return editorial_reviewer_error( 'Connect OpenRouter in Settings → Connectors. This reviewer uses only openrouter/free and will not fall back to paid models.', 503 );
    }
    $metadata = new ModelMetadata(
        'openrouter/free',
        'OpenRouter Free Models Router',
        [ CapabilityEnum::textGeneration() ],
        [
            new SupportedOption( OptionEnum::systemInstruction() ),
            new SupportedOption( OptionEnum::maxTokens() ),
            new SupportedOption( OptionEnum::outputMimeType(), [ 'application/json' ] ),
            new SupportedOption( OptionEnum::outputSchema() ),
            new SupportedOption( OptionEnum::inputModalities(), [ [ ModalityEnum::text() ] ] ),
            new SupportedOption( OptionEnum::outputModalities(), [ [ ModalityEnum::text() ] ] ),
        ]
    );
    $provider_class = $registry->getProviderClassName( 'openrouter' );
    $model = new Editorial_Reviewer_OpenRouter_Free_Model( $metadata, $provider_class::metadata() );
    // Reuse the registered provider's Connectors authentication and WordPress HTTP transport.
    $registry->bindModelDependencies( $model );
    return $model;
}
