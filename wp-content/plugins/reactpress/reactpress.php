<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://rockiger.com
 * @since             1.0.0
 * @package           Reactpress
 *
 * @wordpress-plugin
 * Plugin Name:       ReactPress
 * Plugin URI:        https://rockiger.com/en/reactpress
 * Description:       Easily create, build and deploy React apps into your existing WordPress sites.
 * Version:           3.4.2
 * Requires at least: 5.9
 * Requires PHP:      8.0
 * Tested up to:      7.1
 * Author:            Rockiger
 * Author URI:        https://rockiger.com/en/reactpress
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * GitHub Plugin URI: https://github.com/rockiger/reactpress/
 * Text Domain:       reactpress
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if (!defined("WPINC")) {
    die();
}

if (file_exists(__DIR__ . "/vendor/autoload.php")) {
    require_once __DIR__ . "/vendor/autoload.php";
}

use ReactPress\Includes\Activator;

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */

use ReactPress\Includes\Core;
use ReactPress\Includes\Deactivator;

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define("REPR_VERSION", "3.4.2");
define("REPR_IS_WINDOWS", PHP_OS_FAMILY === "Windows");

define(
    "REPR_PLUGIN_URL",
    REPR_IS_WINDOWS
        ? str_replace("\\", "/", plugin_dir_url(__FILE__))
        : plugin_dir_url(__FILE__)
);
define(
    "REPR_PLUGIN_PATH",
    REPR_IS_WINDOWS
        ? str_replace("\\", "/", plugin_dir_path(__FILE__))
        : plugin_dir_path(__FILE__)
);
define(
    "REPR_APPS_PATH",
    REPR_IS_WINDOWS
        ? str_replace("\\", "/", WP_CONTENT_DIR . "/reactpress/apps")
        : WP_CONTENT_DIR . "/reactpress/apps"
);
define("REPR_APPS_URL", content_url() . "/reactpress/apps");

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-reactpress-activator.php
 */
function repr_activate(): void {
    Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-reactpress-deactivator.php
 */
function repr_deactivate(): void {
    Deactivator::deactivate(); // @phpstan-ignore staticMethod.resultUnused
}

register_activation_hook(__FILE__, "repr_activate");
register_deactivation_hook(__FILE__, "repr_deactivate");

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function repr_run(): void {
    $plugin = new Core();
    $plugin->run();
}
repr_run();

/**
 * Write error to a log file named debug.log in wp-content.
 *
 * @param mixed $log The thing you want to log.
 * @since 1.0.0
 */
function repr_log($log): void {
    if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG && true === WP_DEBUG) {
        if ($log instanceof \Throwable) {
            $log = $log->getMessage();
        } elseif (!is_scalar($log)) {
            $log = wp_json_encode($log);
        }
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Only active when WP_DEBUG and WP_DEBUG_LOG are enabled.
        error_log((string) $log);
    }
}
