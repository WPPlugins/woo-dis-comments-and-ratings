<?php

/**
 * Fired during plugin activation
 *
 * @link       https://zamartz.com
 * @since      1.0.0
 *
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/includes
 * @author     Zachary Martz <zam@zamartz.com>
 */
class Wp_Woo_Dis_Comments_And_Ratings_Activator
{

	/**
	 * Additional functionality to perform during plugin activation
	 *
	 * @since    1.0.0
	 */
	public static function activate()
	{
		$google_url = 'https://www.google-analytics.com/collect';
		$site_url = get_site_url();
		$site_hash_url = hash('sha256', $site_url);

		$build_url_array = array(
			'v'    => '1',
			'tid'   => 'UA-15080734-8',
			'cid' =>  $site_hash_url,
			't' => 'event',
			'ec' => 'wp-dis-comments-and-ratings-woo',
			'ea' => 'activate',
			'el' => 'plugin_activated',
			'ev' => '1',
		);
		$args = array(
			'body'        => $build_url_array,
		);
		wp_remote_post($google_url, $args);
	}
}
