<?php
if (!defined('ABSPATH')) { exit; }

/** Credential storage, explicit service opt-ins and bounded public access. */
final class NERIDANORA_Security {
    const CONSENT = 'neridanora_external_services';
    const PREFIX = 'neridanora1:';

    public static function init() {
        add_action('admin_post_neridanora_services', [__CLASS__, 'save_consent']);
        add_action('admin_init', [__CLASS__, 'migrate_credentials']);
        add_action('admin_init', [__CLASS__, 'normalize_consent']);
        add_action('admin_init', [__CLASS__, 'privacy_policy_content']);
        add_action('neridanora_log_cleanup', [__CLASS__, 'cleanup_limits']);
        add_filter('rest_post_dispatch', [__CLASS__, 'no_cache'], 10, 3);
    }

    public static function privacy_policy_content() {
        if (!function_exists('wp_add_privacy_policy_content')) { return; }
        wp_add_privacy_policy_content('Nerida AI Chatbots', '<p>Nerida AI Chatbots sends messages, selected public website content and instructions to your authorized AI provider. Optional logs store messages, responses, session IDs, timestamps and optionally IP addresses for up to 30 days, subject to scheduled cleanup. Standard mode uses temporary IP-derived abuse-prevention counters. Default fonts and provider identification images are bundled locally. Optional external fonts require separate authorization; remote font requests may disclose browser IP addresses to Google. The optional WordPress AI Client routes requests through site-configured connectors and their provider policies. DPDPA and EU presets block remote frontend fonts and images. Review provider and host privacy policies.</p>');
    }

    public static function allowed($kind) {
        if(!in_array($kind,['ai','fonts','images'],true))return false;
        $settings = get_option(self::CONSENT, []);
        if(!is_array($settings))return false;
        // Older versions used a single opt-in for both fonts and remote images.
        if($kind==='images'&&!array_key_exists('images',$settings))return !empty($settings['assets']);
        return !empty($settings[$kind]);
    }

    /** Remove obsolete asset flags without changing existing AI, font or custom-image permissions. */
    public static function normalize_consent() {
        if (!current_user_can('manage_options')) return;
        $stored=get_option(self::CONSENT,[]);
        if (!is_array($stored)||!$stored) return;
        $normalized=['ai'=>self::allowed('ai'),'fonts'=>self::allowed('fonts'),'images'=>self::allowed('images')];
        if ($stored!==$normalized) update_option(self::CONSENT,$normalized,false);
    }

    public static function save_consent() {
        if (!current_user_can('manage_options')) wp_die('Permission denied','',['response'=>403]);
        check_admin_referer('neridanora_services');
        update_option(self::CONSENT, [
            'ai' => isset($_POST['allow_ai']) && is_string($_POST['allow_ai']) && sanitize_text_field(wp_unslash($_POST['allow_ai'])) === '1',
            'fonts'=>self::allowed('fonts'),
            'images' => isset($_POST['allow_images']) && is_string($_POST['allow_images']) && sanitize_text_field(wp_unslash($_POST['allow_images'])) === '1',
        ], false);
        wp_safe_redirect(admin_url('admin.php?page=neridanora-studio&tab=privacy&saved=1'));
        exit;
    }

    /** Called only by the capability- and nonce-protected onboarding handler. */
    public static function authorize_setup() {
        $settings=['ai'=>true,'images'=>self::allowed('images'),'fonts'=>self::allowed('fonts')];
        update_option(self::CONSENT,$settings,false);
        // update_option() may return false for unchanged values or a failed write.
        $saved=get_option(self::CONSENT,[]);
        return is_array($saved)&&$saved===$settings?$settings:false;
    }

    public static function consent_form() {
        ?> <section class="neridanora-panel neridanora-service-consent">
        <h2>External services</h2>
        <p>Nerida AI Chatbots makes no AI requests until you authorize the integration. AI requests send your selected provider credentials, model, messages, instructions and selected website reference text to that provider. Provider charges and data policies apply.</p>
        <form class="neridanora-settings-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="neridanora_services">
        <?php wp_nonce_field('neridanora_services'); ?><div class="neridanora-settings-savebar"><span class="neridanora-settings-save-state" role="status">External service permissions</span><button type="submit" class="neridanora-primary">Save service permissions</button></div>
        <label class="neridanora-toggle"><input type="checkbox" name="allow_ai" value="1" <?php checked(self::allowed('ai')); ?>> Authorize external AI services and model discovery</label>
        <p><strong>Provider icons:</strong> Included in the plugin. No external fetching or permission required.</p>
        <h3>Custom chatbot artwork</h3><p>Only applies to image URLs you manually enter for your own chatbot, not the built-in provider icons. Use your WordPress Media Library to avoid third-party requests.</p>
        <label class="neridanora-toggle"><input type="checkbox" name="allow_images" value="1" <?php checked(self::allowed('images')); ?>> Allow third-party URLs for custom chatbot artwork</label>
        <p>For Gemini, the provider currently restricts access by under-18 audiences and requires paid services for users in the EEA, Switzerland and UK. Verify the terms and eligibility of your intended audience before publishing.</p><p>Google Fonts and remote images can disclose a browser's IP address to their hosts. Privacy modes restrict remote frontend fonts, remote custom icons and local recording. Local typography is independent of privacy mode. Use Font permissions to manage optional external assets. Review the external service terms in the plugin readme before enabling.</p>
        </form></section><?php
    }

    /** Never permit caching of conversations (including error responses). */
    public static function no_cache($response, $server, $request) {
        if ((strpos($request->get_route(), '/nerida-ai-chatbots/v1/') === 0 || strpos($request->get_route(), '/nerida-nora/v1/') === 0) && is_object($response) && method_exists($response, 'header')) {
            $response->header('Cache-Control', 'no-store, private, max-age=0');
            $response->header('Pragma', 'no-cache');
        }
        return $response;
    }

    /** Read-only admin navigation; never use these values to authorize or mutate data. */
    public static function admin_query($name, $default = '') {
        if (!current_user_can('manage_options')) return $default;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing/filtering, with capability checks; POST actions verify their own nonces.
        return isset($_GET[$name]) && is_string($_GET[$name]) ? sanitize_text_field(wp_unslash($_GET[$name])) : $default;
    }

    public static function input_key($value) { return is_string($value) ? sanitize_key(wp_unslash($value)) : ''; }
    public static function as_array($value) { return is_array($value) ? $value : []; }
    public static function truncate($value, $length) {
        $value = (string) $value;
        if (strlen($value) > $length) {
            $value = function_exists('mb_strcut') ? mb_strcut($value, 0, $length, 'UTF-8') : substr($value, 0, $length);
            // Avoid dropping the entire string when a byte limit splits a UTF-8 character.
            for ($i = 0; $i < 3 && $value !== '' && !preg_match('//u', $value); $i++) { $value = substr($value, 0, -1); }
        }
        return wp_check_invalid_utf8($value);
    }
    public static function image_allowed($url, $admin = false) {
        if (!is_string($url) || !preg_match('~^https?://~i', $url) || preg_match('/[\x00-\x20\x7f]/', $url)) return false;
        $u = wp_parse_url($url);
        return is_array($u) && !empty($u['host']) && !isset($u['user']) && !isset($u['pass']) && (NERIDANORA_Privacy::local_image($url) || (self::allowed('images') && ($admin || !NERIDANORA_Privacy::strict())));
    }
    /** Validate configured links without corrupting percent-encoded paths or query values. */
    public static function contact_actions($raw, $public = false) {
        $rows = [];
        foreach (preg_split('/\r?\n/', substr((string)$raw, 0, 12000)) as $line) {
            if (count($rows) >= 6) break;
            $parts = array_map('trim', explode('|', $line, 3));
            if (count($parts) < 2) continue;
            $label = self::truncate(sanitize_text_field($parts[0]), 160);
            $url = $parts[1];
            if ($label === '' || strlen($url) > 1800 || preg_match('/[\x00-\x20\x7f]/', $url)) continue;
            $u = wp_parse_url($url);
            if (!is_array($u) || !isset($u['scheme'])) continue;
            $scheme = strtolower($u['scheme']);
            if (in_array($scheme, ['http','https'], true)) {
                if (empty($u['host']) || isset($u['user']) || isset($u['pass'])) continue;
            } elseif ($scheme === 'tel') {
                if (!preg_match('/^tel:\+?[0-9().-]{3,30}$/iD', $url)) continue;
            } elseif ($scheme === 'mailto') {
                if (empty($u['path']) || !is_email($u['path']) || preg_match('/%0[ad]/i', $url)) continue;
            } else { continue; }
            $url = esc_url_raw($url, ['http','https','tel','mailto']);
            if (!$url) continue;
            $icon = $parts[2] ?? '';
            if (strpos($icon, 'image:') === 0) {
                $image = esc_url_raw(substr($icon, 6), ['http','https']);
                $icon = $image && (!$public || self::image_allowed($image)) ? 'image:'.$image : '';
            } elseif (!isset(NERIDANORA_Studio::icons()[$icon])) { $icon = ''; }
            $rows[] = $label.' | '.$url.($icon !== '' ? ' | '.$icon : '');
        }
        return implode("\n", $rows);
    }

    public static function crypto_available() {
        return function_exists('openssl_encrypt') && function_exists('openssl_decrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true);
    }

    private static function secret($legacy=false) {
        $material = $legacy ? (defined('NCS_CREDENTIAL_SECRET') ? (string) NCS_CREDENTIAL_SECRET : wp_salt('auth')) : (defined('NERIDANORA_CREDENTIAL_SECRET') ? (string) NERIDANORA_CREDENTIAL_SECRET : (defined('NCS_CREDENTIAL_SECRET') ? (string) NCS_CREDENTIAL_SECRET : wp_salt('auth')));
        return hash_hmac('sha256', $legacy?'chatmax/credential/v1':'nerida-nora/credential/v1', $material, true);
    }

    public static function valid_key($key) {
        return is_string($key) && strlen($key) <= 4096 && !preg_match('/[^\x21-\x7e]/', $key);
    }

    public static function seal($provider, $key) {
        if (!self::crypto_available() || !self::valid_key($key) || $key === '') { return false; }
        try {
            $iv = random_bytes(12);
            $tag = '';
            $cipher = openssl_encrypt($key, 'aes-256-gcm', self::secret(), OPENSSL_RAW_DATA, $iv, $tag, 'nerida-nora:' . $provider, 16);
            return $cipher === false ? false : self::PREFIX . base64_encode($iv . $tag . $cipher);
        } catch (Throwable $e) { return false; }
    }

    public static function open($provider, $stored) {
        if (!is_string($stored) || !self::crypto_available()) { return ''; }
        $legacy=strpos($stored,'ncs1:')===0; $prefix=$legacy?'ncs1:':self::PREFIX;
        if(strpos($stored,$prefix)!==0)return '';
        $raw = base64_decode(substr($stored, strlen($prefix)), true);
        if ($raw === false || strlen($raw) < 29 || strlen($raw) > 4124) { return ''; }
        $value = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::secret($legacy), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), ($legacy?'chatmax:':'nerida-nora:') . $provider);
        return self::valid_key($value) ? $value : '';
    }

    public static function migrate_credentials() {
        if (!current_user_can('manage_options') || !self::crypto_available()) { return; }
        $keys = NERIDANORA_Studio::keys();
        $changed = false;
        foreach (NERIDANORA_Studio::providers() as $provider => $label) {
            $old = $keys[$provider] ?? '';
            if (!is_string($old) || $old === '' || strpos($old, self::PREFIX) === 0) { continue; }
            $plain=strpos($old,'ncs1:')===0?self::open($provider,$old):$old;
            $sealed = self::seal($provider, $plain);
            if ($sealed !== false) { $keys[$provider] = $sealed; $changed = true; }
        }
        if ($changed) { update_option(NERIDANORA_Studio::KEYS, $keys, false); }
    }

    // Public chat is intentionally anonymous. Origin checks deter browser-based cross-site abuse,
    // but do not authenticate direct HTTP clients. The quota below is the actual spend safeguard.
    public static function public_permission($request) {
        if (!self::allowed('ai')) { return NERIDANORA_Studio::error('AI services are not authorized by the site administrator.', 503); }
        $type = strtolower(trim(explode(';', (string) $request->get_header('content-type'))[0]));
        if ($type !== 'application/json') { return NERIDANORA_Studio::error('JSON requests are required.', 415); }
        if (strtolower((string) $request->get_header('sec-fetch-site')) === 'cross-site') { return NERIDANORA_Studio::error('Cross-site chat requests are not allowed.', 403); }
        $origin = (string) $request->get_header('origin');
        if ($origin !== '') {
            $u = wp_parse_url($origin);
            $h = wp_parse_url(home_url('/'));
            if (!is_array($u) || !is_array($h) || !isset($u['scheme'], $u['host'], $h['scheme'], $h['host']) || (isset($u['user']) || isset($u['pass']) || isset($u['query']) || isset($u['fragment']) || !empty($u['path'])) || !in_array($u['scheme'], ['http','https'], true) || strtolower($u['scheme']) !== strtolower($h['scheme']) || strtolower($u['host']) !== strtolower($h['host']) || (int) ($u['port'] ?? ($u['scheme'] === 'https' ? 443 : 80)) !== (int) ($h['port'] ?? ($h['scheme'] === 'https' ? 443 : 80))) { return NERIDANORA_Studio::error('Cross-origin chat requests are not allowed.', 403); }
        }
        if (strlen($request->get_body()) > 65536) { return NERIDANORA_Studio::error('Message is too large.', 413); }
        return true;
    }

    /** Atomic fixed-window counters, bypassing the non-atomic transient read/modify/write. */
    public static function throttle($key, $limit, $ttl) {
        global $wpdb;
        $limit = max(1, (int) $limit);
        $now = time();
        $expiry = $ttl > HOUR_IN_SECONDS ? (int) (floor($now / DAY_IN_SECONDS) * DAY_IN_SECONDS + 2 * DAY_IN_SECONDS) : (int) (floor($now / 60) * 60 + 180);
        $kind = strpos($key, 'neridanora_r_') === 0 ? 'ip' : 'shared';
        $name = 'neridanora_quota_' . $kind . '_' . $expiry . '_' . hash('sha256', $key);
        // Intentional direct SQL: conditional UPDATE is atomic even under concurrent workers.
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic quota counters bypass object caching; caching the result would break concurrent enforcement.
        $result = $wpdb->query($wpdb->prepare("UPDATE %i SET option_value = CAST(option_value AS UNSIGNED) + 1 WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d", $wpdb->options, $name, $limit));
        if ($result === 1) { return true; }
        if ($result === false) { return false; }
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic quota counters bypass object caching; caching the result would break concurrent enforcement.
        $insert = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, '1', 'no')", $wpdb->options, $name));
        if ($insert === 1) { return true; }
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic quota counters bypass object caching; caching the result would break concurrent enforcement.
        return $insert !== false && $wpdb->query($wpdb->prepare("UPDATE %i SET option_value = CAST(option_value AS UNSIGNED) + 1 WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d", $wpdb->options, $name, $limit)) === 1;
    }

    public static function cleanup_limits($ip_only = false) {
        global $wpdb;
        if ($ip_only) {
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic quota counters bypass object caching; caching the result would break concurrent enforcement.
            $wpdb->query($wpdb->prepare("DELETE FROM %i WHERE option_name LIKE %s", $wpdb->options, $wpdb->esc_like('neridanora_quota_ip_') . '%'));
        } else {
            foreach (['ip','shared'] as $kind) {
                $prefix = 'neridanora_quota_' . $kind . '_';
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic quota counters bypass object caching; caching the result would break concurrent enforcement.
                $wpdb->query($wpdb->prepare("DELETE FROM %i WHERE option_name LIKE %s AND CAST(SUBSTRING(option_name, %d, 10) AS UNSIGNED) < %d", $wpdb->options, $wpdb->esc_like($prefix) . '%', strlen($prefix) + 1, time()));
            }
        }
    }

    public static function notice_revision($bot) {
        $bot = NERIDANORA_Privacy::effective($bot);
        return hash_hmac('sha256', wp_json_encode([
            NERIDANORA_Privacy::mode(), (bool)$bot['chat_logging'], (bool)$bot['log_ip'],
            $bot['recording_title'], $bot['recording_message'], $bot['recording_button'],
            $bot['privacy_title'], $bot['privacy_message'], $bot['privacy_notice_body'], $bot['recording_notice_body'], $bot['privacy_button'], $bot['privacy_policy_label'], $bot['privacy_notice_style'], $bot['privacy_notice_align'], $bot['privacy_notice_icon'], $bot['privacy_notice_frequency'],
            $bot['provider'], $bot['model'], $bot['fallback_provider'], $bot['fallback_model'],
            get_privacy_policy_url(),
        ]), wp_salt('auth'));
    }

    public static function frontend_assets($bot) {
        foreach ($bot as $key => $value) {
            if (substr($key, -6) === '_image' && is_string($value) && $value !== '' && !self::image_allowed($value)) $bot[$key] = '';
        }
        return $bot;
    }
}
