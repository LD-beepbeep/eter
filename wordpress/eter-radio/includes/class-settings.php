<?php
// The plugin's settings and the shared key.

namespace Eter\Radio;

if (!defined('ABSPATH')) {
    exit;
}

class Settings
{
    const OPTION = 'eter_radio_settings';
    const KEY_OPTION = 'eter_radio_key';
    const LANGUAGES = ['en_US', 'nl_NL', 'hu_HU', 'auto'];
    // default: the bundled stylesheet; none: no bundled styling at all (the theme and your own CSS do everything).
    const STYLES = ['default', 'none'];

    public static function all()
    {
        $s = get_option(self::OPTION, []);
        if (!is_array($s)) {
            $s = [];
        }
        $lang = isset($s['language']) ? (string) $s['language'] : 'en_US';
        $style = isset($s['style']) ? (string) $s['style'] : 'default';
        return [
            'language' => in_array($lang, self::LANGUAGES, true) ? $lang : 'en_US',
            'refresh' => max(5, min(120, (int) (isset($s['refresh']) ? $s['refresh'] : 10))),
            'offline_after' => max(30, min(3600, (int) (isset($s['offline_after']) ? $s['offline_after'] : 90))),
            'style' => in_array($style, self::STYLES, true) ? $style : 'default',
            'custom_css' => isset($s['custom_css']) ? (string) $s['custom_css'] : '',
        ];
    }

    // Cleans what the settings form sends.
    public static function sanitize(array $in)
    {
        $lang = isset($in['language']) ? (string) $in['language'] : 'en_US';
        $style = isset($in['style']) ? (string) $in['style'] : 'default';
        return [
            'refresh' => max(5, min(120, (int) (isset($in['refresh']) ? $in['refresh'] : 10))),
            'offline_after' => max(30, min(3600, (int) (isset($in['offline_after']) ? $in['offline_after'] : 90))),
            'language' => in_array($lang, self::LANGUAGES, true) ? $lang : 'en_US',
            'style' => in_array($style, self::STYLES, true) ? $style : 'default',
            'custom_css' => self::clean_css(isset($in['custom_css']) ? (string) wp_unslash($in['custom_css']) : ''),
        ];
    }

    // Only the administrator can save this, but it is still printed inside a <style> element: no tags, no closing tag.
    public static function clean_css($css)
    {
        $css = wp_strip_all_tags($css);
        $css = str_ireplace('</style', '', $css);
        return trim(substr($css, 0, 100000));
    }

    public static function save(array $in)
    {
        update_option(self::OPTION, self::sanitize($in), false);
    }

    public static function key()
    {
        return (string) get_option(self::KEY_OPTION, '');
    }

    public static function new_key()
    {
        return wp_generate_password(40, false, false);
    }

    public static function ensure_key()
    {
        if (self::key() === '') {
            update_option(self::KEY_OPTION, self::new_key(), false);
        }
    }

    public static function reset_key()
    {
        update_option(self::KEY_OPTION, self::new_key(), false);
    }
}
