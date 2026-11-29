<?php
// Settings → Éter Radio: the key to paste into Éter, the connection state, the blocks' refresh and appearance, and the
// recent requests.

namespace Eter\Radio;

if (!defined('ABSPATH')) {
    exit;
}

class Admin
{
    const SLUG = 'eter-radio';

    public static function init()
    {
        add_action('admin_menu', function () {
            $hook = add_options_page(__('Éter Radio', 'eter-radio'), __('Éter Radio', 'eter-radio'), 'manage_options',
                self::SLUG, [__CLASS__, 'page']);
            add_action('load-' . $hook, [__CLASS__, 'assets']);
        });
        add_action('admin_post_eter_radio_save', [__CLASS__, 'save']);
        add_filter('plugin_action_links_' . plugin_basename(ETER_RADIO_FILE), function ($links) {
            array_unshift($links, '<a href="' . esc_url(self::url()) . '">' . esc_html__('Settings', 'eter-radio') . '</a>');
            return $links;
        });
    }

    private static function url($msg = '')
    {
        return admin_url('options-general.php?page=' . self::SLUG . ($msg !== '' ? '&eter_msg=' . $msg : ''));
    }

    // The CSS box gets the WordPress code editor (syntax highlighting), when the user has it switched on.
    public static function assets()
    {
        $editor = wp_enqueue_code_editor(['type' => 'text/css']);
        if ($editor) {
            wp_add_inline_script('code-editor',
                'jQuery(function(){var t=document.getElementById("eter-custom-css");if(t){wp.codeEditor.initialize(t,'
                . wp_json_encode($editor) . ');}});');
        }
    }

    public static function save()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to do this.', 'eter-radio'));
        }
        check_admin_referer('eter_radio_save');
        $what = isset($_POST['what']) ? sanitize_key($_POST['what']) : 'settings';
        $msg = 'saved';
        if ($what === 'newkey') {
            Settings::reset_key();
            $msg = 'newkey';
        } elseif ($what === 'clear') {
            Requests::clear_finished();
            $msg = 'cleared';
        } else {
            Settings::save($_POST);
        }
        wp_safe_redirect(self::url($msg));
        exit;
    }

    private static function form_start($what)
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('eter_radio_save');
        echo '<input type="hidden" name="action" value="eter_radio_save">';
        echo '<input type="hidden" name="what" value="' . esc_attr($what) . '">';
    }

    // The classes and variables the stylesheet works with, for the "Styling with CSS" help on the page.
    private static function reference()
    {
        return [
            [__('Every block', 'eter-radio'), '.eter-block  .eter-now  .eter-next  .eter-top  .eter-request'],
            [__('Heading', 'eter-radio'), '.eter-header  .eter-header-text'],
            [__('A track', 'eter-radio'), '.eter-track  .eter-artist  .eter-sep  .eter-title  .eter-badge  .eter-time  .eter-plays'],
            [__('Lists and rows', 'eter-radio'), '.eter-list  .eter-item  .eter-is-request  .eter-empty  .eter-muted'],
            [__('Rank numbers', 'eter-radio'), '.eter-position  .eter-rank-top (1-3)  .eter-rank-high (4-10)  .eter-rank-1 … .eter-rank-20'],
            [__('Now playing', 'eter-radio'), '.eter-body  .eter-progress  .eter-progress-bar'],
            [__('Progress bar', 'eter-radio'), '.eter-progress  .eter-progress-bar  --eter-progress-height (4px)  --eter-progress-fill  --eter-progress-track'],
            [__('Song request', 'eter-radio'), '.eter-open  .eter-closed  .eter-search  .eter-results  .eter-result  .eter-button  .eter-error  .eter-mine  .eter-mine-title  .eter-mine-status'],
            [__('Variables', 'eter-radio'), '--eter-bg  --eter-bg-image  --eter-text  --eter-text-muted  --eter-primary  --eter-accent  --eter-rank-top  --eter-rank-high  --eter-font  --eter-font-size  --eter-radius  --eter-header-bg  --eter-header-text  --eter-rank-size  … (see assets/eter-radio.css)'],
        ];
    }

    public static function page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $state = State::get();
        $set = Settings::all();
        $online = State::online($state);
        $msg = isset($_GET['eter_msg']) ? sanitize_key($_GET['eter_msg']) : '';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Éter Radio', 'eter-radio'); ?></h1>
            <?php if ($msg === 'newkey') : ?>
                <div class="notice notice-warning"><p><?php esc_html_e('A new key was created. Paste it into Éter, otherwise Éter can no longer update the site.', 'eter-radio'); ?></p></div>
            <?php elseif ($msg === 'cleared') : ?>
                <div class="notice notice-success"><p><?php esc_html_e('Finished requests were cleared.', 'eter-radio'); ?></p></div>
            <?php elseif ($msg === 'saved') : ?>
                <div class="notice notice-success"><p><?php esc_html_e('Settings saved.', 'eter-radio'); ?></p></div>
            <?php endif; ?>

            <h2><?php esc_html_e('Connecting Éter', 'eter-radio'); ?></h2>
            <p><?php esc_html_e('In Éter, open Settings → Website, and enter these two values:', 'eter-radio'); ?></p>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Website address', 'eter-radio'); ?></th>
                    <td><code><?php echo esc_html(home_url('/')); ?></code></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Key', 'eter-radio'); ?></th>
                    <td>
                        <input type="text" class="regular-text code" readonly value="<?php echo esc_attr(Settings::key()); ?>" onfocus="this.select()">
                        <p class="description"><?php esc_html_e('Treat it like a password: with it anyone could change what the site shows.', 'eter-radio'); ?></p>
                        <?php self::form_start('newkey'); ?>
                            <?php submit_button(__('Create a new key', 'eter-radio'), 'secondary', 'submit', false); ?>
                        </form>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Connection', 'eter-radio'); ?></th>
                    <td><?php self::connection($state, $online); ?></td>
                </tr>
            </table>

            <h2><?php esc_html_e('Blocks', 'eter-radio'); ?></h2>
            <p><?php esc_html_e('Add the Now playing, Up next, Most played and Song request blocks in the block editor (Widgets category). In classic themes and page builders use the shortcodes [eter_now_playing], [eter_up_next count="5"], [eter_most_played period="week" count="10"] and [eter_request].', 'eter-radio'); ?></p>
            <?php self::form_start('settings'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="eter-language"><?php esc_html_e('Language', 'eter-radio'); ?></label></th>
                        <td>
                            <select id="eter-language" name="language">
                                <?php
                                $langs = [
                                    'en_US' => 'English',
                                    'nl_NL' => 'Nederlands',
                                    'hu_HU' => 'Magyar',
                                    'auto' => __('The site’s language', 'eter-radio'),
                                ];
                                foreach ($langs as $code => $name) {
                                    printf('<option value="%s"%s>%s</option>', esc_attr($code), selected($set['language'], $code, false), esc_html($name));
                                }
                                ?>
                            </select>
                            <p class="description"><?php esc_html_e('The language of the blocks on the site and of this page. With “The site’s language”, it follows Settings → General → Site Language (English if the plugin has no translation for it).', 'eter-radio'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="eter-refresh"><?php esc_html_e('Refresh the blocks every', 'eter-radio'); ?></label></th>
                        <td><input id="eter-refresh" name="refresh" type="number" min="5" max="120" value="<?php echo (int) $set['refresh']; ?>" class="small-text"> <?php esc_html_e('seconds', 'eter-radio'); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="eter-offline"><?php esc_html_e('Show the station as offline after', 'eter-radio'); ?></label></th>
                        <td><input id="eter-offline" name="offline_after" type="number" min="30" max="3600" value="<?php echo (int) $set['offline_after']; ?>" class="small-text"> <?php esc_html_e('seconds without an update from Éter (requests are closed meanwhile)', 'eter-radio'); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="eter-style"><?php esc_html_e('Stylesheet', 'eter-radio'); ?></label></th>
                        <td>
                            <select id="eter-style" name="style">
                                <option value="default"<?php selected($set['style'], 'default'); ?>><?php esc_html_e('Éter default (dark radio look)', 'eter-radio'); ?></option>
                                <option value="none"<?php selected($set['style'], 'none'); ?>><?php esc_html_e('None (plain, style it yourself)', 'eter-radio'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('The default stylesheet only sets CSS variables and classes, so everything can be overridden. With “None” the blocks have no styling of their own.', 'eter-radio'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="eter-custom-css"><?php esc_html_e('Your CSS', 'eter-radio'); ?></label></th>
                        <td>
                            <textarea id="eter-custom-css" name="custom_css" rows="12" class="large-text code"><?php echo esc_textarea($set['custom_css']); ?></textarea>
                            <p class="description"><?php esc_html_e('Loaded after the stylesheet, on every page that has an Éter block, and in the block editor. Example: .eter-block { --eter-primary: #e91e63; --eter-font: Georgia, serif; }', 'eter-radio'); ?></p>
                            <details>
                                <summary><?php esc_html_e('Classes and variables you can style', 'eter-radio'); ?></summary>
                                <table class="widefat striped" style="max-width:900px;margin-top:8px"><tbody>
                                    <?php foreach (self::reference() as $row) : ?>
                                        <tr><th scope="row"><?php echo esc_html($row[0]); ?></th><td><code><?php echo esc_html($row[1]); ?></code></td></tr>
                                    <?php endforeach; ?>
                                </tbody></table>
                            </details>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>

            <h2><?php esc_html_e('Recent requests', 'eter-radio'); ?></h2>
            <?php $rows = Requests::recent(); ?>
            <?php if (!$rows) : ?>
                <p><?php esc_html_e('No requests yet.', 'eter-radio'); ?></p>
            <?php else : ?>
                <?php $labels = Requests::status_labels(); ?>
                <table class="widefat striped" style="max-width:900px">
                    <thead><tr>
                        <th><?php esc_html_e('Time', 'eter-radio'); ?></th>
                        <th><?php esc_html_e('Artist', 'eter-radio'); ?></th>
                        <th><?php esc_html_e('Title', 'eter-radio'); ?></th>
                        <th><?php esc_html_e('Status', 'eter-radio'); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r) : ?>
                        <tr>
                            <td><?php echo esc_html(get_date_from_gmt($r['created_at'], get_option('date_format') . ' H:i')); ?></td>
                            <td><?php echo esc_html($r['artist']); ?></td>
                            <td><?php echo esc_html($r['title']); ?></td>
                            <td><?php echo esc_html(isset($labels[$r['status']]) ? $labels[$r['status']] : $r['status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php self::form_start('clear'); ?>
                    <p><?php submit_button(__('Clear finished requests', 'eter-radio'), 'secondary', 'submit', false); ?></p>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function connection(array $state, $online)
    {
        if (empty($state['synced_at'])) {
            esc_html_e('Éter has not connected yet.', 'eter-radio');
            return;
        }
        printf(
            /* translators: 1: online/offline, 2: time ago, 3: version */
            esc_html__('%1$s – last update %2$s ago, Éter %3$s.', 'eter-radio'),
            $online ? '<strong style="color:#1a7f37">' . esc_html__('Online', 'eter-radio') . '</strong>'
                    : '<strong style="color:#b32d2e">' . esc_html__('Offline', 'eter-radio') . '</strong>',
            esc_html(human_time_diff((int) $state['synced_at'], time())),
            esc_html(isset($state['version']) ? $state['version'] : '')
        );
        $owner = State::owner_info();
        if ($owner && !empty($owner['name'])) {
            echo '<br>';
            /* translators: %s: computer name */
            printf(esc_html__('Updated by: %s', 'eter-radio'), '<strong>' . esc_html($owner['name']) . '</strong>');
        }
        foreach (State::other_instances() as $other) {
            echo '<br><strong style="color:#b32d2e">';
            /* translators: 1: computer name, 2: Éter version */
            printf(esc_html__('Another Éter is also connected to this site: %1$s (Éter %2$s). Only one of them updates the site and receives the song requests; switch off the website connection in the other one.', 'eter-radio'),
                   esc_html(!empty($other['name']) ? $other['name'] : __('unnamed computer', 'eter-radio')),
                   esc_html(isset($other['version']) ? $other['version'] : ''));
            echo '</strong>';
        }
        echo '<br>';
        $req = isset($state['requests']) ? $state['requests'] : [];
        if (empty($req['enabled'])) {
            esc_html_e('Song requests are turned off in Éter.', 'eter-radio');
        } elseif (!empty($req['open'])) {
            esc_html_e('Song requests are open now.', 'eter-radio');
        } else {
            esc_html_e('Song requests are on, but closed at this hour.', 'eter-radio');
        }
        echo ' ';
        /* translators: %d: number of tracks */
        printf(esc_html__('Requestable tracks: %d.', 'eter-radio'), Catalog::count());
    }
}
