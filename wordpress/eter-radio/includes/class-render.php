<?php
// The HTML of the blocks. Nothing here sets a colour, a font or a layout: every element has its own CSS class, so the
// look is entirely up to the stylesheet. assets/eter-radio.js builds the same markup when it refreshes the blocks, so
// keep the two in step.

namespace Eter\Radio;

if (!defined('ABSPATH')) {
    exit;
}

class Render
{
    // Top 3: eter-rank-top, 4th-10th: eter-rank-high (the same split as the RadioDJ plugin); every position also gets
    // eter-rank-N, so single places can be styled (a medal image for number 1, for instance).
    public static function rank_classes($n)
    {
        $c = 'eter-rank-' . (int) $n;
        if ($n <= 3) {
            $c .= ' eter-rank-top';
        } elseif ($n <= 10) {
            $c .= ' eter-rank-high';
        }
        return $c;
    }

    public static function position($n)
    {
        return '<span class="eter-position ' . self::rank_classes($n) . '">' . (int) $n . '</span>';
    }

    public static function header($text, $default, $show)
    {
        if (!$show) {
            return '';
        }
        $text = trim((string) $text);
        return '<div class="eter-header"><span class="eter-header-text">' . esc_html($text !== '' ? $text : $default)
            . '</span></div>';
    }

    public static function track($t)
    {
        $artist = trim((string) (isset($t['artist']) ? $t['artist'] : ''));
        $title = trim((string) (isset($t['title']) ? $t['title'] : ''));
        return '<span class="eter-track"><span class="eter-artist">' . esc_html($artist) . '</span>'
            . ($artist !== '' && $title !== '' ? '<span class="eter-sep"> – </span>' : '')
            . '<span class="eter-title">' . esc_html($title) . '</span>'
            . (!empty($t['request']) ? '<span class="eter-badge">' . esc_html__('request', 'eter-radio') . '</span>' : '')
            . '</span>';
    }

    private static function offline_or($online, $text)
    {
        return $online ? $text : __('The station is offline right now.', 'eter-radio');
    }

    public static function now($a)
    {
        $s = State::public_state();
        $progress = !empty($a['showProgress']);
        $body = $s['now']
            ? self::track($s['now'])
            : '<span class="eter-muted">' . esc_html(self::offline_or($s['online'], __('Nothing is playing right now.', 'eter-radio'))) . '</span>';
        return '<div class="eter-block eter-now" data-eter="now" data-progress="' . ($progress ? '1' : '0') . '">'
            . self::header(isset($a['heading']) ? $a['heading'] : '', __('Now playing', 'eter-radio'), !empty($a['showHeading']))
            . '<div class="eter-body">' . $body . '</div>'
            . ($progress ? '<div class="eter-progress"><span class="eter-progress-bar"></span></div>' : '')
            . '</div>';
    }

    public static function next($a)
    {
        $count = max(1, min(20, (int) (isset($a['count']) ? $a['count'] : 5)));
        $times = !empty($a['showTimes']);
        $s = State::public_state();
        $items = '';
        foreach (array_slice($s['next'], 0, $count) as $t) {
            $time = !empty($t['start']) ? wp_date('H:i', (int) floor($t['start'] / 1000)) : '';
            $items .= '<li class="eter-item' . (!empty($t['request']) ? ' eter-is-request' : '') . '">'
                . ($times ? '<span class="eter-time">' . esc_html($time) . '</span>' : '')
                . self::track($t) . '</li>';
        }
        if ($items === '') {
            $items = '<li class="eter-item eter-empty eter-muted">'
                . esc_html(self::offline_or($s['online'], __('No upcoming tracks yet.', 'eter-radio'))) . '</li>';
        }
        return '<div class="eter-block eter-next" data-eter="next" data-count="' . $count . '" data-times="' . ($times ? '1' : '0') . '">'
            . self::header(isset($a['heading']) ? $a['heading'] : '', __('Up next', 'eter-radio'), !empty($a['showHeading']))
            . '<ol class="eter-list">' . $items . '</ol></div>';
    }

    // Recently played: the tracks that were on air before the current one, newest first, with the time they started.
    public static function recent($a)
    {
        $count = max(1, min(20, (int) (isset($a['count']) ? $a['count'] : 5)));
        $times = !empty($a['showTimes']);
        $s = State::public_state();
        $items = '';
        foreach (array_slice($s['recent'], 0, $count) as $t) {
            $time = !empty($t['start']) ? wp_date('H:i', (int) floor($t['start'] / 1000)) : '';
            $items .= '<li class="eter-item' . (!empty($t['request']) ? ' eter-is-request' : '') . '">'
                . ($times ? '<span class="eter-time">' . esc_html($time) . '</span>' : '')
                . self::track($t) . '</li>';
        }
        if ($items === '') {
            $items = '<li class="eter-item eter-empty eter-muted">' . esc_html__('Nothing has been played yet.', 'eter-radio') . '</li>';
        }
        return '<div class="eter-block eter-recent" data-eter="recent" data-count="' . $count . '" data-times="' . ($times ? '1' : '0') . '">'
            . self::header(isset($a['heading']) ? $a['heading'] : '', __('Recently played', 'eter-radio'), !empty($a['showHeading']))
            . '<ol class="eter-list">' . $items . '</ol></div>';
    }

    public static function top($a)
    {
        $period = isset($a['period']) && in_array($a['period'], ['day', 'week', 'month'], true) ? $a['period'] : 'week';
        $count = max(1, min(20, (int) (isset($a['count']) ? $a['count'] : 10)));
        $plays = !empty($a['showPlays']);
        $s = State::public_state();
        $list = isset($s['top'][$period]) ? (array) $s['top'][$period] : [];
        $items = '';
        $n = 0;
        foreach (array_slice($list, 0, $count) as $t) {
            $n++;
            $p = (int) $t['plays'];
            $items .= '<li class="eter-item">' . self::position($n) . self::track($t)
                . ($plays ? '<span class="eter-plays">' . esc_html($p === 1 ? __('1 play', 'eter-radio')
                                                                             : sprintf(__('%d plays', 'eter-radio'), $p)) . '</span>' : '')
                . '</li>';
        }
        if ($items === '') {
            $items = '<li class="eter-item eter-empty eter-muted">' . esc_html__('No plays in this period yet.', 'eter-radio') . '</li>';
        }
        return '<div class="eter-block eter-top" data-eter="top" data-period="' . esc_attr($period) . '" data-count="' . $count
            . '" data-plays="' . ($plays ? '1' : '0') . '">'
            . self::header(isset($a['heading']) ? $a['heading'] : '', __('Most played', 'eter-radio'), !empty($a['showHeading']))
            . '<ol class="eter-list eter-ranked">' . $items . '</ol></div>';
    }

    // Most requested: the same list as Most played (so it looks the same), counted from the requests made on the site.
    public static function requested($a)
    {
        $period = isset($a['period']) && in_array($a['period'], ['day', 'week', 'month', 'all'], true) ? $a['period'] : 'month';
        $count = max(1, min(20, (int) (isset($a['count']) ? $a['count'] : 10)));
        $counts = !empty($a['showCounts']);
        $s = State::public_state();
        $list = isset($s['requested'][$period]) ? (array) $s['requested'][$period] : [];
        $items = '';
        $n = 0;
        foreach (array_slice($list, 0, $count) as $t) {
            $n++;
            $c = (int) $t['count'];
            $items .= '<li class="eter-item">' . self::position($n) . self::track($t)
                . ($counts ? '<span class="eter-plays eter-request-count">' . esc_html($c === 1 ? __('1 request', 'eter-radio')
                                                                                                : sprintf(__('%d requests', 'eter-radio'), $c)) . '</span>' : '')
                . '</li>';
        }
        if ($items === '') {
            $items = '<li class="eter-item eter-empty eter-muted">' . esc_html__('No requests in this period yet.', 'eter-radio') . '</li>';
        }
        return '<div class="eter-block eter-top eter-requested" data-eter="requested" data-period="' . esc_attr($period) . '" data-count="' . $count
            . '" data-counts="' . ($counts ? '1' : '0') . '">'
            . self::header(isset($a['heading']) ? $a['heading'] : '', __('Most requested', 'eter-radio'), !empty($a['showHeading']))
            . '<ol class="eter-list eter-ranked">' . $items . '</ol></div>';
    }

    public static function request($a)
    {
        $s = State::public_state();
        $open = !empty($s['requests']['open']);
        $ph = esc_attr__('Search for an artist or title…', 'eter-radio');
        return '<div class="eter-block eter-request" data-eter="request">'
            . self::header(isset($a['heading']) ? $a['heading'] : '', __('Song request', 'eter-radio'), !empty($a['showHeading']))
            . '<div class="eter-closed eter-muted"' . ($open ? ' hidden' : '') . '>'
            . esc_html(self::offline_or($s['online'], __('Requests are closed right now.', 'eter-radio'))) . '</div>'
            . '<div class="eter-open"' . ($open ? '' : ' hidden') . '>'
            . '<input type="search" class="eter-search" autocomplete="off" placeholder="' . $ph . '" aria-label="' . $ph . '">'
            . '<ul class="eter-results"></ul></div>'
            . '<div class="eter-mine" hidden></div>'
            . '</div>';
    }
}
