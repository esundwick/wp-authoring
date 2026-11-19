<?php
// Run with WP-CLI --skip-plugins=ai-provider-for-openrouter eval-file.
require_once WP_PLUGIN_DIR.'/editorial-reviewer/includes/openrouter-free.php';
$result=editorial_reviewer_create_model();
if(!is_wp_error($result)||$result->get_error_data()['status']!==503) WP_CLI::error('Missing OpenRouter must fail closed.');
WP_CLI::success('Missing OpenRouter fails closed; no alternate provider selected.');
