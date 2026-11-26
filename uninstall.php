<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Removes this plugin's own data and nothing else:
 *
 * - Always: the free plugin's settings, except a paid thread placement
 *   (anything but the Comments tab) while the paid add-on is installed.
 * - Only when the paid add-on is not installed: the add-on's settings, its
 *   per-product values (the "Turn Disqus off" switch and the identifiers,
 *   kept in the product box of version 3 and of the add-on), the stored license and the scheduled license check.
 *   While the add-on is installed those stay, so its license and settings
 *   are not lost; the add-on removes them when it is deleted itself.
 *
 * The add-on's own scheduled license events (woo_disqus_license_check and
 * woo_disqus_license_turn_off) are cleared on every site. The event names
 * that version 3 and older Zamartz plugins share (zamartz_api_cron_schedule_*)
 * are cleared only on a single-site install and only when no active plugin
 * still listens for them; on a network they are left alone, because
 * has_action() only sees the plugins loaded in this request.
 * The Disqus plugin's options, the replaced legacy plugin's option and the
 * shared ZAMARTZ "share anonymous events" choice are left alone.
 *
 * Another copy of this plugin (any other folder whose main file is
 * wp-dis-comments-and-ratings-woo.php, of any version, 3.x included) uses the
 * same settings. While one is installed, active or not, nothing is deleted on
 * any site. On a network the installed plugins are one list for every site,
 * so this is decided once, before the loop over the sites. A plugin counts
 * only while its main file is still on disk: WordPress keeps get_plugins()
 * for the request, so a copy deleted earlier in the same request (WP-CLI, a
 * bulk Delete) is still listed.
 *
 * @link       https://zamartz.com
 * @since      1.0.0
 *
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'woo_disqus_uninstall_lists_another_copy' ) ) {
	/**
	 * Whether a list of plugins has another installed plugin with the given main file name, its file still on disk.
	 *
	 * @since 4.1.2
	 *
	 * @param array  $plugin_files     Plugins as WordPress names them (folder/file.php).
	 * @param string $main_file_name   The main file to look for, such as wp-dis-comments-and-ratings-woo.php.
	 * @param string $this_plugin_file The copy being uninstalled, as WordPress names it ('' for none).
	 * @return bool
	 */
	function woo_disqus_uninstall_lists_another_copy( $plugin_files, $main_file_name, $this_plugin_file ) {
		foreach ( (array) $plugin_files as $plugin_file ) {
			$plugin_file  = (string) $plugin_file;
			$is_a_copy    = $main_file_name === basename( $plugin_file ) && '.' !== dirname( $plugin_file );
			$is_this_copy = (string) $this_plugin_file === $plugin_file;

			// The list can name a copy whose files were deleted earlier in this request: it is not installed.
			if ( $is_a_copy && ! $is_this_copy && file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
				return true;
			}
		}
		return false;
	}
}

/*
 * The copy being uninstalled, as WordPress names it. Not from __DIR__ (PHP resolves symlinks there), and not from
 * WP_UNINSTALL_PLUGIN (WordPress defines it once a request, so a second copy deleted in the same request would still
 * see the first one's name). Worked out here on each include.
 */
$woo_disqus_this_copy = dirname( plugin_basename( __FILE__ ) ) . '/wp-dis-comments-and-ratings-woo.php';

if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

// get_plugins() keeps the list it read earlier in this request, and deleting a plugin's files does not clear it.
wp_clean_plugins_cache( false );
$woo_disqus_installed_plugin_files = array_keys( (array) get_plugins() );

// Another copy of this plugin installed, active or not: keep every site's settings.
if ( woo_disqus_uninstall_lists_another_copy( $woo_disqus_installed_plugin_files, 'wp-dis-comments-and-ratings-woo.php', $woo_disqus_this_copy ) ) {
	return;
}

$woo_disqus_prefix = 'woo_disqus_';

$woo_disqus_free_options = array(
	'shortcode_value',
	'product_detail_toggle',
	'show_in_detail',
	'detail_placement',
	'paid_add_on_notice_dismissed', // Left over from 4.0.0 and 4.0.1, which had a one-time notice that could be closed.
);

$woo_disqus_paid_add_on_options = array(
	// Paid settings.
	'custom_insert_indentifier_detail_1',
	'comments_toggle',
	'show_comment_count',
	'comment_count_placement',
	'custom_insert_indentifier_detail_2',
	'product_list_toggle',
	'show_in_list',
	'list_placement',
	'custom_insert_indentifier_list',
	'auto_assign_shortcode_toggle',
	'post_identifier_global',
	'legacy_import',
	// License and its scheduled check.
	'api_license_key',
	'api_password',
	'api_product_id',
	'api_purchase_emails',
	'api_get_response',
	'api_admin_notice_data',
	'api_pending_disable',
	'api_unanswered_checks',
	'cron_log',
	'network_admin_api_status',
	'license_events_moved',
);

$woo_disqus_paid_add_on_product_meta = array(
	'disable_disqus_product',
	'override_identifier_product',
	'post_identifier_product',
	'manual_post_identifier_product',
);

$woo_disqus_own_license_events = array(
	'woo_disqus_license_check',
	'woo_disqus_license_turn_off',
);

$woo_disqus_shared_license_events = array(
	'zamartz_api_cron_schedule_twice_monthly',
	'zamartz_api_cron_schedule_admin_notice',
);

// Is the paid add-on installed (active or not), its files still on disk? Its main file has a fixed name.
$woo_disqus_is_add_on_installed = woo_disqus_uninstall_lists_another_copy( $woo_disqus_installed_plugin_files, 'comments-and-ratings-for-ecommerce-paid-add-on.php', '' );

$woo_disqus_options_to_delete      = $woo_disqus_free_options;
$woo_disqus_product_meta_to_delete = array();
if ( ! $woo_disqus_is_add_on_installed ) {
	$woo_disqus_options_to_delete      = array_merge( $woo_disqus_options_to_delete, $woo_disqus_paid_add_on_options );
	$woo_disqus_product_meta_to_delete = array_merge( $woo_disqus_product_meta_to_delete, $woo_disqus_paid_add_on_product_meta );
}

$woo_disqus_remove_site_data = static function () use ( $woo_disqus_prefix, $woo_disqus_options_to_delete, $woo_disqus_product_meta_to_delete, $woo_disqus_is_add_on_installed, $woo_disqus_own_license_events, $woo_disqus_shared_license_events ) {
	foreach ( $woo_disqus_options_to_delete as $woo_disqus_option_name ) {
		// While the add-on is installed, a paid thread placement stays: the add-on reads it (since 4.1.2).
		if ( 'detail_placement' === $woo_disqus_option_name && $woo_disqus_is_add_on_installed ) {
			$woo_disqus_placement = get_option( $woo_disqus_prefix . 'detail_placement' );
			if ( false !== $woo_disqus_placement && 'show_seperate_tab' !== $woo_disqus_placement ) {
				continue;
			}
		}
		delete_option( $woo_disqus_prefix . $woo_disqus_option_name );
	}
	foreach ( $woo_disqus_product_meta_to_delete as $woo_disqus_meta_key ) {
		delete_post_meta_by_key( $woo_disqus_prefix . $woo_disqus_meta_key );
	}
	if ( $woo_disqus_is_add_on_installed ) {
		return;
	}
	foreach ( $woo_disqus_own_license_events as $woo_disqus_event_name ) {
		wp_clear_scheduled_hook( $woo_disqus_event_name );
	}
	if ( is_multisite() ) {
		return;
	}
	foreach ( $woo_disqus_shared_license_events as $woo_disqus_event_name ) {
		// Another active Zamartz plugin (an older all-in-one one) may still use the shared event.
		if ( ! has_action( $woo_disqus_event_name ) ) {
			wp_clear_scheduled_hook( $woo_disqus_event_name );
		}
	}
};

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $woo_disqus_site_id ) {
		switch_to_blog( (int) $woo_disqus_site_id );
		$woo_disqus_remove_site_data();
		restore_current_blog();
	}
	if ( ! $woo_disqus_is_add_on_installed ) {
		delete_site_transient( 'woo_disqus_paid_add_on_update' );
		delete_site_transient( 'woo_disqus_paid_add_on_information' );
		delete_site_transient( 'woo_disqus_network_license_site' );
	}
} else {
	$woo_disqus_remove_site_data();
	if ( ! $woo_disqus_is_add_on_installed ) {
		delete_site_transient( 'woo_disqus_paid_add_on_update' );
		delete_site_transient( 'woo_disqus_paid_add_on_information' );
	}
}

// An anonymous "deleted" event, only if the site owner agreed to share them. The shared sender checks that itself.
if ( ! function_exists( 'send_zamartz_tracker_request' ) ) {
	require_once __DIR__ . '/admin/zamartz/helper/core-zamartz-functions.php';
}
send_zamartz_tracker_request(
	array(
		'ec' => 'wp-dis-comments-and-ratings-woo',
		'ea' => 'delete',
		'el' => 'plugin options deleted',
	)
);
