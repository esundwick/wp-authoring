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
    /** Some callers request plain text and discard completion metadata. Reject partial output here. */
    protected function parseResponseToGenerativeAiResult(
        \WordPress\AiClient\Providers\Http\DTO\Response $response
    ): \WordPress\AiClient\Results\DTO\GenerativeAiResult {
        $result = parent::parseResponseToGenerativeAiResult( $response );
        $candidates = $result->getCandidates();
        if ( ! $candidates ) {
            throw new RuntimeException( 'OpenRouter returned no completed output.' );
        }
        foreach ( $candidates as $candidate ) {
            if ( ! $candidate->getFinishReason()->isStop() ) {
                throw new RuntimeException( 'OpenRouter did not finish the response. Try a smaller selection; partial output has not been accepted.' );
            }
        }
        return $result;
    }

    protected function prepareResponseFormatParam( ?array $outputSchema ): array {
        if ( null === $outputSchema ) {
            return [ 'type' => 'json_object' ];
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
        // PHP's web execution limit can be shorter than the configured AI timeout.
        // Leave time for WordPress to turn a transport timeout into a JSON error.
        $options = $this->getRequestOptions();
        $options = $options ? clone $options : new \WordPress\AiClient\Providers\Http\DTO\RequestOptions();
        $timeout = $options->getTimeout() ?: 45;
        $limit = (int) ini_get( 'max_execution_time' );
        if ( $limit > 0 ) {
            $elapsed = max( 0, microtime( true ) - (float) ( $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime( true ) ) );
            $remaining = $limit - $elapsed - 5;
            if ( $remaining < 1 ) {
                throw new RuntimeException( 'Insufficient request time remains for AI generation. Please try again.' );
            }
            $timeout = min( $timeout, $remaining );
        }
        $options->setTimeout( $timeout );
        $options->setConnectTimeout( min( $options->getConnectTimeout() ?: 10, $timeout ) );
        return new Request(
            $method,
            'https://openrouter.ai/api/v1/chat/completions',
            $headers,
            $data,
            $options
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
        [ CapabilityEnum::textGeneration(), CapabilityEnum::chatHistory() ],
        [
            new SupportedOption( OptionEnum::systemInstruction() ),
            new SupportedOption( OptionEnum::maxTokens() ),
            new SupportedOption( OptionEnum::outputMimeType(), [ 'text/plain', 'application/json' ] ),
            new SupportedOption( OptionEnum::outputSchema() ),
            new SupportedOption( OptionEnum::inputModalities(), [ [ ModalityEnum::text() ], [ ModalityEnum::text(), ModalityEnum::image() ] ] ),
            new SupportedOption( OptionEnum::outputModalities(), [ [ ModalityEnum::text() ] ] ),
        ]
    );
    $provider_class = $registry->getProviderClassName( 'openrouter' );
    $model = new Editorial_Reviewer_OpenRouter_Free_Model( $metadata, $provider_class::metadata() );
    // Reuse the registered provider's Connectors authentication and WordPress HTTP transport.
    $registry->bindModelDependencies( $model );
    return $model;
}
