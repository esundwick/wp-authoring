<?php

declare(strict_types=1);

namespace WordPress\OpenRouterAiProvider;

const ROUTING_OPTION = 'openrouter_playground_routing';
const ROUTING_PAGE = 'openrouter-routing';

function routing_settings(): array
{
    return (array) get_option(ROUTING_OPTION, []) + ['mode' => 'free_first', 'paid_key' => ''];
}

function sanitize_routing_settings($input): array
{
    $saved = routing_settings();
    $mode = $input['mode'] ?? '';
    $newKey = $input['paid_key'] ?? '';
    if (!is_string($newKey)) {
        add_settings_error(ROUTING_OPTION, 'invalid_key', 'Enter an OpenRouter API key beginning with sk-or-.');
        return $saved;
    }
    $newKey = trim($newKey);
    $key = !empty($input['remove_paid_key']) ? '' : ($newKey !== '' ? $newKey : $saved['paid_key']);

    if (!in_array($mode, ['free_first', 'paid_first'], true)) {
        add_settings_error(ROUTING_OPTION, 'invalid_mode', 'Choose an OpenRouter routing mode.');
        return $saved;
    }
    if ($key !== '' && !preg_match('/\Ask-or-[a-zA-Z0-9_-]+\z/', $key)) {
        add_settings_error(ROUTING_OPTION, 'invalid_key', 'Enter an OpenRouter API key beginning with sk-or-.');
        return $saved;
    }
    if ($mode === 'paid_first' && $key === '') {
        add_settings_error(ROUTING_OPTION, 'missing_key', 'Add a paid-route key or choose Free first.');
        return $saved;
    }

    return ['mode' => $mode, 'paid_key' => $key];
}

add_action('admin_init', static function (): void {
    register_setting(ROUTING_PAGE, ROUTING_OPTION, [
        'type' => 'array',
        'sanitize_callback' => __NAMESPACE__ . '\\sanitize_routing_settings',
    ]);
});

add_action('admin_menu', static function (): void {
    add_options_page('OpenRouter Routing', 'OpenRouter Routing', 'manage_options', ROUTING_PAGE, __NAMESPACE__ . '\\render_routing_settings');
});

add_action('admin_notices', static function (): void {
    if ('options-connectors.php' !== ($GLOBALS['pagenow'] ?? '') || !current_user_can('manage_options')) {
        return;
    }
    ?>
    <aside class="notice notice-info"><p><a href="<?php echo esc_url(admin_url('options-general.php?page=' . ROUTING_PAGE)); ?>">Configure OpenRouter routing and the paid-route key</a> for Editorial Reviewer and supported WordPress AI text tools.</p></aside>
    <?php
});

function render_routing_settings(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $settings = routing_settings();
    ?>
    <div class="wrap">
        <h1>OpenRouter Routing</h1>
        <?php settings_errors(); ?>
        <p>Choose how Editorial Reviewer and supported WordPress AI text tools use OpenRouter. Set the free-route key under <a href="<?php echo esc_url(admin_url('options-connectors.php')); ?>">Settings → Connectors</a>.</p>
        <form method="post" action="options.php">
            <?php settings_fields(ROUTING_PAGE); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="openrouter-routing-mode">Routing order</label></th>
                    <td>
                        <select id="openrouter-routing-mode" name="<?php echo esc_attr(ROUTING_OPTION); ?>[mode]">
                            <option value="free_first" <?php selected($settings['mode'], 'free_first'); ?>>Free first, with optional paid fallback</option>
                            <option value="paid_first" <?php selected($settings['mode'], 'paid_first'); ?>>Paid first, with free fallback</option>
                        </select>
                        <p class="description">Free uses OpenRouter’s Free Models Router. The paid route uses Auto Router and can spend OpenRouter credits. In Free first, saving a paid-route key enables paid fallback.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="openrouter-paid-key">Paid-route API key</label></th>
                    <td>
                        <input class="regular-text" type="password" id="openrouter-paid-key" name="<?php echo esc_attr(ROUTING_OPTION); ?>[paid_key]" autocomplete="new-password">
                        <p class="description">Use a key from an OpenRouter account with credits. You can use the same key in both fields or create a separate key with its own spending limit.</p>
                        <?php if ($settings['paid_key'] !== '') : ?>
                            <p class="description">A paid-route key is saved. Leave the field blank to keep it.</p>
                            <label><input type="checkbox" name="<?php echo esc_attr(ROUTING_OPTION); ?>[remove_paid_key]" value="1"> Remove the saved paid-route key</label>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
