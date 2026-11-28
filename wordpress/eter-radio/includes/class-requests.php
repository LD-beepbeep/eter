<?php
// The song requests visitors placed, in a table of their own (the same table as plugin 1.x).

namespace Eter\Radio;

if (!defined('ABSPATH')) {
    exit;
}

class Requests
{
    const DB_VERSION = 1;

    // Statuses. new: waiting for Éter to collect it; pending: Éter has it, waiting for approval in the studio;
    // queued: in the playlist; played: has been on air; rejected: turned down in the studio; invalid: the track is
    // no longer available; removed: taken out of the playlist before it played.
    const STATUSES = ['new', 'pending', 'queued', 'played', 'rejected', 'invalid', 'removed'];

    public static function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'eter_requests';
    }

    public static function maybe_upgrade()
    {
        if ((int) get_option('eter_radio_db_version', 0) < self::DB_VERSION) {
            self::create_table();
        }
    }

    public static function create_table()
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $table = self::table();
        dbDelta("CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            item_id bigint(20) unsigned NOT NULL,
            title varchar(255) NOT NULL DEFAULT '',
            artist varchar(255) NOT NULL DEFAULT '',
            status varchar(16) NOT NULL DEFAULT 'new',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status)
        ) $charset;");
        update_option('eter_radio_db_version', self::DB_VERSION, false);
    }

    public static function add(array $item)
    {
        global $wpdb;
        $now = current_time('mysql', true);
        $wpdb->insert(self::table(), [
            'item_id' => (int) $item['id'],
            'title' => mb_substr((string) $item['title'], 0, 255),
            'artist' => mb_substr((string) $item['artist'], 0, 255),
            'status' => 'new',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $wpdb->insert_id;
    }

    // The requests Éter has not collected yet.
    public static function fresh($limit = 50)
    {
        global $wpdb;
        $table = self::table();
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, item_id, created_at FROM $table WHERE status = 'new' ORDER BY id ASC LIMIT %d",
            $limit
        ), ARRAY_A);
        $out = [];
        foreach ($rows ? $rows : [] as $r) {
            $out[] = [
                'id' => (int) $r['id'],
                'item' => (int) $r['item_id'],
                'time' => (int) strtotime($r['created_at'] . ' UTC'),
            ];
        }
        return $out;
    }

    public static function set_status($id, $status)
    {
        global $wpdb;
        if (!in_array($status, self::STATUSES, true)) {
            return;
        }
        $wpdb->update(self::table(), ['status' => $status, 'updated_at' => current_time('mysql', true)], ['id' => (int) $id]);
    }

    public static function status($id)
    {
        global $wpdb;
        $table = self::table();
        return $wpdb->get_var($wpdb->prepare("SELECT status FROM $table WHERE id = %d", (int) $id));
    }

    public static function recent($limit = 50)
    {
        global $wpdb;
        $table = self::table();
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, title, artist, status, created_at FROM $table ORDER BY id DESC LIMIT %d",
            $limit
        ), ARRAY_A);
        return $rows ? $rows : [];
    }

    public static function clear_finished()
    {
        global $wpdb;
        $table = self::table();
        // Requests that are still waiting stay, so nothing gets lost in the middle of a show.
        $wpdb->query("DELETE FROM $table WHERE status NOT IN ('new', 'pending', 'queued')");
    }

    public static function status_labels()
    {
        return [
            'new' => __('new', 'eter-radio'),
            'pending' => __('awaiting approval', 'eter-radio'),
            'queued' => __('in the playlist', 'eter-radio'),
            'played' => __('played', 'eter-radio'),
            'rejected' => __('rejected', 'eter-radio'),
            'invalid' => __('not available', 'eter-radio'),
            'removed' => __('removed from the playlist', 'eter-radio'),
        ];
    }
}
