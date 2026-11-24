<?php
/**
 * The Disqus comment thread on WooCommerce product pages.
 *
 * @link       https://zamartz.com
 * @since      1.0.0
 *
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/public
 */

defined( 'ABSPATH' ) || exit;

/**
 * Puts the Disqus comment thread on single product pages, in a "Comments" product tab.
 *
 * On WooCommerce's block product template the tab is drawn by the Product
 * Details block (as a tab or an accordion item); if that block draws no tab
 * for it, the thread goes just after the block. A page gets one thread element.
 *
 * It also stops the Disqus plugin from drawing its own comment form on products,
 * and removes the Disqus plugin's scripts where this plugin loads its own.
 *
 * Hooks for the paid add-on (each one is a no-op without it):
 *
 * - filter woo_disqus_is_enabled_for_product( bool $is_enabled, int $product_id, $front ): false turns Disqus off on the product.
 * - filter woo_disqus_place_comment_thread( bool $is_placed, $front ): return true after placing the thread somewhere else.
 * - filter woo_disqus_post_identifier( $identifier, int $post_id, $front ): what links a product to its Disqus thread.
 * - filter woo_disqus_thread_script_settings( array $settings, int $post_id, $front ): the settings the thread script receives.
 * - action woo_disqus_product_page_init( int $product_id, $front ): on a product page, after the thread is set up.
 * - action woo_disqus_other_page_init( $front ): on any other page (the shop, categories).
 *
 * @since      1.0.0
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 * @subpackage Wp_Woo_Dis_Comments_And_Ratings/public
 * @author     Zachary Martz <zam@zamartz.com>
 */
class Woo_Disqus_Comments_Front {

	/**
	 * The script handle of the comment thread loader.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	const THREAD_SCRIPT_HANDLE = 'woo-disqus-front-js';

	/**
	 * Prefix of this plugin's options and product meta keys.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $plugin_input_prefix;

	/**
	 * The plugin version.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $version;

	/**
	 * Paths and addresses inside the plugin.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	public $plugin_url;

	/**
	 * The Disqus shortname: which Disqus site the comments belong to.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public $disqus_shortcode_value;

	/**
	 * A CSS selector the thread script puts the thread into, or false to leave the thread where the page draws it.
	 *
	 * Only the paid add-on's "Custom" placement sets it.
	 *
	 * @since 1.0.0
	 * @var string|false
	 */
	public $custom_detail_placement = false;

	/**
	 * Whether the thread element (#disqus_thread) is already on the page.
	 *
	 * A page holds one thread. On WooCommerce's block templates more than one
	 * route can reach the same spot (a block filter and a classic hook replayed
	 * by WooCommerce's compatibility layer), so the first one wins.
	 *
	 * @since 4.0.0
	 * @var bool
	 */
	public $is_thread_drawn = false;

	/**
	 * Read the shortname and, when there is one, wait for WordPress to know which page this is.
	 *
	 * @since 1.0.0
	 * @param Wp_Woo_Dis_Comments_And_Ratings $core_instance The core plugin object.
	 */
	public function __construct( $core_instance ) {
		$this->plugin_input_prefix    = $core_instance->plugin_input_prefix;
		$this->version                = $core_instance->version;
		$this->plugin_url             = $core_instance->plugin_url;
		$this->disqus_shortcode_value = Wp_Woo_Dis_Comments_And_Ratings::clean_shortname( get_option( "{$this->plugin_input_prefix}shortcode_value" ) );

		if ( '' === $this->disqus_shortcode_value ) {
			return;
		}
		add_action( 'wp', array( $this, 'woo_disqus_init' ) );
	}

	/**
	 * Decide what this page needs, once WordPress knows which page it is.
	 *
	 * Nothing happens unless a plugin (normally the Disqus plugin) has hooked
	 * the comments template.
	 *
	 * @since 1.0.0
	 */
	public function woo_disqus_init() {
		if ( ! has_filter( 'comments_template' ) ) {
			return;
		}

		if ( true === is_product() ) {
			$this->woo_disqus_product_detail_init();
			return;
		}

		do_action( 'woo_disqus_other_page_init', $this );
	}

	/**
	 * Set up a single product page.
	 *
	 * @since 1.0.0
	 */
	public function woo_disqus_product_detail_init() {
		$product_id = (int) get_the_ID();

		if ( ! $this->is_enabled_for_product( $product_id ) ) {
			// Disqus is switched off for this product: keep the Disqus plugin's scripts off the page too.
			add_action( 'wp_enqueue_scripts', array( $this, 'woo_disqus_dequeue_scripts' ), 100 );
			return;
		}

		if ( $this->is_thread_enabled() && comments_open() ) {
			$this->detail_comments_placement();
			add_action( 'wp_enqueue_scripts', array( $this, 'woo_disqus_enqueue_scripts' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'woo_disqus_dequeue_scripts' ), 100 );
		}

		do_action( 'woo_disqus_product_page_init', $product_id, $this );
	}

	/**
	 * Whether Disqus may run on this product: yes, unless a filter says no.
	 *
	 * The paid add-on, with an active license, says no for a product whose
	 * "Turn Disqus off on this product" switch is on. The free plugin does not
	 * read that switch.
	 *
	 * @since  4.0.0
	 * @param  int $product_id The product.
	 * @return bool
	 */
	public function is_enabled_for_product( $product_id ) {
		return (bool) apply_filters( 'woo_disqus_is_enabled_for_product', true, $product_id, $this );
	}

	/**
	 * Whether the thread is switched on for product pages and the Disqus plugin is not set to inactive.
	 *
	 * @since  4.0.0
	 * @return bool
	 */
	public function is_thread_enabled() {
		return 'yes' === get_option( "{$this->plugin_input_prefix}product_detail_toggle" )
			&& 'yes' === get_option( "{$this->plugin_input_prefix}show_in_detail" )
			&& '0' !== get_option( 'disqus_active' );
	}

	/**
	 * Put the thread on the product page: in a "Comments" product tab, unless the paid add-on places it elsewhere.
	 *
	 * @since 1.0.0
	 */
	public function detail_comments_placement() {
		add_action( 'the_post', array( $this, 'remove_dsq_comments_template' ) );
		remove_action( 'pre_comment_on_post', 'dsq_pre_commment_on_post' );

		$this->custom_detail_placement = false;

		$is_placed = (bool) apply_filters( 'woo_disqus_place_comment_thread', false, $this );
		if ( ! $is_placed ) {
			add_filter( 'woocommerce_product_tabs', array( $this, 'woo_disqus_add_comment_tab' ) );
			// Block template: if the Product Details block drew no tab for it, the thread goes just after that block.
			add_filter( 'render_block', array( $this, 'add_missing_thread_after_product_details' ), 20, 2 );
		}
	}

	/**
	 * After WooCommerce's Product Details block, add the thread if no tab drew it. Hooked to render_block.
	 *
	 * The Product Details block draws the tabs, the "Comments" tab included,
	 * in both of its forms: the classic tabs, and the accordion (through
	 * WooCommerce's compatibility layer). This only adds the thread when the
	 * block drew neither, for example with that compatibility layer switched off.
	 *
	 * @since  4.0.0
	 * @param  string $block_content The block's HTML.
	 * @param  array  $block         The parsed block.
	 * @return string
	 */
	public function add_missing_thread_after_product_details( $block_content, $block ) {
		if ( ! is_array( $block ) || ! isset( $block['blockName'] ) || 'woocommerce/product-details' !== $block['blockName'] ) {
			return $block_content;
		}
		return $block_content . $this->get_thread_html();
	}

	/**
	 * The thread element, the first time it is asked for; an empty string after that.
	 *
	 * @since  4.0.0
	 * @return string
	 */
	public function get_thread_html() {
		if ( $this->is_thread_drawn ) {
			return '';
		}
		$this->is_thread_drawn = true;
		return '<div id="disqus_thread"></div>';
	}

	/**
	 * Stop the Disqus plugin from replacing the comments template on products, so WooCommerce reviews keep working.
	 *
	 * @since 1.0.0
	 */
	public function remove_dsq_comments_template() {
		if ( 'product' === get_post_type() && has_filter( 'comments_template', 'dsq_comments_template' ) ) {
			remove_filter( 'comments_template', 'dsq_comments_template' );
		}
	}

	/**
	 * Add a "Comments" product tab that holds the thread.
	 *
	 * @since 1.0.0
	 * @param  array $tabs WooCommerce's product tabs.
	 * @return array
	 */
	public function woo_disqus_add_comment_tab( $tabs ) {
		$tabs['comments'] = array(
			'title'    => __( 'Comments', 'woo-dis-comments-and-ratings' ),
			'priority' => 50,
			'callback' => array( $this, 'woo_disqus_render_disqus_comments' ),
		);
		return $tabs;
	}

	/**
	 * Print the element Disqus draws the thread into, once per page.
	 *
	 * @since 1.0.0
	 */
	public function woo_disqus_render_disqus_comments() {
		echo $this->get_thread_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with no variable parts.
	}

	/**
	 * Load the thread script with this product's details.
	 *
	 * @since 1.0.0
	 */
	public function woo_disqus_enqueue_scripts() {
		$post_id     = (int) get_the_ID();
		$script_path = $this->plugin_url['public_path'] . '/js/zamartz-disqus-embed.js';

		wp_enqueue_script(
			self::THREAD_SCRIPT_HANDLE,
			plugin_dir_url( __FILE__ ) . 'js/zamartz-disqus-embed.js',
			array(),
			Wp_Woo_Dis_Comments_And_Ratings::get_file_version( $script_path ),
			true
		);

		$settings = array(
			'post_id'                 => $post_id,
			'title'                   => get_the_title( $post_id ),
			'url'                     => get_permalink( $post_id ),
			'shortname'               => $this->disqus_shortcode_value,
			'identifier'              => $this->get_thread_identifier( $post_id ),
			'custom_detail_placement' => $this->custom_detail_placement,
		);
		wp_localize_script(
			self::THREAD_SCRIPT_HANDLE,
			'woo_disqus_config_settings',
			apply_filters( 'woo_disqus_thread_script_settings', $settings, $post_id, $this )
		);
	}

	/**
	 * The thread's Disqus identifier: the shortname, a hyphen, then the product's identifier.
	 *
	 * @since  4.0.0
	 * @param  int $post_id The product.
	 * @return string
	 */
	public function get_thread_identifier( $post_id ) {
		return $this->disqus_shortcode_value . '-' . $this->woo_disqus_post_identifier( $post_id );
	}

	/**
	 * What links a product to its Disqus thread: the product's post ID.
	 *
	 * The paid add-on can use the SKU, the slug or a value typed per product instead.
	 *
	 * @since  1.0.0
	 * @param  int $post_id The product.
	 * @return string|int
	 */
	public function woo_disqus_post_identifier( $post_id ) {
		$identifier = apply_filters( 'woo_disqus_post_identifier', $post_id, $post_id, $this );
		if ( ! is_scalar( $identifier ) || '' === (string) $identifier ) {
			return $post_id;
		}
		return $identifier;
	}

	/**
	 * Remove the Disqus plugin's own thread and count scripts.
	 *
	 * @since 1.0.0
	 */
	public function woo_disqus_dequeue_scripts() {
		wp_dequeue_script( 'disqus_count' );
		wp_dequeue_script( 'disqus_embed' );
	}
}
