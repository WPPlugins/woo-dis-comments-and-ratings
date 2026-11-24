<?php
/**
 * The plugin's table on ZAMARTZ > Status.
 *
 * @link       https://zamartz.com
 * @since      1.0.0
 *
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/admin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds this plugin's table to ZAMARTZ > Status: the version and the main switches.
 *
 * The paid add-on adds its own rows (add-on version, license, last and next
 * check) to the same table through zamartz_plugin_status_rows_woo_disqus_table.
 * No license key, email or password is ever shown.
 *
 * @since      1.0.0
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/admin
 * @author     Zachary Martz <zam@zamartz.com>
 */
class Wp_Woo_Disqus_Admin_Status {

	/**
	 * This plugin's key in the zamartz_plugin_status list. The add-on's rows filter is named after it.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	const STATUS_TABLE_KEY = 'woo_disqus_table';

	/**
	 * Prefix of this plugin's options.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	private $plugin_input_prefix;

	/**
	 * The plugin's name as people see it.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	private $plugin_display_name;

	/**
	 * The plugin version.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	private $version;

	/**
	 * Register the table.
	 *
	 * @since 1.0.0
	 * @param Wp_Woo_Dis_Comments_And_Ratings $core_instance The core plugin object.
	 */
	public function __construct( $core_instance ) {
		$this->plugin_input_prefix = $core_instance->plugin_input_prefix;
		$this->plugin_display_name = $core_instance->plugin_display_name;
		$this->version             = $core_instance->version;

		add_filter( 'zamartz_plugin_status', array( $this, 'get_status_settings' ) );
	}

	/**
	 * A switch's saved value in words.
	 *
	 * @since  4.0.0
	 * @param  mixed $saved_value The option's value.
	 * @return string
	 */
	public static function describe_switch( $saved_value ) {
		return 'yes' === $saved_value ? __( 'On', 'woo-dis-comments-and-ratings' ) : __( 'Off', 'woo-dis-comments-and-ratings' );
	}

	/**
	 * One row of the table, escaped.
	 *
	 * @since  4.0.0
	 * @param  string $label The row's label.
	 * @param  string $value The row's value.
	 * @return array
	 */
	public static function get_status_row( $label, $value ) {
		return array(
			'column_data' => array( esc_html( $label ), esc_html( (string) $value ) ),
			'tabindex'    => 0,
		);
	}

	/**
	 * Add this plugin's table.
	 *
	 * @since  1.0.0
	 * @param  array $status_settings_array The tables other plugins added.
	 * @return array
	 */
	public function get_status_settings( $status_settings_array ) {
		$status_settings_array = is_array( $status_settings_array ) ? $status_settings_array : array();
		$prefix                = $this->plugin_input_prefix;
		$shortname             = get_option( "{$prefix}shortcode_value" );

		$status_settings_array[ self::STATUS_TABLE_KEY ] = array(
			'table_params'        => array(
				'class' => 'zamartz-simple-table widefat',
			),
			'table_section_array' => array(
				'row_head' => array(
					'title'   => esc_html(
						/* translators: %s: the plugin's name. */
						sprintf( __( '%s Status', 'woo-dis-comments-and-ratings' ), $this->plugin_display_name )
					),
					'colspan' => 2,
				),
				'row_data' => array(
					self::get_status_row( __( 'Plugin Version', 'woo-dis-comments-and-ratings' ), $this->version ),
					self::get_status_row( __( 'Comments on product detail pages', 'woo-dis-comments-and-ratings' ), self::describe_switch( get_option( "{$prefix}product_detail_toggle" ) ) ),
					self::get_status_row( __( 'Comment thread shown', 'woo-dis-comments-and-ratings' ), self::describe_switch( get_option( "{$prefix}show_in_detail" ) ) ),
					self::get_status_row( __( 'Disqus shortname', 'woo-dis-comments-and-ratings' ), is_string( $shortname ) ? $shortname : '' ),
					self::get_status_row( __( 'Paid add-on', 'woo-dis-comments-and-ratings' ), defined( 'WOO_DISQUS_PAID_ADD_ON_VERSION' ) ? __( 'Active', 'woo-dis-comments-and-ratings' ) : __( 'Not active', 'woo-dis-comments-and-ratings' ) ),
				),
			),
		);
		return $status_settings_array;
	}
}
