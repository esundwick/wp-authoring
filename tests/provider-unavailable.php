<?php
// Run with WP-CLI --skip-plugins=ai-provider-for-openrouter eval-file.
require_once WP_PLUGIN_DIR.'/editorial-reviewer/includes/openrouter-free.php';
$result=editorial_reviewer_create_model();
if(!is_wp_error($result)||$result->get_error_data()['status']!==503) WP_CLI::error('Missing OpenRouter must fail closed.');
WP_CLI::success('Missing OpenRouter fails closed; no alternate provider selected.');
$metadata=new \WordPress\AiClient\Providers\Models\DTO\ModelMetadata('paid-test','Paid test',[\WordPress\AiClient\Providers\Models\Enums\CapabilityEnum::textGeneration()],[new \WordPress\AiClient\Providers\Models\DTO\SupportedOption(\WordPress\AiClient\Providers\Models\Enums\OptionEnum::inputModalities(),[[\WordPress\AiClient\Messages\Enums\ModalityEnum::text()]])]);
$class=\WordPress\AiClient\AiClient::defaultRegistry()->getProviderClassName('openai');
$model=new Editorial_Reviewer_OpenRouter_Free_Model($metadata,$class::metadata());
$builder=wp_ai_client_prompt('Test')->using_model($model);
if(!$builder->is_supported_for_text_generation())WP_CLI::error('Test precondition: explicit model must support prompt.');
$filtered=apply_filters('wpai_editorial_notes_prompt_builder',$builder);
if($filtered->is_supported_for_text_generation())WP_CLI::error('Previously selected model bypasses missing-connection guard.');
WP_CLI::success('Editorial Notes cannot reuse a prior model without OpenRouter.');
foreach(editorial_reviewer_ai_text_abilities() as $ability){
 $filtered=apply_filters('wpai_'.$ability.'_prompt_builder',$builder);
 if($filtered->is_supported_for_text_generation())WP_CLI::error($ability.' retained prior model without OpenRouter.');
}
WP_CLI::success('All shared routes fail closed without OpenRouter.');
