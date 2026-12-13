<?php
/** Shared routing for the WordPress AI plugin's text-producing abilities. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** One list to extend as the upstream plugin adds text-producing abilities. */
function editorial_reviewer_ai_text_abilities(): array {
    return [
        'title_generation', 'excerpt_generation', 'slug_generation', 'meta_description',
        'content_translation', 'content_resizing', 'summarization', 'content_classification',
        'comment_analysis', 'editorial_notes', 'editorial_updates', 'type_ahead',
        'revision_change_summary', 'block_container_label_generation', 'suggest_reply',
        'image_prompt_generation', 'alt_text_generation',
    ];
}

/** Preserve each tool's prompt, history and output schema, replacing its model. */
function editorial_reviewer_route_text_prompt( $builder ) {
    if ( ! $builder instanceof WP_AI_Client_Prompt_Builder ) {
        return $builder;
    }
    require_once __DIR__ . '/openrouter-model.php';
    $model = editorial_reviewer_create_model();
    if ( is_wp_error( $model ) ) {
        // A fresh builder is essential: using_provider alone retains an explicit model.
        return wp_ai_client_prompt()->using_provider( 'editorial-reviewer-unavailable' );
    }
    $options = new \WordPress\AiClient\Providers\Http\DTO\RequestOptions();
    $options->setTimeout( 45 );
    $options->setConnectTimeout( 10 );
    return $builder->using_model( $model )->using_request_options( $options )->using_max_tokens( 4000 );
}

foreach ( editorial_reviewer_ai_text_abilities() as $ability ) {
    add_filter( 'wpai_' . $ability . '_prompt_builder', 'editorial_reviewer_route_text_prompt', 100 );
}
