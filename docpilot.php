<?php
/**
 * Plugin Name: DocPilot
 * Description: Exposes system information (theme, plugins, WordPress version) via REST API for documentation generation.
 * Version: 1.0.0
 * Author: DocPilot
 */

if (!defined('ABSPATH')) {
    exit; // Prevent direct access
}

add_action('rest_api_init', function () {
    register_rest_route('docpilot/v1', '/system', [
        'methods'  => 'GET',
        'callback' => 'docpilot_get_system_info',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ]);
});

function docpilot_get_system_info() {
    // Get active theme
    $theme = wp_get_theme();

    $theme_data = [
        'name' => $theme->get('Name'),
        'version' => $theme->get('Version'),
        'author' => $theme->get('Author'),
    ];

    // Get installed plugins
    if (!function_exists('get_plugins')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $all_plugins = get_plugins();
    $active_plugins = get_option('active_plugins', []);

    $plugins = [];

    foreach ($all_plugins as $path => $plugin) {
        $plugins[] = [
            'name'    => $plugin['Name'],
            'version' => $plugin['Version'],
            'active'  => in_array($path, $active_plugins, true),
        ];
    }

    // WordPress version
    global $wp_version;

    return [
        'wordpressVersion' => $wp_version,
        'theme' => $theme_data,
        'plugins' => $plugins,
    ];
}