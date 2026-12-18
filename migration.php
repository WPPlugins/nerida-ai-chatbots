<?php
if (!defined('ABSPATH')) exit;
/** One-time migration from the unpublished Chatmax/Nerida Chat Studio builds. */
final class NERIDANORA_Migration {
    static function run() {
        if (get_option('neridanora_migration_v1') === 'done') return true;
        $missing = new stdClass();
        foreach (['bots','daily_limit','usage_v2','privacy_mode','onboarding_pending','brand_font_cache_v1'] as $suffix) {
            $old = get_option('ncs_'.$suffix, $missing);
            if ($old !== $missing && get_option('neridanora_'.$suffix, $missing) === $missing) {
                add_option('neridanora_'.$suffix, $old, '', 'no');
                if (get_option('neridanora_'.$suffix, $missing) === $missing) return false;
            }
        }
        $old_keys=get_option('ncs_keys',$missing);
        if(is_array($old_keys)&&get_option('neridanora_keys',$missing)===$missing){
            $keys=[];
            foreach(NERIDANORA_Studio::providers() as $provider=>$label){
                $stored=$old_keys[$provider]??'';
                if(!is_string($stored)||$stored==='')continue;
                if(strpos($stored,'ncs1:')===0){
                    $plain=NERIDANORA_Security::open($provider,$stored);
                    $keys[$provider]=$plain!==''?(NERIDANORA_Security::seal($provider,$plain)?:$stored):$stored;
                }else{
                    $sealed=NERIDANORA_Security::seal($provider,$stored);
                    if($sealed===false)return false;
                    $keys[$provider]=$sealed;
                }
            }
            add_option('neridanora_keys',$keys,'','no');
            if(get_option('neridanora_keys',$missing)===$missing)return false;
        }
        // Do not inherit implicit font permission from older builds.
        $old = get_option('ncs_external_services', $missing);
        if (is_array($old) && get_option('neridanora_external_services', $missing) === $missing) {
            add_option('neridanora_external_services', ['ai'=>!empty($old['ai']), 'images'=>!empty($old['images'] ?? $old['assets'] ?? false), 'fonts'=>false], '', 'no');
            if(get_option('neridanora_external_services',$missing)===$missing)return false;
        }
        global $wpdb;
        $old_table = $wpdb->prefix.'ncs_chat_logs';
        $new_table = $wpdb->prefix.'neridanora_chat_logs';
        // A rename preserves all rows, primary keys and timestamps without copying sensitive data.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Inspect the legacy plugin-owned table before a one-time rename; stale schema cache could cause data loss.
        $old_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($old_table))) === $old_table;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the destination immediately before migration; never overwrite an existing conversation table.
        $new_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($new_table))) === $new_table;
        if ($old_exists && $new_exists) return false; // Never overwrite either transcript table.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic rename of a plugin-owned table preserves rows and IDs; WordPress has no table-rename API.
        if ($old_exists && false === $wpdb->query($wpdb->prepare('RENAME TABLE %i TO %i', $old_table, $new_table))) return false;
        // Old quota counters use hashed legacy identifiers and cannot be translated reliably.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Remove obsolete hashed quota rows from the legacy plugin during one-time migration; uncached atomic counters have no cached values.
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE option_name LIKE %s',$wpdb->options,$wpdb->esc_like('ncs_quota_').'%'));
        wp_clear_scheduled_hook('ncs_log_cleanup');
        update_option('neridanora_migration_v1', 'done', false);
        return get_option('neridanora_migration_v1') === 'done';
    }
}
