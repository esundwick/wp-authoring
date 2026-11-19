<?php
/**
 * Plugin Name: Editorial Reviewer
 * Description: Human-led editorial feedback on links and newsletter callouts.
 * Version: 0.1.2
 * Requires at least: 7.0
 * Requires PHP: 8.2
 */
if (!defined('ABSPATH')) exit;
require __DIR__.'/includes/review.php';
require __DIR__.'/includes/settings.php';
add_action('enqueue_block_editor_assets',function(){
 $screen=get_current_screen();
 if (!$screen || !in_array($screen->post_type,['post','page'],true)) return;
 wp_enqueue_script('editorial-review-state',plugins_url('assets/state.js',__FILE__),[],filemtime(__DIR__.'/assets/state.js'),true);
 wp_enqueue_script('editorial-reviewer',plugins_url('assets/editor.js',__FILE__),['editorial-review-state','wp-plugins','wp-editor','wp-element','wp-components','wp-data','wp-api-fetch'],filemtime(__DIR__.'/assets/editor.js'),true);
 wp_enqueue_style('editorial-reviewer',plugins_url('assets/editor.css',__FILE__),[], '0.1.0');
});

require __DIR__.'/includes/ai-routing.php';
