<?php
// The ready-made looks (Settings → Éter Radio → Preset). Each one is a small stylesheet in presets/ that only sets
// CSS variables on top of assets/eter-radio.css; "default" is that base stylesheet on its own, "none" has no styling.

namespace Eter\Radio;

if (!defined('ABSPATH')) {
    exit;
}

class Presets
{
    const NONE = 'none';
    const DEFAULT_PRESET = 'default';
    const SLUGS = ['default', 'editors-pick', 'pink-header', 'light', 'auto', 'dark', 'neon-night', 'sunset', 'ocean', 'retro-vinyl', 'none'];

    // Presets that build on another one: that one is loaded first (pink-header = Editor's Pick + a few changes).
    const PARENTS = ['pink-header' => 'editors-pick'];

    public static function is_valid($slug)
    {
        return in_array($slug, self::SLUGS, true);
    }

    // The stylesheets to load after the base stylesheet, in order.
    public static function chain($slug)
    {
        if ($slug === self::DEFAULT_PRESET || $slug === self::NONE || !self::is_valid($slug)) {
            return [];
        }
        $chain = [$slug];
        while (isset(self::PARENTS[$chain[0]])) {
            array_unshift($chain, self::PARENTS[$chain[0]]);
        }
        return $chain;
    }

    // Name, description and three colours (background, main colour, accent) for the cards on the settings page.
    public static function all()
    {
        return [
            'default' => [
                __('Éter default', 'eter-radio'),
                __('Plain and neutral: your theme’s font and colours, thin grey lines, no pictures. The best starting point for your own CSS.', 'eter-radio'),
                ['#ffffff', '#3c434a', '#7d7d7d'],
            ],
            'editors-pick' => [
                __('Editor’s Pick', 'eter-radio'),
                __('The dark radio look: charcoal blocks, a textured heading bar, lime accents, glowing gold, lime and teal rank numbers, a blinking live dot and Now playing as a bar fixed to the bottom of the screen.', 'eter-radio'),
                ['#171b20', '#2ea3a3', '#8dc63f'],
            ],
            'pink-header' => [
                __('Pink radio', 'eter-radio'),
                __('Editor’s Pick with pink buttons and rings, a dark textured heading bar, Arial and a thicker progress bar.', 'eter-radio'),
                ['#171b20', '#e91e63', '#8dc63f'],
            ],
            'light' => [
                __('Light', 'eter-radio'),
                __('Clean white blocks with dark text and a blue accent.', 'eter-radio'),
                ['#ffffff', '#2271b1', '#dba617'],
            ],
            'auto' => [
                __('Follow device', 'eter-radio'),
                __('Light, and automatically dark when the visitor’s phone or computer is set to dark mode.', 'eter-radio'),
                ['#ffffff', '#3b82f6', '#1d2125'],
            ],
            'dark' => [
                __('Dark', 'eter-radio'),
                __('Dark grey blocks with light text and a blue accent.', 'eter-radio'),
                ['#1d2125', '#3b82f6', '#fbbf24'],
            ],
            'neon-night' => [
                __('Neon night', 'eter-radio'),
                __('Black with cyan and magenta glow and a neon grid in the heading bar.', 'eter-radio'),
                ['#0a0a14', '#00e5ff', '#ff2bd6'],
            ],
            'sunset' => [
                __('Sunset', 'eter-radio'),
                __('Warm cream blocks with an orange-to-pink sunset in the heading bar.', 'eter-radio'),
                ['#fff8f2', '#ff6f3c', '#c2185b'],
            ],
            'ocean' => [
                __('Ocean', 'eter-radio'),
                __('Deep blue blocks with waves in the heading bar and turquoise accents.', 'eter-radio'),
                ['#0b2a3c', '#19b5d6', '#4de1c1'],
            ],
            'retro-vinyl' => [
                __('Retro vinyl', 'eter-radio'),
                __('Warm brown and amber with serif type and a record in the heading bar.', 'eter-radio'),
                ['#2a1c12', '#e39a2d', '#f3e3c3'],
            ],
            'none' => [
                __('None', 'eter-radio'),
                __('No styling at all: your theme and your own CSS do everything.', 'eter-radio'),
                ['#ffffff', '#ffffff', '#ffffff'],
            ],
        ];
    }
}
