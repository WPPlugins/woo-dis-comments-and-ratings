<?php
/**
 * The plugin's settings, on ZAMARTZ > Settings > Plugins and on WooCommerce > Settings > Products.
 *
 * @link       https://zamartz.com
 * @since      1.0.0
 *
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/admin
 */

defined( 'ABSPATH' ) || exit;

/**
 * One settings section, defined once, drawn on two screens, saved by one handler.
 *
 * The section is a Zamartz_Settings_Section (shared admin 2.4.1). It shows
 * under ZAMARTZ > Settings > Plugins, and under WooCommerce > Settings >
 * Products > Disqus Comments, because placing comments on products is part of
 * setting up the store. Both post to the same save handler.
 *
 * Administrators and WooCommerce Shop Managers may save it. The rest of the
 * ZAMARTZ admin (the General tab, the menu) stays with administrators.
 *
 * The paid add-on adds its fields to these accordions, and accordions of its
 * own, through the shared admin's filter
 * zamartz_admin_section_accordions_wp_dis_comments_and_ratings_woo.
 *
 * @since      1.0.0
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/admin
 * @author     Zachary Martz <zam@zamartz.com>
 */
class Wp_Woo_Disqus_Settings {

	/*
	 * The deactivation pop-up and its handler, and the screen markup.
	 */
	use Zamartz_General, Zamartz_HTML_Template;

	/**
	 * The section's slug under WooCommerce > Settings > Products. Kept from earlier versions so old links work.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	const WOOCOMMERCE_SECTION = 'disqus_comments_ratings';

	/**
	 * The section's own capability: WooCommerce Shop Managers and administrators may save it.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	const SAVE_CAPABILITY = 'manage_woocommerce';

	/**
	 * The one definition of the settings section, or null when the shared admin in use is older than 2.4.0.
	 *
	 * @since 4.0.0
	 * @var Zamartz_Settings_Section|null
	 */
	private $settings_section = null;

	/**
	 * Register the section on both screens, the dashboard entry and the deactivation pop-up.
	 *
	 * @since 1.0.0
	 * @param Wp_Woo_Dis_Comments_And_Ratings $core_instance The core plugin object.
	 */
	public function __construct( $core_instance ) {
		$this->set_plugin_data( $core_instance );

		$this->register_settings_section();

		add_filter( 'zamartz_dashboard_accordion_information', array( $this, 'get_dashboard_information' ) );
		add_filter( 'zamartz_dashboard_plugin_settings', array( $this, 'get_dashboard_settings' ) );

		add_action( 'admin_footer', array( $this, 'get_deactivation_plugin_modal' ) );
		add_action( 'wp_ajax_' . $this->plugin_input_prefix . 'deactitvate_plugin', array( $this, 'zamartz_deactitvate_plugin' ) );
	}

	/**
	 * Define the section once, register it on the ZAMARTZ screen with its save handler, and on the WooCommerce screen.
	 *
	 * Runs when the plugin loads, before init: the section's words are given as
	 * closures, which the shared admin calls when the section is drawn or saved,
	 * after translations are loaded. Its own capability lets WooCommerce Shop
	 * Managers save it; the rest of the ZAMARTZ admin stays with administrators.
	 * The shared admin loads its scripts and styles on the WooCommerce section
	 * itself (get_zamartz_admin_screen_rules()).
	 *
	 * Does nothing when the shared admin in use is older than 2.4.0.
	 *
	 * @since 4.0.0
	 */
	private function register_settings_section() {
		if ( ! defined( 'WP_ZAMARTZ_ADMIN_SUPPORTS_SECTION_HOOKS' ) || ! class_exists( 'Zamartz_Settings_Section' ) ) {
			return;
		}
		$version                = $this->version;
		$this->settings_section = new Zamartz_Settings_Section(
			array(
				'section'       => Wp_Woo_Dis_Comments_And_Ratings::SETTINGS_SECTION,
				'option_prefix' => $this->plugin_input_prefix,
				'capability'    => self::SAVE_CAPABILITY,
				'title'         => $this->plugin_display_name,
				'description'   => static function ( $context = 'zamartz' ) {
					if ( 'woocommerce' === $context ) {
						return __( 'Choose where Disqus comments show on WooCommerce product pages. These settings are also under ZAMARTZ > Settings > Plugins.', 'woo-dis-comments-and-ratings' );
					}
					if ( 'zamartz' === $context ) {
						return __( 'Choose where Disqus comments show on WooCommerce product pages. These settings are also under WooCommerce > Settings > Products > Disqus Comments.', 'woo-dis-comments-and-ratings' );
					}
					return __( 'Choose where Disqus comments show on WooCommerce product pages. These settings are under ZAMARTZ > Settings > Plugins and under WooCommerce > Settings > Products > Disqus Comments.', 'woo-dis-comments-and-ratings' );
				},
				'rail_rows'     => static function () use ( $version ) {
					return array( __( 'Version', 'woo-dis-comments-and-ratings' ) => $version );
				},
				'rail_top'      => 88,
				'accordions'    => array( $this, 'get_settings_accordions' ),
			)
		);
		$this->settings_section->register();
		add_filter( 'zamartz_admin_section_accordions_' . Wp_Woo_Dis_Comments_And_Ratings::SETTINGS_SECTION, array( $this, 'declare_stored_paid_placement' ), 30 );
		add_filter( 'zamartz_admin_section_savable_fields_' . Wp_Woo_Dis_Comments_And_Ratings::SETTINGS_SECTION, array( $this, 'keep_stored_choices_not_offered' ) );

		add_filter( 'woocommerce_get_sections_products', array( $this, 'add_product_disqus_comments_tab' ) );
		add_filter( 'woocommerce_get_settings_products', array( $this, 'woo_disqus_comments_settings' ), 10, 2 );
		add_action( 'woocommerce_settings_products', array( $this, 'render_woocommerce_section' ), 20 );
	}

	/**
	 * The settings section, for the paid add-on and the tests.
	 *
	 * @since  4.0.0
	 * @return Zamartz_Settings_Section|null
	 */
	public function get_settings_section() {
		return $this->settings_section;
	}

	/**
	 * The section's accordions: id => title and fields. Built only when the section is shown or saved.
	 *
	 * @since  4.0.0
	 * @return array
	 */
	public function get_settings_accordions() {
		$prefix     = $this->plugin_input_prefix;
		$accordions = array(
			'disqus'         => array(
				'title'  => __( 'Disqus', 'woo-dis-comments-and-ratings' ),
				'fields' => array(
					array(
						'title'             => __( 'Disqus shortname', 'woo-dis-comments-and-ratings' ),
						'tooltip_desc'      => __( 'The shortname of your site on Disqus (in Disqus, under Settings > General). It tells Disqus which site the comments belong to. Letters, digits and hyphens.', 'woo-dis-comments-and-ratings' ),
						'type'              => 'input_text',
						'option_settings'   => array( 'name' => "{$prefix}shortcode_value" ),
						'default'           => '',
						'sanitize_callback' => array( __CLASS__, 'sanitize_shortname' ),
						'additional_content' => '<p class="description">' . esc_html__( 'Your existing comment threads are found by the shortname exactly as entered here, so capital letters matter.', 'woo-dis-comments-and-ratings' ) . '</p>',
					),
				),
			),
			'product_detail' => array(
				'title'  => __( 'Product detail pages', 'woo-dis-comments-and-ratings' ),
				'fields' => array(
					array(
						'title'             => __( 'Use Disqus on product pages', 'woo-dis-comments-and-ratings' ),
						'tooltip_desc'      => __( 'Turns Disqus on for single product pages.', 'woo-dis-comments-and-ratings' ),
						'type'              => 'toggle_switch',
						'option_settings'   => array( 'name' => "{$prefix}product_detail_toggle" ),
						'default'           => 'no',
						'sanitize_callback' => array( __CLASS__, 'sanitize_yes_no' ),
					),
					array(
						'title'             => __( 'Show the comment thread', 'woo-dis-comments-and-ratings' ),
						'tooltip_desc'      => __( 'Shows the Disqus comment thread on product pages. Comments must also be open on the product.', 'woo-dis-comments-and-ratings' ),
						'type'              => 'toggle_switch',
						'option_settings'   => array( 'name' => "{$prefix}show_in_detail" ),
						'default'           => 'no',
						'sanitize_callback' => array( __CLASS__, 'sanitize_yes_no' ),
					),
					array(
						'title'             => __( 'Where the comment thread goes', 'woo-dis-comments-and-ratings' ),
						'tooltip_desc'      => __( 'Where on the product page the comment thread is shown. On a block theme you can instead put the Product comments block in the single product template; the thread then shows there.', 'woo-dis-comments-and-ratings' ),
						'type'              => 'select',
						'is_multi'          => false,
						'option_settings'   => array(
							'name'  => "{$prefix}detail_placement",
							'class' => 'woo-placement-option-selector',
						),
						'field_options'     => array(
							'show_seperate_tab' => __( 'In a Comments tab (default)', 'woo-dis-comments-and-ratings' ),
						),
						'default'           => 'show_seperate_tab',
						'sanitize_callback' => array( __CLASS__, 'sanitize_choice' ),
					),
				),
			),
		);
		return $accordions;
	}

	/**
	 * The paid add-on's placements, by the key they are stored under, with the name this plugin shows for them.
	 *
	 * @since  4.1.3
	 * @return array
	 */
	public static function get_paid_placement_names() {
		return array(
			'replace_reviews'    => __( 'In place of the Reviews tab (paid add-on)', 'woo-dis-comments-and-ratings' ),
			'show_under_tabs'    => __( 'Under the product tabs (paid add-on)', 'woo-dis-comments-and-ratings' ),
			'show_under_summary' => __( 'Under the product summary (paid add-on)', 'woo-dis-comments-and-ratings' ),
			'custom'             => __( 'Custom CSS selector (paid add-on)', 'woo-dis-comments-and-ratings' ),
		);
	}

	/**
	 * A paid placement stored on the site is declared as a choice that cannot be picked, with its own name.
	 *
	 * A site may store a paid placement (from version 3 or the paid add-on) while only this plugin is
	 * active. Without this the shared admin shows the raw stored key as "(no longer available)". The
	 * choice is disabled, so it can be seen but not picked; the stored value is kept (see
	 * keep_stored_choices_not_offered()). Hooked to zamartz_admin_section_accordions_<section> after the
	 * paid add-on's own filter (priority 20), which offers all its placements: then nothing is added here.
	 *
	 * @since  4.1.3
	 * @param  array $accordions The section's accordions.
	 * @return array
	 */
	public function declare_stored_paid_placement( $accordions ) {
		if ( ! is_array( $accordions ) ) {
			return $accordions;
		}
		$option_name  = $this->plugin_input_prefix . 'detail_placement';
		$stored_value = get_option( $option_name );
		$paid_names   = self::get_paid_placement_names();
		if ( ! is_string( $stored_value ) || ! isset( $paid_names[ $stored_value ] ) ) {
			return $accordions;
		}
		foreach ( $accordions as $accordion_id => $accordion ) {
			foreach ( $accordion['fields'] as $field_index => $field ) {
				if ( isset( $field['option_settings']['name'] ) && $option_name === $field['option_settings']['name'] && isset( $field['field_options'] ) && is_array( $field['field_options'] ) && ! isset( $field['field_options'][ $stored_value ] ) ) {
					$accordions[ $accordion_id ]['fields'][ $field_index ]['field_options'][ $stored_value ] = $paid_names[ $stored_value ];
					$accordions[ $accordion_id ]['fields'][ $field_index ]['disabled_choices']               = array( $stored_value );
				}
			}
		}
		return $accordions;
	}

	/**
	 * The shortname's saved value: as typed, with tags, line breaks and surrounding spaces removed.
	 *
	 * Version 3 stored the shortname as typed and built every thread identifier from it, so it is not
	 * cleaned to Disqus's characters here (4.0.0 to 4.1.1 did, which changed a version 3 site's
	 * identifiers on its first save). The site address uses the cleaned value
	 * (Wp_Woo_Dis_Comments_And_Ratings::clean_shortname()) where it is built.
	 *
	 * @since  4.1.2
	 * @param  mixed $value The submitted value.
	 * @return string
	 */
	public static function sanitize_shortname( $value ) {
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}

	/**
	 * A save leaves a stored choice the free field does not offer as it is. Hooked to zamartz_admin_section_savable_fields_<section>.
	 *
	 * Without the paid add-on the thread placement offers only the Comments tab, while a site may
	 * store a paid placement (from version 3 or the add-on). The form can only post the Comments tab,
	 * so a save of the free settings would overwrite it. A select field of the free plugin's own whose
	 * choices are still only the free ones (no add-on extended it) is left out of the save when its
	 * stored value is not one of them. With the add-on the field offers the paid choices too and
	 * saves as before (the add-on keeps a paid placement without a license itself).
	 *
	 * @since  4.1.2
	 * @param  array $savable_fields Option name => the field definition.
	 * @return array
	 */
	public function keep_stored_choices_not_offered( $savable_fields ) {
		if ( ! is_array( $savable_fields ) ) {
			return $savable_fields;
		}
		$free_choices = array();
		foreach ( $this->get_settings_accordions() as $accordion ) {
			foreach ( $accordion['fields'] as $free_field ) {
				if ( 'select' === $free_field['type'] ) {
					$free_choices[ $free_field['option_settings']['name'] ] = array_map( 'strval', array_keys( $free_field['field_options'] ) );
				}
			}
		}
		$paid_names = self::get_paid_placement_names();
		foreach ( $free_choices as $option_name => $choices ) {
			if ( ! isset( $savable_fields[ $option_name ]['field_options'] ) || ! is_array( $savable_fields[ $option_name ]['field_options'] ) ) {
				continue;
			}
			$offered_choices = array_map( 'strval', array_keys( $savable_fields[ $option_name ]['field_options'] ) );
			$stored_value    = get_option( $option_name );
			// The stored paid placement this plugin declared itself (see declare_stored_paid_placement()) is not an offered choice.
			if ( is_string( $stored_value ) && isset( $paid_names[ $stored_value ] ) && array_merge( $choices, array( $stored_value ) ) === $offered_choices ) {
				$offered_choices = $choices;
			}
			if ( $offered_choices === $choices && is_string( $stored_value ) && '' !== $stored_value && ! in_array( $stored_value, $choices, true ) ) {
				unset( $savable_fields[ $option_name ] );
			}
		}
		return $savable_fields;
	}

	/**
	 * A switch's saved value: "yes" or "no".
	 *
	 * @since  4.0.0
	 * @param  mixed $value The submitted value.
	 * @return string
	 */
	public static function sanitize_yes_no( $value ) {
		return 'yes' === $value ? 'yes' : 'no';
	}

	/**
	 * A choice's saved value: one of the field's own choices, otherwise its first choice.
	 *
	 * @since  4.0.0
	 * @param  mixed $value The submitted value.
	 * @param  array $field The field, with its choices in field_options.
	 * @return string
	 */
	public static function sanitize_choice( $value, $field = array() ) {
		$choices = isset( $field['field_options'] ) && is_array( $field['field_options'] ) ? array_map( 'strval', array_keys( $field['field_options'] ) ) : array();
		if ( is_string( $value ) && in_array( $value, $choices, true ) ) {
			return $value;
		}
		return empty( $choices ) ? '' : $choices[0];
	}

	/**
	 * A CSS selector's saved value: plain text, tags removed.
	 *
	 * @since  4.0.0
	 * @param  mixed $value The submitted value.
	 * @return string
	 */
	public static function sanitize_css_selector( $value ) {
		return is_string( $value ) ? sanitize_text_field( $value ) : '';
	}

	/**
	 * Whether the address is WooCommerce > Settings > Products > Disqus Comments.
	 *
	 * @since  4.0.0
	 * @return bool
	 */
	public static function is_woocommerce_section_request() {
		/*
		 * The address only chooses what to show. The shared admin's get_zamartz_requested_value()
		 * (since 2.4.0) reads it as a key: sanitize_key( wp_unslash() ), or '' when absent or not text.
		 * Changed in 4.1.1: read through it instead of here; the value is the same.
		 */
		if ( ! function_exists( 'get_zamartz_requested_value' ) ) {
			require_once __DIR__ . '/zamartz/helper/core-zamartz-functions.php';
		}
		return 'products' === get_zamartz_requested_value( 'tab' ) && self::WOOCOMMERCE_SECTION === get_zamartz_requested_value( 'section' );
	}

	/**
	 * Add "Disqus Comments" to the sections of WooCommerce > Settings > Products.
	 *
	 * @since  1.0.0
	 * @param  array $sections WooCommerce's sections of the Products tab.
	 * @return array
	 */
	public function add_product_disqus_comments_tab( $sections ) {
		$sections[ self::WOOCOMMERCE_SECTION ] = __( 'Disqus Comments', 'woo-dis-comments-and-ratings' );
		return $sections;
	}

	/**
	 * WooCommerce's own settings list for the Disqus section is empty: the section draws itself.
	 *
	 * @since  1.0.0
	 * @param  array  $settings        WooCommerce's settings for the section.
	 * @param  string $current_section The section shown.
	 * @return array
	 */
	public function woo_disqus_comments_settings( $settings, $current_section = '' ) {
		if ( self::WOOCOMMERCE_SECTION === $current_section ) {
			return array();
		}
		return $settings;
	}

	/**
	 * Draw the section under WooCommerce > Settings > Products > Disqus Comments.
	 *
	 * @since 4.0.0
	 */
	public function render_woocommerce_section() {
		global $current_section;
		if ( null === $this->settings_section || self::WOOCOMMERCE_SECTION !== $current_section ) {
			return;
		}
		$this->settings_section->render();
	}

	/**
	 * The dashboard's heading, when no other Zamartz plugin gave one.
	 *
	 * @since  1.0.0
	 * @param  array $dashboard_information What other plugins gave.
	 * @return array
	 */
	public function get_dashboard_information( $dashboard_information ) {
		if ( ! empty( $dashboard_information ) ) {
			return $dashboard_information;
		}
		return array(
			'title'       => __( 'Dashboard', 'woo-dis-comments-and-ratings' ),
			'description' => __( 'The latest updates and activity for your ZAMARTZ plugins.', 'woo-dis-comments-and-ratings' ),
		);
	}

	/**
	 * This plugin's row under "My Plugins" on the ZAMARTZ dashboard.
	 *
	 * @since  1.0.0
	 * @param  array $table_row_data The rows other plugins added.
	 * @return array
	 */
	public function get_dashboard_settings( $table_row_data ) {
		$table_row_data   = is_array( $table_row_data ) ? $table_row_data : array();
		$settings_address = admin_url( 'admin.php?page=zamartz-settings&tab=plugins&section=' . Wp_Woo_Dis_Comments_And_Ratings::SETTINGS_SECTION );
		$image            = '<a href="' . esc_url( $settings_address ) . '"><img alt="' . esc_attr(
			/* translators: %s: the plugin's name. */
			sprintf( __( '%s settings', 'woo-dis-comments-and-ratings' ), $this->plugin_display_name )
		) . '" src="' . esc_url( $this->plugin_url['image_url'] . '/dashboard-default.svg' ) . '"></a>';
		$title            = '<a href="' . esc_url( $settings_address ) . '">' . esc_html( $this->plugin_display_name ) . '</a>';

		$table_row_data[] = array(
			'data'      => array(
				$image,
				'<p class="feed-item-title">' . $title . '</p><p tabindex="0">' . esc_html__( 'Shows the Disqus comment thread on WooCommerce product pages.', 'woo-dis-comments-and-ratings' ) . '</p>',
			),
			'row_class' => 'feed-row-content',
		);
		return $table_row_data;
	}
}
