<?php
// The catalogue of requestable tracks that Éter sends: [id, title, artist, folded search text].

namespace Eter\Radio;

if (!defined('ABSPATH')) {
    exit;
}

class Catalog
{
    public static function items()
    {
        $c = get_option('eter_radio_catalog', []);
        return is_array($c) ? $c : [];
    }

    public static function rev()
    {
        return (string) get_option('eter_radio_catalog_rev', '');
    }

    public static function count()
    {
        return count(self::items());
    }

    // Items: [id, title, artist]; the folded search text is added once here, not on every search.
    public static function save($rev, array $items)
    {
        foreach ($items as &$it) {
            $it[3] = self::fold($it[2] . ' ' . $it[1]);
        }
        unset($it);
        update_option('eter_radio_catalog', $items, false);
        update_option('eter_radio_catalog_rev', (string) $rev, false);
    }

    private static function row(array $it)
    {
        return ['id' => (int) $it[0], 'title' => (string) $it[1], 'artist' => (string) $it[2]];
    }

    public static function item($id)
    {
        foreach (self::items() as $it) {
            if ((int) $it[0] === (int) $id) {
                return self::row($it);
            }
        }
        return null;
    }

    // How many search results the request block shows at a time ("Show more" fetches the next page).
    const PAGE_SIZE = 50;

    // Case- and accent-insensitive search in title and artist; every word must match. Returns one page of results and
    // the total number of matches: ['items' => [['id', 'title', 'artist'], …], 'total' => n].
    public static function search($q, $page = 1, $per_page = self::PAGE_SIZE)
    {
        $words = preg_split('/\s+/u', self::fold($q), -1, PREG_SPLIT_NO_EMPTY);
        $items = [];
        $total = 0;
        if (!$words) {
            return ['items' => $items, 'total' => $total];
        }
        $offset = (max(1, (int) $page) - 1) * $per_page;
        foreach (self::items() as $it) {
            $hay = isset($it[3]) ? $it[3] : self::fold($it[2] . ' ' . $it[1]);
            foreach ($words as $w) {
                if (strpos($hay, $w) === false) {
                    continue 2;
                }
            }
            if ($total >= $offset && count($items) < $per_page) {
                $items[] = self::row($it);
            }
            $total++;
        }
        return ['items' => $items, 'total' => $total];
    }

    public static function fold($s)
    {
        // Accents first: after that a Latin text is plain ASCII, which strtolower() handles even without mbstring.
        $s = remove_accents((string) $s);
        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    }
}
