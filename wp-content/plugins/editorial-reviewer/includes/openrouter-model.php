<?php
/** Scoped compatibility bridge; does not alter the registered provider. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Http\Contracts\HttpTransporterInterface;
use WordPress\AiClient\Providers\Http\Contracts\RequestAuthenticationInterface;
use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\RequestOptions;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\NetworkException;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleTextGenerationModel;

/** Use the core transport and parser, adapting only OpenRouter's request contract. */
class Editorial_Reviewer_OpenRouter_Model extends AbstractOpenAiCompatibleTextGenerationModel {
    public const FREE_ROUTE = 'openrouter/free';
    public const PAID_ROUTE = 'openrouter/auto';

    public function __construct(
        ModelMetadata $metadata,
        ProviderMetadata $provider,
        private ?RequestAuthenticationInterface $primary_auth = null,
        private ?RequestAuthenticationInterface $fallback_auth = null
    ) {
        parent::__construct( $metadata, $provider );
    }

    // The prompt builder rebinds the registry defaults before generation.
    public function getRequestAuthentication(): RequestAuthenticationInterface {
        return $this->primary_auth ?? parent::getRequestAuthentication();
    }

    public function getHttpTransporter(): HttpTransporterInterface {
        $transport = parent::getHttpTransporter();
        if ( null === $this->fallback_auth ) {
            return $transport;
        }
        return new Editorial_Reviewer_OpenRouter_Fallback(
            $transport,
            self::PAID_ROUTE === $this->metadata()->getId() ? self::FREE_ROUTE : self::PAID_ROUTE,
            $this->fallback_auth
        );
    }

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
        // Only the selected route can override the caller's model preference.
        $data['model'] = $this->metadata()->getId();
        unset( $data['models'], $data['route'] );
        $data['provider'] = [ 'require_parameters' => true ];
        // PHP's web execution limit can be shorter than the configured AI timeout.
        // Leave time for WordPress to turn a transport timeout into a JSON error.
        $options = $this->getRequestOptions();
        $options = $options ? clone $options : new RequestOptions();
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

/** Make at most one cross-tier retry using the remaining HTTP budget. */
class Editorial_Reviewer_OpenRouter_Fallback implements HttpTransporterInterface {
    public function __construct(
        private HttpTransporterInterface $transport,
        private string $modelId,
        private RequestAuthenticationInterface $authentication
    ) {}

    public function send( Request $request, ?RequestOptions $options = null ): Response {
        $started = microtime( true );
        $network_error = null;
        try {
            $response = $this->transport->send( $request, $options );
            $status = $response->getStatusCode();
            if ( ! in_array( $status, [ 401, 402, 404, 408, 429 ], true ) && ( $status < 500 || $status >= 600 ) ) {
                return $response;
            }
        } catch ( NetworkException $error ) {
            $network_error = $error;
        }

        $budget = $request->getOptions();
        $remaining = $budget->getTimeout() - ( microtime( true ) - $started );
        if ( $remaining < 1 ) {
            if ( $network_error ) {
                throw $network_error;
            }
            return $response;
        }

        $budget = clone $budget;
        $budget->setTimeout( $remaining );
        $budget->setConnectTimeout( min( $budget->getConnectTimeout(), $remaining ) );
        $data = $request->getData();
        $data['model'] = $this->modelId;
        $retry = $this->authentication->authenticateRequest( $request->withData( $data )->withOptions( $budget ) );
        return $this->transport->send( $retry );
    }
}

/** Single replacement point if the playground changes provider later. */
function editorial_reviewer_create_model() {
    $registry = AiClient::defaultRegistry();
    if ( ! $registry->hasProvider( 'openrouter' ) || ! function_exists( 'WordPress\OpenRouterAiProvider\routing_settings' ) ) {
        return editorial_reviewer_error( 'Activate AI Provider for OpenRouter and connect it in Settings → Connectors.', 503 );
    }
    $free_auth = $registry->getProviderRequestAuthentication( 'openrouter' );
    if ( null === $free_auth ) {
        return editorial_reviewer_error( 'Set the OpenRouter free-route API key in Settings → Connectors.', 503 );
    }
    $settings = \WordPress\OpenRouterAiProvider\routing_settings();
    $paid_auth = '' !== $settings['paid_key'] ? new ApiKeyRequestAuthentication( $settings['paid_key'] ) : null;
    $paid_first = 'paid_first' === $settings['mode'];
    if ( $paid_first && null === $paid_auth ) {
        return editorial_reviewer_error( 'Set the paid-route API key in Settings → OpenRouter Routing.', 503 );
    }

    $metadata = new ModelMetadata(
        $paid_first ? Editorial_Reviewer_OpenRouter_Model::PAID_ROUTE : Editorial_Reviewer_OpenRouter_Model::FREE_ROUTE,
        $paid_first ? 'OpenRouter Auto Router' : 'OpenRouter Free Models Router',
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
    $model = new Editorial_Reviewer_OpenRouter_Model(
        $metadata,
        $provider_class::metadata(),
        $paid_first ? $paid_auth : null,
        $paid_first ? $free_auth : $paid_auth
    );
    $registry->bindModelDependencies( $model );
    return $model;
}
