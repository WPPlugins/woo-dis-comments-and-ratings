<?php
/**
 * The core plugin class.
 *
 * @link       https://zamartz.com
 * @since      1.0.0
 *
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/includes
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holds the plugin's names and paths, checks what it needs, and loads its parts.
 *
 * The free plugin is complete in itself: the Disqus comment thread in a product
 * tab or in the Product comments block, and the settings screen. It adds no box
 * to the product edit screen. A separate paid add-on, from zamartz.com, adds to
 * it through the filters and actions documented in the classes it loads.
 *
 * @since      1.0.0
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/includes
 * @author     Zachary Martz <zam@zamartz.com>
 */
class Wp_Woo_Dis_Comments_And_Ratings {

	/**
	 * The version of the shared Zamartz admin in admin/zamartz. Must equal its WP_ZAMARTZ_ADMIN_VERSION.
	 *
	 * Each part stays one digit, because older plugins compare versions as text.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	const BUNDLED_ZAMARTZ_ADMIN_VERSION = '2.5.2';

	/**
	 * The settings section slug, in the address of ZAMARTZ > Settings > Plugins and Paid Add-Ons.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	const SETTINGS_SECTION = 'wp_dis_comments_and_ratings_woo';

	/**
	 * The paid add-on's product page on zamartz.com.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	const PAID_ADD_ON_PRODUCT_URL = 'https://zamartz.com/product/woocommerce-disqus-comments-and-ratings/';

	/**
	 * Prefix of every option and product meta key this plugin owns. The shared admin uses it to tell plugins apart.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $plugin_input_prefix = 'woo_disqus_';

	/**
	 * The plugin's folder name.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $plugin_name;

	/**
	 * The plugin's name as people see it.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $plugin_display_name = 'Comments and Ratings for eCommerce';

	/**
	 * The plugin version.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $version;

	/**
	 * The paid add-on's product page on zamartz.com.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $zamartz_plugin_url = self::PAID_ADD_ON_PRODUCT_URL;

	/**
	 * Paths and addresses inside the plugin.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	public $plugin_url = array();

	/**
	 * The comment thread's front object (Woo_Disqus_Comments_Front) on the site; null in the admin.
	 *
	 * The Product comments block draws its thread through it.
	 *
	 * @since 4.1.0
	 * @var Woo_Disqus_Comments_Front|null
	 */
	public $front = null;

	/**
	 * Problems found when the plugin started, shown as an admin notice.
	 *
	 * @since 4.0.0
	 * @var string[]
	 */
	private $error_messages = array();

	/**
	 * The plugin this one replaced, which must not run at the same time.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	private $legacy_plugin_path = 'woo-dis-comments-and-ratings/woo-dis-comments-and-ratings.php';

	/**
	 * WooCommerce's plugin file.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	private $woocommerce_plugin_path = 'woocommerce/woocommerce.php';

	/**
	 * Set the plugin up and register its hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->version     = WP_WOO_DIS_COMMENTS_AND_RATINGS_VERSION;
		$this->plugin_name = WP_WOO_DIS_COMMENTS_AND_RATINGS_DIR_SLUG;
		$this->set_plugin_url();

		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ) );

		$this->check_dependencies();

		// Announce this plugin's copy of the shared admin, then load the newest copy.
		add_action( 'plugins_loaded', array( $this, 'set_zamartz_admin_version' ), 11 );
		add_action( 'plugins_loaded', array( $this, 'load_plugin_parts' ), 13 );

		if ( ! empty( $this->error_messages ) ) {
			add_action( is_network_admin() ? 'network_admin_notices' : 'admin_notices', array( $this, 'render_error_message' ) );
			return;
		}

		// The free plugin has nothing to set network-wide, so the Settings link is on each site's Plugins screen only.
		add_filter( 'plugin_action_links_' . $this->plugin_url['base_plugin_name'], array( $this, 'plugin_settings_link' ) );

		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Register the plugin's blocks: the Product comments block (blocks/product-comments/block.json).
	 *
	 * @since 4.1.0
	 */
	public function register_blocks() {
		register_block_type( $this->plugin_url['base_plugin_path'] . 'blocks/product-comments' );
	}

	/**
	 * Store the paths and addresses inside the plugin.
	 *
	 * @since 1.0.0
	 */
	private function set_plugin_url() {
		$this->plugin_url['base_plugin_name'] = WP_WOO_DIS_COMMENTS_AND_RATINGS_DIR_FILE_SLUG;
		$this->plugin_url['base_plugin_path'] = plugin_dir_path( __DIR__ );
		$this->plugin_url['base_url']         = plugins_url( $this->plugin_name );
		$this->plugin_url['public_path']      = $this->plugin_url['base_plugin_path'] . 'public';
		$this->plugin_url['admin_path']       = $this->plugin_url['base_plugin_path'] . 'admin';
		$this->plugin_url['admin_image_path'] = $this->plugin_url['admin_path'] . '/images';
		$this->plugin_url['image_url']        = $this->plugin_url['base_url'] . '/admin/images';
		$this->plugin_url['includes_path']    = $this->plugin_url['base_plugin_path'] . 'includes';
	}

	/**
	 * The address of this plugin's settings screen.
	 *
	 * @since  4.0.0
	 * @return string
	 */
	public function get_settings_address() {
		return admin_url( 'admin.php?page=zamartz-settings&tab=plugins&section=' . self::SETTINGS_SECTION );
	}

	/**
	 * Add a Settings link to the plugin's row on the Plugins screen.
	 *
	 * @since 1.0.0
	 * @param  array $links The row's links.
	 * @return array
	 */
	public function plugin_settings_link( $links ) {
		$settings_link = '<a href="' . esc_url( $this->get_settings_address() ) . '">' . esc_html__( 'Settings', 'woo-dis-comments-and-ratings' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Tell WooCommerce which of its features this plugin works with.
	 *
	 * The plugin reads products only. It never touches orders, the cart or checkout,
	 * so it works with order storage in custom tables and with the cart and checkout blocks.
	 *
	 * @since 4.0.0
	 */
	public function declare_woocommerce_compatibility() {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WP_WOO_DIS_COMMENTS_AND_RATINGS_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WP_WOO_DIS_COMMENTS_AND_RATINGS_FILE, true );
	}

	/**
	 * Whether a plugin is active for the current site (or network-wide).
	 *
	 * @since 1.0.0
	 * @param  string $plugin_to_test The plugin's folder and main file.
	 * @return bool
	 */
	public function is_plugin_active_for_blog( $plugin_to_test ) {
		if ( is_multisite() ) {
			$network_plugins = get_site_option( 'active_sitewide_plugins' );
			if ( is_array( $network_plugins ) && isset( $network_plugins[ $plugin_to_test ] ) ) {
				return true;
			}
			if ( is_network_admin() ) {
				return false;
			}
		}
		$active_plugins = get_option( 'active_plugins' );
		return is_array( $active_plugins ) && in_array( $plugin_to_test, $active_plugins, true );
	}

	/**
	 * Check that WooCommerce is active and the replaced legacy plugin is not.
	 *
	 * Either problem gives an admin notice, and the plugin switches itself off.
	 *
	 * @since 1.0.0
	 */
	public function check_dependencies() {
		$is_deactivate = false;

		if ( ! is_network_admin() && ! $this->is_plugin_active_for_blog( $this->woocommerce_plugin_path ) ) {
			$is_deactivate          = true;
			$this->error_messages[] = 'woocommerce_missing';
		}

		if ( $this->is_plugin_active_for_blog( $this->legacy_plugin_path ) ) {
			$is_deactivate          = true;
			$this->error_messages[] = 'legacy_plugin_active';
		}

		if ( $is_deactivate ) {
			add_action( 'admin_init', array( $this, 'deactivate_self' ) );
		}
	}

	/**
	 * Show the problems found when the plugin started. Translated here, when the notice is drawn, not when the plugin loads.
	 *
	 * @since 1.0.0
	 */
	public function render_error_message() {
		if ( empty( $this->error_messages ) ) {
			return;
		}
		echo '<div class="notice notice-error">';
		foreach ( $this->error_messages as $problem ) {
			if ( 'woocommerce_missing' === $problem ) {
				$message = sprintf(
					/* translators: 1: this plugin's name, 2: link to WooCommerce. */
					esc_html__( '%1$s needs %2$s to be installed and active.', 'woo-dis-comments-and-ratings' ),
					esc_html( $this->plugin_display_name ),
					'<a href="https://wordpress.org/plugins/woocommerce/">WooCommerce</a>'
				);
			} else {
				$message = esc_html(
					sprintf(
						/* translators: %s: this plugin's name. */
						__( 'The older Woo Dis Comments and Ratings plugin is active. Deactivate it to use %s.', 'woo-dis-comments-and-ratings' ),
						$this->plugin_display_name
					)
				);
			}
			echo '<p>' . wp_kses( $message, array( 'a' => array( 'href' => true ) ) ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Switch this plugin off.
	 *
	 * @since 1.0.0
	 */
	public function deactivate_self() {
		deactivate_plugins( $this->plugin_url['base_plugin_name'], false, is_network_admin() );
	}

	/**
	 * Add this plugin's copy of the shared admin to the list of copies.
	 *
	 * @since 1.0.0
	 */
	public function set_zamartz_admin_version() {
		global $zamartz_admin_version;
		if ( ! is_array( $zamartz_admin_version ) ) {
			$zamartz_admin_version = array();
		}
		$zamartz_admin_version[ $this->plugin_input_prefix ] = array(
			'version' => self::BUNDLED_ZAMARTZ_ADMIN_VERSION,
			'path'    => $this->plugin_url['admin_path'] . '/zamartz/class-wp-woo-main-zamartz-admin.php',
		);
	}

	/**
	 * The main file of the newest copy of the shared admin that a plugin announced.
	 *
	 * @since  1.0.0
	 * @return string '' when no copy was announced.
	 */
	public function get_zamartz_admin_path() {
		global $zamartz_admin_version;
		$newest_version = '0.0.0';
		$newest_path    = '';
		foreach ( (array) $zamartz_admin_version as $copy ) {
			if ( ! is_array( $copy ) || empty( $copy['path'] ) || ! isset( $copy['version'] ) ) {
				continue;
			}
			if ( version_compare( (string) $copy['version'], $newest_version, '>' ) ) {
				$newest_version = (string) $copy['version'];
				$newest_path    = (string) $copy['path'];
			}
		}
		return $newest_path;
	}

	/**
	 * Load the parts of the plugin this request needs: the admin screens in the admin, the comment thread on the site.
	 *
	 * @since 4.0.0
	 */
	public function load_plugin_parts() {
		if ( ! empty( $this->error_messages ) ) {
			return;
		}

		if ( is_admin() ) {
			$this->load_admin();
			return;
		}

		require_once $this->plugin_url['public_path'] . '/class-wp-dis-comments-and-ratings-woo-front.php';
		$this->front = new Woo_Disqus_Comments_Front( $this );
	}

	/**
	 * Load the newest shared admin and this plugin's settings, status and notices.
	 *
	 * @since 4.0.0
	 */
	private function load_admin() {
		require_once $this->plugin_url['admin_path'] . '/class-woo-disqus-upgrade-notices.php';
		new Woo_Disqus_Upgrade_Notices( $this );

		$zamartz_admin_path = $this->get_zamartz_admin_path();
		if ( '' === $zamartz_admin_path || ! file_exists( $zamartz_admin_path ) ) {
			return;
		}
		if ( ! class_exists( 'Wp_Woo_Main_Zamartz_Admin' ) ) {
			require_once $zamartz_admin_path;
		}
		if ( ! class_exists( 'Wp_Woo_Main_Zamartz_Admin' ) ) {
			return;
		}
		new Wp_Woo_Main_Zamartz_Admin(
			array(
				'plugin_url'         => $this->plugin_url,
				'plugin_name'        => $this->plugin_name,
				// The directory slug: "Review Now" on the ZAMARTZ Dashboard opens this plugin's review page.
				'wordpress_org_slug' => 'woo-dis-comments-and-ratings',
			)
		);

		require_once $this->plugin_url['admin_path'] . '/class-wp-dis-comments-and-ratings-woo-settings.php';
		require_once $this->plugin_url['admin_path'] . '/class-zamartz-admin-status.php';
		new Wp_Woo_Disqus_Settings( $this );
		new Wp_Woo_Disqus_Admin_Status( $this );
	}

	/**
	 * Runs when the plugin is activated: an "activate" event, only if the site owner agreed to share them.
	 *
	 * The shared admin's sender checks that consent itself and does not wait for an answer.
	 *
	 * @since 4.0.0
	 */
	public static function activate() {
		if ( ! function_exists( 'send_zamartz_tracker_request' ) ) {
			require_once dirname( __DIR__ ) . '/admin/zamartz/helper/core-zamartz-functions.php';
		}
		send_zamartz_tracker_request(
			array(
				'ec' => WP_WOO_DIS_COMMENTS_AND_RATINGS_DIR_SLUG,
				'ea' => 'activate',
				'el' => 'plugin_activated',
			)
		);
	}

	/**
	 * The plugin's folder name.
	 *
	 * @since  1.0.0
	 * @return string
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The plugin version.
	 *
	 * @since  1.0.0
	 * @return string
	 */
	public function get_version() {
		return $this->version;
	}

	/**
	 * A Disqus shortname reduced to the characters Disqus allows (letters, digits, hyphens and underscores), lower case.
	 *
	 * It becomes part of a web address, so nothing else may pass.
	 *
	 * @since  4.0.0
	 * @param  mixed $shortname The saved or submitted shortname.
	 * @return string '' when nothing usable is left.
	 */
	public static function clean_shortname( $shortname ) {
		if ( ! is_string( $shortname ) ) {
			return '';
		}
		return strtolower( (string) preg_replace( '/[^A-Za-z0-9_-]/', '', $shortname ) );
	}

	/**
	 * The version to put on an enqueued file: the plugin version, the file's change time and its size.
	 *
	 * A file's address changes whenever the file does, so a browser never keeps an old copy.
	 *
	 * @since  4.0.0
	 * @param  string $file_path Full path to the file.
	 * @return string
	 */
	public static function get_file_version( $file_path ) {
		if ( ! is_readable( $file_path ) ) {
			return WP_WOO_DIS_COMMENTS_AND_RATINGS_VERSION;
		}
		return WP_WOO_DIS_COMMENTS_AND_RATINGS_VERSION . '-' . filemtime( $file_path ) . '-' . filesize( $file_path );
	}
}
