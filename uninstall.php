<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
// The renamed plugin shares storage with the unpublished previous build.
if (in_array('nerida-nora/nerida-nora.php',(array)get_option('active_plugins',[]),true) || (is_multisite() && isset(((array)get_site_option('active_sitewide_plugins',[]))['nerida-nora/nerida-nora.php']))) return;
// Only remove Nerida AI Chatbots data; legacy settings are retained for rollback.
delete_option('neridanora_migration_v1');
delete_option('neridanora_asset_choice_v1');
delete_option('neridanora_bots');
delete_option('neridanora_brand_font_cache_v1');
delete_option('neridanora_brand_font_permission');
delete_transient('neridanora_brand_font_retry_v1');
delete_option('neridanora_external_services');
delete_option('neridanora_privacy_mode');
delete_option('neridanora_keys');
delete_option('neridanora_daily_limit');
delete_option('neridanora_usage_v2');
delete_option('neridanora_onboarding_pending');
delete_transient('neridanora_welcome_redirect');
delete_transient('neridanora_google_fonts_catalog_v26');
delete_transient('neridanora_google_fonts_lock_v26');
global $wpdb;
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Remove plugin-owned tables and option rows during uninstall; cached results would be inappropriate.
$wpdb->query($wpdb->prepare("DELETE FROM %i WHERE option_name LIKE %s",$wpdb->options,$wpdb->esc_like('neridanora_quota_').'%'));
foreach (['_transient_neridanora_shared_', '_transient_timeout_neridanora_shared_', '_transient_neridanora_r_', '_transient_timeout_neridanora_r_', '_transient_neridanora_d_', '_transient_timeout_neridanora_d_', '_transient_neridanora_welcome_redirect_', '_transient_timeout_neridanora_welcome_redirect_', '_transient_neridanora_models_', '_transient_timeout_neridanora_models_'] as $neridanora_prefix) {
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Remove plugin-owned tables and option rows during uninstall; cached results would be inappropriate.
 $wpdb->query($wpdb->prepare("DELETE FROM %i WHERE option_name LIKE %s", $wpdb->options, $wpdb->esc_like($neridanora_prefix).'%'));
}

wp_clear_scheduled_hook('neridanora_log_cleanup');
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Remove plugin-owned tables and option rows during uninstall; cached results would be inappropriate.
$wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i',$wpdb->prefix.'neridanora_chat_logs'));
delete_option('neridanora_logs_schema');
