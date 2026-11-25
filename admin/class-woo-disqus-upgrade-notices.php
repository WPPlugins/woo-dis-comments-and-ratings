<?php
/**
 * The upgrade notice under this plugin's row on the Plugins screen.
 *
 * @link       https://zamartz.com
 * @since      4.0.0
 *
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/admin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows the update's own upgrade notice from the readme under this plugin's
 * row on the Plugins screen, when an update is offered.
 *
 * It shows nothing else: no admin notice, and nothing about the paid add-on.
 *
 * @since 4.0.0
 */
class Woo_Disqus_Upgrade_Notices {

	/**
	 * The core plugin object.
	 *
	 * @since 4.0.0
	 * @var Wp_Woo_Dis_Comments_And_Ratings
	 */
	private $core;

	/**
	 * Register the update message.
	 *
	 * @since 4.0.0
	 * @param Wp_Woo_Dis_Comments_And_Ratings $core_instance The core plugin object.
	 */
	public function __construct( $core_instance ) {
		$this->core = $core_instance;

		add_action( 'in_plugin_update_message-' . $core_instance->plugin_url['base_plugin_name'], array( $this, 'render_update_message' ), 10, 2 );
	}

	/**
	 * The message under the plugin's row on the Plugins screen when an update is offered.
	 *
	 * WordPress runs this hook from the version that is installed, so it
	 * shows for updates after 4.0.0. Sites on 3.1.1 see the readme's Upgrade
	 * Notice on the Updates screen instead.
	 *
	 * @since 4.0.0
	 * @param array  $plugin_data The installed plugin's details.
	 * @param object $response    The update offered.
	 */
	public function render_update_message( $plugin_data, $response ) {
		$upgrade_notice = is_object( $response ) && isset( $response->upgrade_notice ) && is_string( $response->upgrade_notice ) ? $response->upgrade_notice : '';
		if ( '' === trim( $upgrade_notice ) ) {
			return;
		}
		echo '<br><strong>' . esc_html__( 'Upgrade notice:', 'woo-dis-comments-and-ratings' ) . '</strong> ' . esc_html( wp_strip_all_tags( $upgrade_notice ) );
	}
}
