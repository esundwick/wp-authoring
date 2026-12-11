<?php
require dirname(__DIR__) . '/wp-load.php';
require __DIR__ . '/provider-fixture.php';

use function WordPress\OpenRouterAiProvider\sanitize_routing_settings;

function check_openrouter_route( bool $passed, string $label ): void {
    if ( ! $passed ) {
        fwrite( STDERR, "FAIL $label\n" );
        exit( 1 );
    }
    echo "PASS $label\n";
}

// The fixture blocks all other HTTP and supplies the successful response.
$attempts = [];
$statuses = [];
add_filter( 'pre_http_request', function ( $response, $args, $url ) use ( &$attempts, &$statuses ) {
    if ( 'https://openrouter.ai/api/v1/chat/completions' !== $url ) {
        return $response;
    }
    $attempts[] = [ json_decode( $args['body'], true ), $args['headers']['Authorization'], $args['timeout'] ];
    $status = array_shift( $statuses ) ?? 200;
    if ( 0 === $status ) {
        return new WP_Error( 'http_request_failed', 'Fixture network failure' );
    }
    if ( 200 === $status ) {
        return $response;
    }
    $response['response'] = [ 'code' => $status, 'message' => 'Fixture failure' ];
    $response['body'] = wp_json_encode( [ 'error' => [ 'code' => $status, 'message' => 'Fixture failure' ] ] );
    return $response;
}, 20, 3 );

$free = [ 'openrouter/free', 'Bearer test-only-not-a-real-key' ];
$paid = [ 'openrouter/auto', 'Bearer sk-or-test-paid-key' ];
$schema = [
    'type' => 'object',
    'properties' => [ 'findings' => [ 'type' => 'array' ] ],
    'required' => [ 'findings' ],
];
$cases = [
    'existing free-only configuration stays free' => [ [], [ 429 ], [ $free ], false ],
    'free success never reaches the paid route' => [ [ 'paid_key' => 'sk-or-test-paid-key' ], [ 200 ], [ $free ], true ],
    'free rate limit falls back to the paid key' => [ [ 'paid_key' => 'sk-or-test-paid-key' ], [ 429, 200 ], [ $free, $paid ], true ],
    'network failure can fall back to paid' => [ [ 'paid_key' => 'sk-or-test-paid-key' ], [ 0, 200 ], [ $free, $paid ], true ],
    'free policy denial never reaches paid' => [ [ 'paid_key' => 'sk-or-test-paid-key' ], [ 403 ], [ $free ], false ],
    'paid success never reaches the free route' => [ [ 'mode' => 'paid_first', 'paid_key' => 'sk-or-test-paid-key' ], [ 200 ], [ $paid ], true ],
    'paid credit error falls back to the free key' => [ [ 'mode' => 'paid_first', 'paid_key' => 'sk-or-test-paid-key' ], [ 402, 200 ], [ $paid, $free ], true ],
    'both routes failing results in one error and two attempts' => [ [ 'mode' => 'paid_first', 'paid_key' => 'sk-or-test-paid-key' ], [ 503, 429 ], [ $paid, $free ], false ],
];

foreach ( $cases as $label => [ $settings, $statuses, $expected, $success ] ) {
    $GLOBALS['editorial_test_routing'] = $settings;
    $attempts = [];
    $builder = wp_ai_client_prompt( 'Draft text' )->as_json_response( $schema );
    $result = apply_filters( 'wpai_editorial_notes_prompt_builder', $builder )->generate_text_result();
    $actual = array_map( static fn ( $attempt ) => [ $attempt[0]['model'], $attempt[1] ], $attempts );
    check_openrouter_route( $expected === $actual && $success === ! is_wp_error( $result ), $label );
    if ( 2 === count( $attempts ) ) {
        [ [ $primary, , $primary_timeout ], [ $fallback, , $fallback_timeout ] ] = $attempts;
        unset( $primary['model'], $fallback['model'] );
        check_openrouter_route( $primary === $fallback, 'fallback preserves messages, schema and generation parameters' );
        check_openrouter_route( $fallback_timeout <= $primary_timeout, 'fallback stays within the original request budget' );
    }
}

$GLOBALS['editorial_test_routing'] = [ 'mode' => 'paid_first' ];
$attempts = [];
check_openrouter_route( is_wp_error( editorial_reviewer_create_model() ) && ! $attempts, 'paid-first setup rejects a missing paid key before HTTP' );
$GLOBALS['editorial_test_routing'] = [ 'mode' => 'paid_first', 'paid_key' => 'sk-or-test-paid-key' ];
$saved = sanitize_routing_settings( [ 'mode' => 'free_first' ] );
check_openrouter_route( $saved['paid_key'] === 'sk-or-test-paid-key', 'blank key input retains saved key' );
$saved = sanitize_routing_settings( [ 'mode' => 'free_first', 'remove_paid_key' => '1' ] );
check_openrouter_route( $saved['paid_key'] === '', 'removing the paid key restores free-only routing' );

$connector = wp_get_connector( 'openrouter' );
check_openrouter_route( str_ends_with( $connector['logo_url'] ?? '', '/ai-provider-for-openrouter/assets/openrouter.svg' ), 'WordPress resolves the local OpenRouter logo for the Connectors card' );
echo "OpenRouter fallback tests passed. No live requests were made.\n";
