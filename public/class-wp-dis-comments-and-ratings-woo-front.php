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
 * When the Product comments block (zamartz/product-comments) is in the template
 * WordPress draws for the product or in the product's own content, the block
 * draws the thread where it stands, and neither the tab nor any other
 * placement is set up. On a block theme that choice is made at
 * template_include, once the template is known; on a classic theme at 'wp'.
 *
 * It also stops the Disqus plugin from drawing its own comment form on products,
 * and removes the Disqus plugin's scripts where this plugin loads its own.
 *
 * Hooks for the paid add-on (each one is a no-op without it):
 *
 * - filter woo_disqus_is_enabled_for_product( bool $is_enabled, int $product_id, $front ): false turns Disqus off on the product.
 * - filter woo_disqus_place_comment_thread( bool $is_placed, $front ): return true after placing the thread somewhere else.
 *   Not applied when the Product comments block is on the page: the block places the thread.
 *   On a block theme it is applied at template_include (the template is chosen after 'wp'); on a classic theme at 'wp'.
 * - filter woo_disqus_product_comments_block_on_page( bool $is_on_page, int $product_id, $front ): whether the Product comments block is on the product's page.
 * - filter woo_disqus_post_identifier( $identifier, int $post_id, $front ): what links a product to its Disqus thread.
 * - filter woo_disqus_thread_script_settings( array $settings, int $post_id, $front ): the settings the thread script receives.
 * - action woo_disqus_product_page_init( int $product_id, $front ): on a product page at 'wp', after the thread script is set up
 *   (on a block theme the thread's place is set up later, at template_include).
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
	 * The name of the block that places the thread in a template.
	 *
	 * @since 4.1.0
	 * @var string
	 */
	const PRODUCT_COMMENTS_BLOCK_NAME = 'zamartz/product-comments';

	/**
	 * Blocks that draw a list of products, or another product than the one shown. A Product comments block inside one does not count as on the page.
	 *
	 * @since 4.1.0
	 * @var string[]
	 */
	const PRODUCT_LIST_BLOCK_NAMES = array( 'core/query', 'woocommerce/product-collection', 'woocommerce/related-products', 'woocommerce/product-template', 'woocommerce/single-product' );

	/**
	 * How many template parts or synced patterns deep the search for the block goes (a part that names itself stops here).
	 *
	 * @since 4.1.0
	 * @var int
	 */
	const NESTING_LIMIT = 10;

	/**
	 * The template_include priority at which a block theme's thread placement is set up: after other plugins chose the template.
	 *
	 * @since 4.1.0
	 * @var int
	 */
	const TEMPLATE_DECISION_PRIORITY = 1000;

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
	 * The Disqus shortname cleaned to the characters Disqus allows, lower case: the site address <shortname>.disqus.com.
	 *
	 * '' means no Disqus on this site.
	 *
	 * @since 1.0.0
	 * @since 4.1.2 Used for the address only; thread identifiers start with $disqus_identifier_prefix.
	 * @var string
	 */
	public $disqus_shortcode_value;

	/**
	 * The shortname as stored, the start of every thread identifier ("<shortname>-<product identifier>").
	 *
	 * Version 3 built identifiers from the stored value as typed (capital letters, spaces and dots
	 * included); 4.0.0 to 4.1.1 used the cleaned value, so a site from version 3 lost its threads when
	 * its shortname had such characters. Since 4.1.2 identifiers use the stored value again.
	 *
	 * @since 4.1.2
	 * @var string
	 */
	public $disqus_identifier_prefix = '';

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
	 * by WooCommerce's compatibility layer), so the first one wins. Set by the
	 * Comments tab, the fallback after the Product Details block and the paid
	 * placements; the Product comments block reads it but does not set it.
	 *
	 * @since 4.0.0
	 * @var bool
	 */
	public $is_thread_drawn = false;

	/**
	 * The product whose thread this page loads (its thread script is enqueued), or 0 when the page loads none.
	 *
	 * The Product comments block draws its thread only for this product.
	 *
	 * @since 4.1.0
	 * @var int
	 */
	public $thread_product_id = 0;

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
		$stored_shortname               = get_option( "{$this->plugin_input_prefix}shortcode_value" );
		$this->disqus_identifier_prefix = is_scalar( $stored_shortname ) ? (string) $stored_shortname : '';
		$this->disqus_shortcode_value   = Wp_Woo_Dis_Comments_And_Ratings::clean_shortname( $this->disqus_identifier_prefix );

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
			$this->thread_product_id = $product_id;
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
	 * Where the thread goes depends on whether the Product comments block is
	 * on the page. On a block theme that is only known once WordPress has
	 * chosen the template, after the 'wp' hook, so the choice waits for the
	 * template_include filter (set_up_placement_for_template()). On a classic
	 * theme the product's own content is all there is to read, so the choice
	 * is made here. Either way it is made before anything is drawn.
	 *
	 * @since 1.0.0
	 * @since 4.1.0 Leaves the thread to the Product comments block when the block is on the page.
	 */
	public function detail_comments_placement() {
		add_action( 'the_post', array( $this, 'remove_dsq_comments_template' ) );
		remove_action( 'pre_comment_on_post', 'dsq_pre_commment_on_post' );

		$this->custom_detail_placement = false;

		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			add_filter( 'template_include', array( $this, 'set_up_placement_for_template' ), self::TEMPLATE_DECISION_PRIORITY );
			return;
		}
		$this->set_up_thread_placement( (int) get_the_ID() );
	}

	/**
	 * On a block theme, set up the thread's place once the template is chosen. Hooked late to template_include.
	 *
	 * WordPress has by then put the chosen template's block markup in
	 * $_wp_current_template_content; the page itself (head and body) is drawn
	 * after this filter, so the tab, the fallback and the paid placements are
	 * still in time.
	 *
	 * @since  4.1.0
	 * @param  string $template The template file WordPress will load.
	 * @return string The same template file, unchanged.
	 */
	public function set_up_placement_for_template( $template ) {
		$product_id = $this->thread_product_id > 0 ? $this->thread_product_id : (int) get_the_ID();
		$this->set_up_thread_placement( $product_id );
		return $template;
	}

	/**
	 * Set up where the thread goes: nowhere when the Product comments block is on the page; else the paid placement, or the Comments tab.
	 *
	 * @since 4.1.0
	 * @param int $product_id The product shown.
	 */
	public function set_up_thread_placement( $product_id ) {
		if ( $this->is_product_comments_block_on_page( $product_id ) ) {
			return;
		}

		$is_placed = (bool) apply_filters( 'woo_disqus_place_comment_thread', false, $this );
		if ( ! $is_placed ) {
			add_filter( 'woocommerce_product_tabs', array( $this, 'woo_disqus_add_comment_tab' ) );
			// Block template: if the Product Details block drew no tab for it, the thread goes just after that block.
			add_filter( 'render_block', array( $this, 'add_missing_thread_after_product_details' ), 20, 2 );
		}
	}

	/**
	 * Whether the Product comments block is on this product's page, where it will draw this product's thread.
	 *
	 * It looks in the product's own content and, on a block theme, in the
	 * template WordPress chose for the page ($_wp_current_template_content,
	 * set before template_include), following template parts and synced
	 * patterns. A block inside a product list (a query, Product Collection,
	 * related products, a Single Product block) does not count: it draws
	 * another product's thread, or nothing. The filter
	 * woo_disqus_product_comments_block_on_page can change the answer.
	 *
	 * @since  4.1.0
	 * @param  int $product_id The product.
	 * @return bool
	 */
	public function is_product_comments_block_on_page( $product_id ) {
		$product_id       = (int) $product_id;
		$template_content = isset( $GLOBALS['_wp_current_template_content'] ) && is_string( $GLOBALS['_wp_current_template_content'] ) ? $GLOBALS['_wp_current_template_content'] : '';

		$is_on_page = $this->has_product_comments_block( (string) get_post_field( 'post_content', $product_id ) )
			|| $this->has_product_comments_block( $template_content );

		return (bool) apply_filters( 'woo_disqus_product_comments_block_on_page', $is_on_page, $product_id, $this );
	}

	/**
	 * Whether block markup holds the Product comments block outside any product list, following template parts and synced patterns.
	 *
	 * @since  4.1.0
	 * @param  string $content The block markup.
	 * @param  int    $depth   How many template parts or synced patterns deep this is.
	 * @return bool
	 */
	public function has_product_comments_block( $content, $depth = 0 ) {
		if ( ! is_string( $content ) || false === strpos( $content, '<!-- wp:' ) || $depth > self::NESTING_LIMIT ) {
			return false;
		}
		return $this->has_product_comments_block_in( parse_blocks( $content ), $depth );
	}

	/**
	 * The same search over parsed blocks.
	 *
	 * @since  4.1.0
	 * @param  array $parsed_blocks Blocks from parse_blocks().
	 * @param  int   $depth         How many template parts or synced patterns deep this is.
	 * @return bool
	 */
	private function has_product_comments_block_in( $parsed_blocks, $depth ) {
		foreach ( (array) $parsed_blocks as $parsed_block ) {
			if ( ! is_array( $parsed_block ) || empty( $parsed_block['blockName'] ) ) {
				continue;
			}
			$block_name = $parsed_block['blockName'];
			$attributes = isset( $parsed_block['attrs'] ) && is_array( $parsed_block['attrs'] ) ? $parsed_block['attrs'] : array();

			if ( self::PRODUCT_COMMENTS_BLOCK_NAME === $block_name ) {
				return true;
			}
			if ( in_array( $block_name, self::PRODUCT_LIST_BLOCK_NAMES, true ) ) {
				continue;
			}
			if ( 'core/template-part' === $block_name && $this->has_product_comments_block( $this->get_template_part_content( $attributes ), $depth + 1 ) ) {
				return true;
			}
			if ( 'core/block' === $block_name && $this->has_product_comments_block( $this->get_synced_pattern_content( $attributes ), $depth + 1 ) ) {
				return true;
			}
			if ( ! empty( $parsed_block['innerBlocks'] ) && $this->has_product_comments_block_in( $parsed_block['innerBlocks'], $depth ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The block markup of the template part a Template Part block names, as WordPress finds it (the Site Editor's copy or the theme's file).
	 *
	 * @since  4.1.0
	 * @param  array $attributes The Template Part block's attributes: slug, and theme (the current theme when missing).
	 * @return string '' when there is no such part.
	 */
	private function get_template_part_content( $attributes ) {
		if ( empty( $attributes['slug'] ) || ! is_string( $attributes['slug'] ) || ! function_exists( 'get_block_template' ) ) {
			return '';
		}
		$theme         = isset( $attributes['theme'] ) && is_string( $attributes['theme'] ) ? $attributes['theme'] : get_stylesheet();
		$template_part = get_block_template( $theme . '//' . $attributes['slug'], 'wp_template_part' );
		return ( $template_part && isset( $template_part->content ) && is_string( $template_part->content ) ) ? $template_part->content : '';
	}

	/**
	 * The block markup of the synced pattern a Pattern block (core/block) points to, when WordPress would draw it.
	 *
	 * @since  4.1.0
	 * @param  array $attributes The Pattern block's attributes: ref, the pattern's post ID.
	 * @return string '' when the pattern is missing, not published or password protected.
	 */
	private function get_synced_pattern_content( $attributes ) {
		if ( empty( $attributes['ref'] ) || ! is_numeric( $attributes['ref'] ) ) {
			return '';
		}
		$pattern = get_post( (int) $attributes['ref'] );
		if ( ! $pattern || 'wp_block' !== $pattern->post_type || 'publish' !== $pattern->post_status || ! empty( $pattern->post_password ) ) {
			return '';
		}
		return (string) $pattern->post_content;
	}

	/**
	 * The Product comments block's HTML: its wrapper, the optional heading and the thread element. Called from the block's render.php.
	 *
	 * Draws nothing (an empty string) unless this is the single product page
	 * of the block's product, with the thread switched on for it (the same
	 * checks that load the thread script), and the thread is not already on
	 * the page from the Comments tab, the fallback or a paid placement.
	 *
	 * Every render of the block draws the thread element: the block does not
	 * use the once-per-page flag (is_thread_drawn). Another plugin may render
	 * the product's content and throw the result away (an SEO or reading-time
	 * plugin running the_content in the page head); with the flag, that render
	 * took the thread from the page itself. A page that prints two thread
	 * elements (the block in the template and in the product's content) keeps
	 * the first one: the thread script removes the others.
	 *
	 * @since  4.1.0
	 * @since  4.1.2 Draws the thread in every render; no longer sets is_thread_drawn.
	 * @param  array         $attributes The block's attributes: heading (text) and headingLevel (2 to 6).
	 * @param  WP_Block|null $block      The block, for its postId context.
	 * @return string
	 */
	public function get_product_comments_block_html( $attributes, $block = null ) {
		if ( ! is_product() || '' === $this->disqus_shortcode_value ) {
			return '';
		}

		$product_id = (int) get_queried_object_id();
		if ( is_object( $block ) && isset( $block->context['postId'] ) && (int) $block->context['postId'] !== $product_id ) {
			return '';
		}

		$is_thread_on = $product_id > 0
			&& $this->thread_product_id === $product_id
			&& $this->is_thread_enabled()
			&& $this->is_enabled_for_product( $product_id )
			&& comments_open( $product_id );
		if ( ! $is_thread_on ) {
			return '';
		}

		if ( $this->is_thread_drawn ) {
			return '';
		}
		$thread_html = self::get_thread_element();

		$attributes    = is_array( $attributes ) ? $attributes : array();
		$heading_text  = isset( $attributes['heading'] ) && is_string( $attributes['heading'] ) ? trim( wp_strip_all_tags( $attributes['heading'] ) ) : '';
		$heading_level = isset( $attributes['headingLevel'] ) && is_numeric( $attributes['headingLevel'] ) ? (int) $attributes['headingLevel'] : 2;
		$heading_level = max( 2, min( 6, $heading_level ) );

		$heading_html = '';
		if ( '' !== $heading_text ) {
			$heading_html = '<h' . $heading_level . ' class="zm-product-comments__heading">' . esc_html( $heading_text ) . '</h' . $heading_level . '>';
		}

		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'zm-product-comments' ) ) . '>' . $heading_html . $thread_html . '</div>';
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
		return $block_content . $this->get_thread_html( self::get_block_alignment( $block ) );
	}

	/**
	 * A block's wide or full alignment, or '' for any other or none.
	 *
	 * On a block theme the thread drawn beside the Product Details block takes
	 * that block's width, so it lines up with the product above and below it
	 * instead of the narrower content width.
	 *
	 * @since  4.1.0
	 * @param  array $block The parsed block.
	 * @return string 'wide', 'full' or ''.
	 */
	public static function get_block_alignment( $block ) {
		if ( ! is_array( $block ) || ! isset( $block['attrs']['align'] ) || ! is_string( $block['attrs']['align'] ) ) {
			return '';
		}
		return in_array( $block['attrs']['align'], array( 'wide', 'full' ), true ) ? $block['attrs']['align'] : '';
	}

	/**
	 * The thread element, the first time it is asked for; an empty string after that.
	 *
	 * @since  4.0.0
	 * @since  4.1.0 Takes an alignment: 'wide' or 'full' adds core's alignwide or alignfull class.
	 * @param  string $alignment 'wide', 'full', or '' for none.
	 * @return string
	 */
	public function get_thread_html( $alignment = '' ) {
		if ( $this->is_thread_drawn ) {
			return '';
		}
		$this->is_thread_drawn = true;
		return self::get_thread_element( $alignment );
	}

	/**
	 * The thread element itself, every time it is asked for.
	 *
	 * @since  4.1.2
	 * @param  string $alignment 'wide' or 'full' adds core's alignwide or alignfull class; '' for none.
	 * @return string
	 */
	public static function get_thread_element( $alignment = '' ) {
		if ( 'wide' === $alignment || 'full' === $alignment ) {
			return '<div id="disqus_thread" class="align' . $alignment . '"></div>';
		}
		return '<div id="disqus_thread"></div>';
	}

	/**
	 * The elements and attributes the thread element is drawn with, for wp_kses() where it is printed.
	 *
	 * @since  4.1.1
	 * @return array
	 */
	public static function get_thread_allowed_html() {
		return array(
			'div' => array(
				'id'    => true,
				'class' => true,
			),
		);
	}

	/**
	 * The elements and attributes the Product comments block is drawn with, for wp_kses() where it is printed.
	 *
	 * The wrapper takes every attribute get_block_wrapper_attributes() can give it (class, style
	 * and id); the heading is h2 to h6 with its class; the thread element is a div with its id and
	 * alignment class.
	 *
	 * @since  4.1.1
	 * @return array
	 */
	public static function get_product_comments_block_allowed_html() {
		$allowed_html = array(
			'div' => array(
				'class' => true,
				'style' => true,
				'id'    => true,
			),
		);
		foreach ( array( 'h2', 'h3', 'h4', 'h5', 'h6' ) as $heading_tag ) {
			$allowed_html[ $heading_tag ] = array( 'class' => true );
		}
		return $allowed_html;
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
		echo wp_kses( $this->get_thread_html(), self::get_thread_allowed_html() );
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
	 * The thread's Disqus identifier: the shortname as stored, a hyphen, then the product's identifier.
	 *
	 * The same as version 3 built it ("MyShop-123"), so threads posted on version 3 keep showing.
	 *
	 * @since  4.0.0
	 * @since  4.1.2 Starts with the stored shortname, not the cleaned one.
	 * @param  int $post_id The product.
	 * @return string
	 */
	public function get_thread_identifier( $post_id ) {
		return $this->disqus_identifier_prefix . '-' . $this->woo_disqus_post_identifier( $post_id );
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
