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

    // Case- and accent-insensitive search in title and artist; every word must match.
    public static function search($q, $limit = 25)
    {
        $words = preg_split('/\s+/u', self::fold($q), -1, PREG_SPLIT_NO_EMPTY);
        if (!$words) {
            return [];
        }
        $out = [];
        foreach (self::items() as $it) {
            $hay = isset($it[3]) ? $it[3] : self::fold($it[2] . ' ' . $it[1]);
            $ok = true;
            foreach ($words as $w) {
                if (strpos($hay, $w) === false) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $out[] = self::row($it);
                if (count($out) >= $limit) {
                    break;
                }
            }
        }
        return $out;
    }

    public static function fold($s)
    {
        // Accents first: after that a Latin text is plain ASCII, which strtolower() handles even without mbstring.
        $s = remove_accents((string) $s);
        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    }
}
