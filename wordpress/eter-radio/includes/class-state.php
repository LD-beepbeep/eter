<?php
// What Éter last told the site: on air, up next, the most played lists, and which Éter installation is the owner.

namespace Eter\Radio;

if (!defined('ABSPATH')) {
    exit;
}

class State
{
    // ---- State sent by Éter -----------------------------------------------------------------------------------------

    public static function get()
    {
        $s = get_option('eter_radio_state', []);
        return is_array($s) ? $s : [];
    }

    public static function save(array $state)
    {
        update_option('eter_radio_state', $state, false);
    }

    public static function top()
    {
        $t = get_option('eter_radio_top', []);
        $t = is_array($t) ? $t : [];
        return $t + ['day' => [], 'week' => [], 'month' => []];
    }

    public static function save_top(array $top)
    {
        update_option('eter_radio_top', $top, false);
    }

    // ---- Recently played ---------------------------------------------------------------------------------------------
    // Éter only says what is on air now, so the site keeps the history itself: when the track on air changes, the one
    // that was on air is added to this list (newest first, 20 kept).

    const RECENT_KEEP = 20;

    public static function recent()
    {
        $r = get_option('eter_radio_recent', []);
        return is_array($r) ? $r : [];
    }

    // A track is the same track while artist, title and start time are the same.
    private static function track_key($t)
    {
        return (isset($t['artist']) ? $t['artist'] : '') . '|' . (isset($t['title']) ? $t['title'] : '') . '|'
            . (isset($t['start']) ? (int) $t['start'] : 0);
    }

    // Called with the track that was on air at the previous sync and the one that is on air now.
    public static function note_played($prev, $now)
    {
        if (!is_array($prev) || (trim((string) $prev['title']) === '' && trim((string) $prev['artist']) === '')) {
            return;
        }
        $key = self::track_key($prev);
        if (is_array($now) && self::track_key($now) === $key) {
            return;                                   // still the same track
        }
        $list = self::recent();
        if ($list && self::track_key($list[0]) === $key) {
            return;                                   // already noted
        }
        array_unshift($list, [
            'title' => (string) $prev['title'],
            'artist' => (string) $prev['artist'],
            'start' => (int) $prev['start'],
            'duration' => (int) $prev['duration'],
            'request' => !empty($prev['request']),
        ]);
        update_option('eter_radio_recent', array_slice($list, 0, self::RECENT_KEEP), false);
    }

    // Éter has synced recently enough for the site to treat the station as online.
    public static function online(array $state = null)
    {
        $state = $state === null ? self::get() : $state;
        $at = (int) (isset($state['synced_at']) ? $state['synced_at'] : 0);
        return $at > 0 && time() - $at <= Settings::all()['offline_after'];
    }

    public static function requests_open(array $state = null)
    {
        $state = $state === null ? self::get() : $state;
        return self::online($state) && !empty($state['requests']['open']);
    }

    // What the blocks and the front-end script get.
    public static function public_state()
    {
        $s = self::get();
        $online = self::online($s);
        return [
            'online' => $online,
            'server_time' => (int) round(microtime(true) * 1000),
            'now' => $online && isset($s['now']) ? $s['now'] : null,
            'next' => $online && isset($s['next']) ? $s['next'] : [],
            'requests' => [
                'enabled' => $online && !empty($s['requests']['enabled']),
                'open' => self::requests_open($s),
            ],
            // The most played songs (24 hours, 7 days, 30 days); the last known list stays while the station is off air.
            'top' => self::top(),
            // The tracks that were on air before the current one, newest first; the last known list stays while the
            // station is off air.
            'recent' => self::recent(),
            // The most requested tracks (24 hours, 7 days, 30 days, all time), counted from the requests on this site.
            'requested' => Requests::top_all(),
        ];
    }

    // ---- Several Éter installations on one site ---------------------------------------------------------------------
    // Every Éter sends an instance id and its computer name. Only one of them (the "owner") updates what the site
    // shows and receives the song requests; the others get a warning back, and the admin page lists them. The owner
    // is the instance that is on air; if it stops syncing, the next instance to sync takes over.

    public static function instances()
    {
        $list = get_option('eter_radio_instances', []);
        return is_array($list) ? $list : [];
    }

    // Records the syncing instance and decides whether it is the owner. Returns [isOwner, ownerInfo, others].
    public static function claim($id, $name, $version, $on_air)
    {
        $now = time();
        $stale = Settings::all()['offline_after'];
        $list = self::instances();
        foreach ($list as $k => $i) {
            if ($now - (int) (isset($i['last']) ? $i['last'] : 0) > 86400) {
                unset($list[$k]);                       // not seen for a day: forgotten
            }
        }
        $prev = isset($list[$id]) ? $list[$id] : [];
        $since = $on_air ? ((int) (isset($prev['on_air_since']) ? $prev['on_air_since'] : 0) ?: $now) : 0;
        $list[$id] = [
            'name' => $name,
            'version' => $version,
            'last' => $now,
            'on_air' => $on_air,
            'on_air_since' => $since,
        ];
        $owner = (string) get_option('eter_radio_owner', '');
        $owner_alive = $owner !== '' && isset($list[$owner]) && $now - (int) $list[$owner]['last'] <= $stale;
        if (!$owner_alive) {
            $owner = $id;                               // no live owner: this one takes over
        } elseif ($owner !== $id && $on_air && empty($list[$owner]['on_air'])) {
            $owner = $id;                               // this one is on air, the owner is not
        }
        update_option('eter_radio_owner', $owner, false);
        update_option('eter_radio_instances', $list, false);
        $others = [];
        foreach ($list as $k => $i) {
            if ($k !== $id && $now - (int) $i['last'] <= $stale) {
                $others[] = ['name' => (string) $i['name'], 'on_air' => !empty($i['on_air']), 'owner' => $k === $owner];
            }
        }
        return [$owner === $id, isset($list[$owner]) ? $list[$owner] : null, $others];
    }

    // Live instances other than the owner (for the admin page).
    public static function other_instances()
    {
        $now = time();
        $stale = Settings::all()['offline_after'];
        $owner = (string) get_option('eter_radio_owner', '');
        $out = [];
        foreach (self::instances() as $k => $i) {
            if ($k !== $owner && $now - (int) (isset($i['last']) ? $i['last'] : 0) <= $stale) {
                $out[] = $i;
            }
        }
        return $out;
    }

    public static function owner_info()
    {
        $owner = (string) get_option('eter_radio_owner', '');
        $list = self::instances();
        return isset($list[$owner]) ? $list[$owner] : null;
    }
}
