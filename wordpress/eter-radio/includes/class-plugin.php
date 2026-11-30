<?php
// Wires the plugin into WordPress.

namespace Eter\Radio;

if (!defined('ABSPATH')) {
    exit;
}

class Plugin
{
    public static function boot()
    {
        add_action('init', [__CLASS__, 'init']);
        add_action('rest_api_init', ['Eter\\Radio\\Rest', 'register']);
        I18n::hooks();
        Rest::allow_through_blockers();
        if (is_admin()) {
            Admin::init();
        }
    }

    public static function init()
    {
        I18n::load();
        Requests::maybe_upgrade();
        Settings::ensure_key();
        Blocks::register();
    }

    public static function activate()
    {
        Requests::create_table();
        Settings::ensure_key();
    }
}
