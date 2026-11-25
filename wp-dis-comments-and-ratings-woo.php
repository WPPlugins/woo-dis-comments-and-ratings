<?php
/**
 * Plugin bootstrap file.
 *
 * @link              https://zamartz.com
 * @since             1.0.0
 * @package           Wp_Woo_Dis_Comments_And_Ratings
 *
 * @wordpress-plugin
 * Plugin Name:          Comments and Ratings for eCommerce
 * Plugin URI:           https://zamartz.com/product/woocommerce-disqus-comments-and-ratings/
 * Description:          Shows the Disqus comment thread on WooCommerce product pages in its own product tab (or, on block themes, wherever you put the Product comments block), and stops the Disqus plugin from drawing its own comments on products. A separate paid add-on adds more placements, comment counts and product identifiers.
 * Version:              4.1.0
 * Requires at least:    7.0
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Zachary Martz
 * Author URI:           https://zamartz.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          woo-dis-comments-and-ratings
 * Domain Path:          /languages
 * WC requires at least: 11.3
 * WC tested up to:      11.3
 */

// If this file is called directly, abort.
defined( 'ABSPATH' ) || exit;

/**
 * Current plugin version. The paid add-on reads this to know the free plugin is here and new enough.
 */
define( 'WP_WOO_DIS_COMMENTS_AND_RATINGS_VERSION', '4.1.0' );

/**
 * Full path to this file.
 */
define( 'WP_WOO_DIS_COMMENTS_AND_RATINGS_FILE', __FILE__ );

/**
 * The plugin's folder name.
 */
define( 'WP_WOO_DIS_COMMENTS_AND_RATINGS_DIR_SLUG', plugin_basename( __DIR__ ) );

/**
 * The plugin's folder and main file, as WordPress names the plugin.
 */
define( 'WP_WOO_DIS_COMMENTS_AND_RATINGS_DIR_FILE_SLUG', plugin_basename( __FILE__ ) );

/*
 * Every Zamartz plugin ships a copy of the shared Zamartz admin. Each one adds
 * its copy to this list, and the newest copy is the one that gets loaded.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Shared with the other Zamartz plugins, which all use this name.
global $zamartz_admin_version;
if ( ! isset( $zamartz_admin_version ) || ! is_array( $zamartz_admin_version ) ) {
	$zamartz_admin_version = array(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
}

require_once __DIR__ . '/includes/class-wp-dis-comments-and-ratings-woo.php';

register_activation_hook( __FILE__, array( 'Wp_Woo_Dis_Comments_And_Ratings', 'activate' ) );

/**
 * Start the plugin.
 *
 * @since 1.0.0
 */
function run_wp_woo_dis_comments_and_ratings() {
	$GLOBALS['wp_woo_dis_comments_and_ratings'] = new Wp_Woo_Dis_Comments_And_Ratings();
}
run_wp_woo_dis_comments_and_ratings();
