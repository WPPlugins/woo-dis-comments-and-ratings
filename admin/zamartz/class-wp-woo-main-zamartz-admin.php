<?php

defined( 'ABSPATH' ) || exit;

/**
 * Core file responsible for initializing the Zamartz admin
 *
 * @link       https://zamartz.com
 * @since      2.1.3
 * @author     Zachary Martz <zam@zamartz.com>
 * 
 */

/*
 * Names. Since 2.5.0 the class is Zamartz_Shared_Admin and the constants are
 * ZAMARTZ_SHARED_ADMIN_VERSION and ZAMARTZ_SHARED_ADMIN_SUPPORTS_*. The names
 * every released plugin and add-on uses stay, with the same meaning:
 * Wp_Woo_Main_Zamartz_Admin is the same class (an alias), and every
 * WP_ZAMARTZ_ADMIN_* constant is still defined, with the same value.
 * New capabilities have only the new-style name.
 *
 * Load order. Several plugins carry a copy of this file, and released copies
 * (2.1.3 to 2.4.4) declare Wp_Woo_Main_Zamartz_Admin with no class_exists()
 * check. Plugins all choose the newest announced copy, so normally only that
 * one is required. If another copy's class was nevertheless declared first in
 * this request, that copy is the one in use: this file then declares nothing
 * and defines nothing, so there is no "Cannot declare class" error, and no
 * constant claims a version or a capability the running class does not have.
 *
 * The class is declared inside the condition on purpose: a class declared at
 * the top level of a file is created when the file is compiled, before any
 * check in the file can run.
 */
if (!class_exists('Zamartz_Shared_Admin', false) && !class_exists('Wp_Woo_Main_Zamartz_Admin', false)) {

	/**
	 * The version of this copy. Keep every part to one digit: plugins released
	 * before 4.0 compare versions as plain text. The two names always hold the
	 * same value.
	 */
	if (!defined('ZAMARTZ_SHARED_ADMIN_VERSION')) {
		define('ZAMARTZ_SHARED_ADMIN_VERSION', '2.5.2');
	}
	if (!defined('WP_ZAMARTZ_ADMIN_VERSION')) {
		define('WP_ZAMARTZ_ADMIN_VERSION', '2.5.2');
	}

	/**
	 * This copy has a working Plugins tab and a "My Plugins" list on the
	 * dashboard (since 2.2.2). A plugin checks for this before it registers
	 * itself there, and falls back to Add-ons with an older copy.
	 */
	if (!defined('ZAMARTZ_SHARED_ADMIN_SUPPORTS_PLUGINS_TAB')) {
		define('ZAMARTZ_SHARED_ADMIN_SUPPORTS_PLUGINS_TAB', true);
	}
	if (!defined('WP_ZAMARTZ_ADMIN_SUPPORTS_PLUGINS_TAB')) {
		define('WP_ZAMARTZ_ADMIN_SUPPORTS_PLUGINS_TAB', true);
	}

	/**
	 * This copy builds one settings section at a time through the per-section
	 * hooks (zamartz_admin_plugin_settings_<section> and the others), and has the
	 * Zamartz_Settings_Section helper for a section shown on two screens with
	 * one save handler (since 2.4.0). A plugin checks for this before using them.
	 */
	if (!defined('ZAMARTZ_SHARED_ADMIN_SUPPORTS_SECTION_HOOKS')) {
		define('ZAMARTZ_SHARED_ADMIN_SUPPORTS_SECTION_HOOKS', true);
	}
	if (!defined('WP_ZAMARTZ_ADMIN_SUPPORTS_SECTION_HOOKS')) {
		define('WP_ZAMARTZ_ADMIN_SUPPORTS_SECTION_HOOKS', true);
	}

	/**
	 * This copy draws and saves field states and the newer section options
	 * (since 2.4.1): disabled and locked fields, a note under a field, selects
	 * with disabled choices, the button_row field type, the filter
	 * zamartz_admin_section_savable_fields_<section>, and Zamartz_Settings_Section's
	 * capability, show_save_button and late (callable) labels. A plugin checks
	 * for this before relying on any of them; an older copy draws a disabled
	 * field as an ordinary one and saves it.
	 */
	if (!defined('ZAMARTZ_SHARED_ADMIN_SUPPORTS_FIELD_STATES')) {
		define('ZAMARTZ_SHARED_ADMIN_SUPPORTS_FIELD_STATES', true);
	}
	if (!defined('WP_ZAMARTZ_ADMIN_SUPPORTS_FIELD_STATES')) {
		define('WP_ZAMARTZ_ADMIN_SUPPORTS_FIELD_STATES', true);
	}

	/**
	 * This copy has the additions of 2.4.2: the license screen's
	 * zamartz:license-changed event and field_notes replies
	 * (get_zamartz_field_notes_for_reply()), the 'secret' field setting, the
	 * Status & Debug answer beside its link, and Zamartz_Settings_Section's
	 * drawing context ('zamartz', 'woocommerce' or 'other') for label closures.
	 * A plugin checks for this before relying on any of them.
	 */
	if (!defined('ZAMARTZ_SHARED_ADMIN_SUPPORTS_LICENSE_EVENTS')) {
		define('ZAMARTZ_SHARED_ADMIN_SUPPORTS_LICENSE_EVENTS', true);
	}
	if (!defined('WP_ZAMARTZ_ADMIN_SUPPORTS_LICENSE_EVENTS')) {
		define('WP_ZAMARTZ_ADMIN_SUPPORTS_LICENSE_EVENTS', true);
	}

	/**
	 * This copy's section save writes only what changed (since 2.5.0): a field
	 * posted with the value it already holds, a locked or disabled field, and a
	 * stored value that is not one of the choices offered are left as stored.
	 * A plugin with its own "keep untouched values" code may drop it when this
	 * is defined.
	 */
	if (!defined('ZAMARTZ_SHARED_ADMIN_SUPPORTS_CHANGED_ONLY_SAVE')) {
		define('ZAMARTZ_SHARED_ADMIN_SUPPORTS_CHANGED_ONLY_SAVE', true);
	}

	/**
	 * This copy shows the deactivation feedback pop-up on the Plugins screens
	 * for every plugin that loads it, with its own Ajax handler (since 2.5.0).
	 * A plugin no longer needs to add the two hooks itself; one that does is
	 * not shown the pop-up twice. The filter zamartz_admin_deactivation_feedback
	 * turns it off for one plugin.
	 */
	if (!defined('ZAMARTZ_SHARED_ADMIN_SUPPORTS_DEACTIVATION_FEEDBACK')) {
		define('ZAMARTZ_SHARED_ADMIN_SUPPORTS_DEACTIVATION_FEEDBACK', true);
	}

	/**
	 * The shared ZAMARTZ admin: its menu, screens, scripts and shared Ajax handlers.
	 *
	 * Named Wp_Woo_Main_Zamartz_Admin before 2.5.0; that name still works.
	 */
	class Zamartz_Shared_Admin
	{

		/**
		 * Real path to zamartz folder for the active zamartz admin
		 *
		 * @since    1.0.0
		 * @access   private
		 * @var      string    $zamartz_path    Path to zamartz folder.
		 */
		private $zamartz_path;

		/**
		 * Plugin specific data currently accessing Zamartz Admin
		 *
		 * @since    1.0.0
		 * @access   private
		 * @var      array    $plugin_data    Plugin data.
		 */
		private $plugin_data;

		/**
		 * Full URL to zamartz folder for the active zamartz admin
		 *
		 * @since    1.0.0
		 * @access   private
		 * @var      string    $zamartz_url    Url to zamartz folder.
		 */
		private $zamartz_url;

		/**
		 * Whether the shared hooks (scripts, styles, notice, Ajax handlers) have been added.
		 *
		 * @since    2.3.1
		 * @access   private
		 * @var      bool    $shared_hooks_added
		 */
		private static $shared_hooks_added = false;

		/**
		 * The user meta key that records a user closed the event sharing notice.
		 */
		const EVENT_TRACKER_NOTICE_DISMISSED_META_KEY = 'zamartz_admin_event_tracker_notice_dismissed';

		/**
		 * The Ajax action of the deactivation feedback pop-up the shared admin adds itself (since 2.5.0).
		 * Plugins that add the pop-up themselves keep their own action, <prefix>deactitvate_plugin.
		 */
		const DEACTIVATION_FEEDBACK_ACTION = 'zamartz_deactivation_feedback';


		/**
		 * Initialize the class and set its properties.
		 *
		 * @since    1.0.0
		 */
		public function __construct($plugin_data)
		{
			//The version constants (both names) are defined when this file is loaded, above the class.
			$this->zamartz_path = dirname(__FILE__);
			$this->zamartz_url = self::get_admin_folder_url(__FILE__);
			$this->plugin_data = $plugin_data;

			//Include Core zamartz admin functionality
			require_once $this->zamartz_path . '/helper/core-zamartz-functions.php';

			//The section save's "write only what changed" rules (since 2.5.0)
			require_once $this->zamartz_path . '/helper/zamartz-section-save-functions.php';

			/**
			 * Standalone helpers (since 2.5.0): which copies of a plugin and its add-on are installed,
			 * and an add-on's "free plugin missing or too old" state. Each defines its functions only
			 * when no other copy has, so requiring them is safe whichever copy loaded first. A plugin's
			 * uninstall.php includes the first from its own copy. The add-on updater pieces are not
			 * loaded here: only paid add-ons carry that file.
			 */
			require_once $this->zamartz_path . '/helper/zamartz-installed-plugins.php';
			require_once $this->zamartz_path . '/helper/zamartz-add-on-requirement.php';

			//Include Trait class file for general paramters and methods
			if (!trait_exists('Zamartz_General')) {
				require_once $this->zamartz_path . '/helper/trait-zamartz-general.php';
			}

			//Include Trait class file for generating HTML templates
			if (!trait_exists('Zamartz_HTML_Template')) {
				require_once $this->zamartz_path . '/helper/trait-zamartz-html-template.php';
			}

			//Include Trait class file for RSS methods
			if (!trait_exists('Zamartz_RSS_Methods')) {
				require_once $this->zamartz_path . '/helper/trait-zamartz-rss-methods.php';
			}

			//A settings section drawn on the ZAMARTZ screen and on a WooCommerce settings tab, with one save handler
			if (!class_exists('Zamartz_Settings_Section')) {
				require_once $this->zamartz_path . '/helper/class-zamartz-settings-section.php';
			}

			/**
			 * Compatibility with plugins released before 2.4.0, only on sites that run one.
			 * See helper/class-zamartz-legacy-compatibility.php for why it exists.
			 */
			if (!class_exists('Zamartz_Legacy_Compatibility')) {
				require_once $this->zamartz_path . '/helper/class-zamartz-legacy-compatibility.php';
			}
			Zamartz_Legacy_Compatibility::load_license_methods();

			//Set active plugin list currently accessing Zamartz admin
			zamartz_set_active_plugin_list(isset($this->plugin_data['plugin_name']) ? $this->plugin_data['plugin_name'] : '');

			//Every plugin that loads the shared admin gets the deactivation feedback pop-up on the Plugins screens (since 2.5.0)
			self::add_deactivation_feedback_plugin(is_array($this->plugin_data) ? $this->plugin_data : array());

			//Initialize Zamartz admin menu
			add_action('admin_menu', array($this, 'init_menu'));

			//Initialize Zamartz network admin menu
			add_action('network_admin_menu', array($this, 'init_network_menu'));

			/**
			 * Every Zamartz plugin creates its own instance of this class. The
			 * scripts, styles, notice and Ajax handlers below are shared, so they
			 * are hooked once, by the first instance. Hooking them per instance
			 * printed the localized script data once per plugin.
			 */
			if (self::$shared_hooks_added) {
				return;
			}
			self::$shared_hooks_added = true;

			//Register Zamartz common JS and CSS files everywhere, enqueue them only where they are used
			add_action('admin_enqueue_scripts', array($this, 'zamartz_enqueue_scripts'));
			add_action('admin_enqueue_scripts', array($this, 'zamartz_enqueue_styles'));
			add_action('admin_enqueue_scripts', array($this, 'add_select2_dependency_when_available'), 999);
			//The Customizer does not run admin_enqueue_scripts; Shop Page Manager draws the shared controls there
			add_action('customize_controls_enqueue_scripts', array($this, 'zamartz_enqueue_scripts'));
			add_action('customize_controls_enqueue_scripts', array($this, 'zamartz_enqueue_styles'));
			add_action('customize_controls_enqueue_scripts', array($this, 'add_select2_dependency_when_available'), 999);

			/*
			 * The event sharing notice, hooked once like the rest of this block. Before 2.5.1 a
			 * global variable also guarded this; the class's own record above already ensures
			 * it, so no global variable is set any more.
			 */
			add_action('admin_notices', array($this, 'get_event_tracker_notice_html'));

			//Event tracking notice box action
			add_action('wp_ajax_wp_zamartz_admin_event_tracker_ajax', array($this, 'wp_zamartz_admin_event_tracker_ajax'));

			/**
			 * The dashboard's "Review Now" click is recorded through zamartz_review_now_ajax (since
			 * 2.5.1 the shared admin handles it itself). Added only when nothing has added it yet:
			 * Shop Page Manager adds its own when nothing has, so whichever comes first is the only one.
			 */
			if (false === has_action('wp_ajax_zamartz_review_now_ajax')) {
				add_action('wp_ajax_zamartz_review_now_ajax', array($this, 'zamartz_review_now_ajax'));
			}

			//Closing a dashboard box (the review request, the paid add-ons notice)
			add_action('wp_ajax_zamartz_dismiss_dashboard_box_ajax', array($this, 'zamartz_dismiss_dashboard_box_ajax'));

			//Add ajax action to save form data
			add_action('wp_ajax_wp_zamartz_admin_general_form_data_ajax', array($this, 'save_form_data_ajax'));

			/**
			 * The deactivation feedback pop-up for every plugin in the list (since 2.5.0). Printed
			 * late in the footer, after a plugin that adds the pop-up itself (priority 10) has
			 * printed its own, so that plugin is skipped; see print_deactivation_feedback_modals().
			 */
			add_action('admin_footer', array($this, 'print_deactivation_feedback_modals'), 100);
			add_action('wp_ajax_' . self::DEACTIVATION_FEEDBACK_ACTION, array($this, 'zamartz_deactivation_feedback_ajax'));

			//Check permission before the license handlers of plugins released before 2.4.0 run, only when one is on the site
			Zamartz_Legacy_Compatibility::add_license_request_checks();
		}

		/**
		 * Initialize the zamartz admin menu. 
		 *
		 * @since    1.0.0
		 */
		public function init_menu()
		{
			global $admin_page_hooks, $submenu;
			$main_menu = 'zamartz-admin';
			if (empty($admin_page_hooks[$main_menu])) {
				add_menu_page(__('ZAMARTZ Admin Dashboard', 'woo-dis-comments-and-ratings'), 'ZAMARTZ', get_zamartz_admin_capability(), 'zamartz-admin', array($this, 'zamartz_admin_dashboard'), $this->zamartz_url . 'assets/images/zamartz-icon-menu.png', '50');

				if (!in_array('zamartz-admin', (array) $submenu)) {
					add_submenu_page('zamartz-admin', __('Dashboard', 'woo-dis-comments-and-ratings'), __('Dashboard', 'woo-dis-comments-and-ratings'), get_zamartz_admin_capability(), 'zamartz-admin');
				}

				if (!in_array('zamartz-settings', (array) $submenu)) {
					$settings_page_hook = add_submenu_page('zamartz-admin', __('Settings', 'woo-dis-comments-and-ratings'), __('Settings', 'woo-dis-comments-and-ratings'), get_zamartz_admin_capability(), 'zamartz-settings', array($this, 'zamartz_admin_settings'));
					//Before anything is printed or enqueued: an unknown section= goes to the section the screen draws (since 2.5.0)
					if (is_string($settings_page_hook) && $settings_page_hook !== '') {
						add_action('load-' . $settings_page_hook, array($this, 'redirect_unknown_settings_section'));
					}
				}
				if (!in_array('zamartz-status', (array) $submenu)) {
					add_submenu_page('zamartz-admin', __('Status', 'woo-dis-comments-and-ratings'), __('Status', 'woo-dis-comments-and-ratings'), get_zamartz_admin_capability(), 'zamartz-status', array($this, 'zamartz_admin_status'));
				}
			}
		}

		/**
		 * Initialize the zamartz network admin menu. 
		 *
		 * @since    1.0.0
		 */
		public function init_network_menu()
		{
			global $admin_page_hooks, $submenu;
			if (empty($admin_page_hooks['zamartz-network-admin'])) {
				add_menu_page(__('ZAMARTZ Network Admin', 'woo-dis-comments-and-ratings'), 'ZAMARTZ', get_zamartz_admin_capability(true), 'zamartz-network-admin', array($this, 'zamartz_network_admin_dashboard'), $this->zamartz_url . 'assets/images/zamartz-icon-menu.png', '50');
				if (!in_array('zamartz-network-admin', (array) $submenu)) {
					add_submenu_page('zamartz-network-admin', __('Dashboard', 'woo-dis-comments-and-ratings'), __('Dashboard', 'woo-dis-comments-and-ratings'), get_zamartz_admin_capability(true), 'zamartz-network-admin');
				}
				if (!in_array('zamartz-network-settings', (array) $submenu)) {
					add_submenu_page('zamartz-network-admin', __('Settings', 'woo-dis-comments-and-ratings'), __('Settings', 'woo-dis-comments-and-ratings'), get_zamartz_admin_capability(true), 'zamartz-network-settings', array($this, 'zamartz_network_admin_settings'));
				}
			}
		}

		/**
		 * Function is responsible of displaying the data on the dashboard. There are two instances
		 * free and paid version. For either case, the modules will be displayed accordingly.
		 *
		 * @since    1.0.0
		 */
		public function zamartz_admin_dashboard()
		{
			/**
			 * The class responsible for defining all actions that occur in the Zamartz dashboard.
			 */
			require_once $this->zamartz_path . '/class-zamartz-dashboard.php';
			$zamartz_dashboard = new Zamartz_Dashboard;
			$zamartz_dashboard->init();
		}

		/**
		 * Function is responsible of displaying all admin related general settings. 
		 * There are two instances free and paid version. 
		 * For either case, the modules will be displayed accordingly.
		 *
		 * @since    1.0.0
		 */
		public function zamartz_admin_settings()
		{
			/**
			 * The class responsible for defining all actions that occur in the Zamartz settings.
			 */
			require_once $this->zamartz_path . '/class-zamartz-settings.php';
			$zamartz_settings = new Zamartz_Settings;
			$zamartz_settings->init();
		}

		/**
		 * Function is responsible for displaying the current status of the plugins.
		 * 
		 * @since    1.0.0
		 */
		public function zamartz_admin_status()
		{
			/**
			 * The class responsible for defining all actions that occur in the Zamartz status.
			 */
			require_once $this->zamartz_path . '/class-zamartz-status.php';
			$zamartz_status = new Zamartz_Status;
			$zamartz_status->init();
		}

		/**
		 * Function is responsible of displaying the data on the network dashboard for Zamartz admin. 
		 * There are two instances free and paid version. 
		 * For either case, the modules will be displayed accordingly.
		 * 
		 * @since    1.0.0
		 */
		public function zamartz_network_admin_dashboard()
		{
			/**
			 * The class responsible for defining all actions that occur in the Zamartz status.
			 */
			require_once $this->zamartz_path . '/network/class-zamartz-network-dashboard.php';
			$zamartz_dashboard = new Zamartz_Network_Dashboard;
			$zamartz_dashboard->init();
		}

		/**
		 * Function is responsible of displaying all admin related general settings. 
		 * There are two instances free and paid version. 
		 * For either case, the modules will be displayed accordingly.
		 *
		 * @since    1.0.0
		 */
		public function zamartz_network_admin_settings()
		{
			/**
			 * The class responsible for defining all actions that occur in the Zamartz settings.
			 */
			require_once $this->zamartz_path . '/network/class-zamartz-network-settings.php';
			$zamartz_settings = new Zamartz_Network_Settings;
			$zamartz_settings->init();
		}

		/**
		 * The settings address to send the browser to when it asks for a section no plugin registers, or ''.
		 *
		 * An old bookmarked link (Shop Page Manager 3.x, for example) can carry a
		 * section= that no plugin registers any more. The screen then draws the
		 * tab's first section (get_zamartz_settings_section_to_show()), but a
		 * plugin decides whether to load its own script and style from the
		 * address, which still names the unknown section, so they were left out.
		 * Sending the browser to the address of the section actually drawn makes
		 * the two agree, whatever the plugin reads ($_GET, the request address or
		 * get_zamartz_requested_value()). Only the section changes; the rest of the
		 * address is kept. The General tab has no sections and is left alone.
		 *
		 * @since    2.5.0
		 * @return   string
		 */
		public function get_unknown_settings_section_redirect()
		{
			$requested_section = get_zamartz_requested_value('section');
			if ($requested_section === '') {
				return '';
			}
			if (!class_exists('Zamartz_Settings', false)) {
				require_once $this->zamartz_path . '/class-zamartz-settings.php';
			}
			$zamartz_settings = new Zamartz_Settings;
			$current_tab = Zamartz_Settings::resolve_tab(get_zamartz_requested_value('tab'), $zamartz_settings->get_tab_list(), 'general');
			$tab_hooks = array('plugins' => 'plugin', 'addons' => 'addon');
			if (!isset($tab_hooks[$current_tab])) {
				return '';
			}
			$section_to_show = get_zamartz_settings_section_to_show($tab_hooks[$current_tab], $current_tab, $requested_section);
			//The address is read back through sanitize_key(), so a registered key it would change (capitals) is compared cleaned: sending the browser there would only come back here
			if (sanitize_key($section_to_show) === $requested_section) {
				return '';
			}
			if ($section_to_show === '') {
				return remove_query_arg('section');
			}
			return add_query_arg('section', rawurlencode($section_to_show));
		}

		/**
		 * Send the browser from an unknown settings section to the one the screen draws. Hooked to the settings screen's load- action.
		 *
		 * @since    2.5.0
		 */
		public function redirect_unknown_settings_section()
		{
			$redirect_address = $this->get_unknown_settings_section_redirect();
			if ($redirect_address === '') {
				return;
			}
			wp_safe_redirect($redirect_address);
			exit;
		}

		/**
		 * Save the form data of settings page
		 * 
		 * Answers with the same JSON as always (status, message, class), as text,
		 * because the shared script reads it as JSON text (JSON.parse since 2.5.0).
		 *
		 * @since    1.0.0
		 */
		public function save_form_data_ajax()
		{
			$posted_fields = get_zamartz_posted_form_data();

			$nonce_value = isset($posted_fields['zamartz_settings_nonce']) && is_string($posted_fields['zamartz_settings_nonce']) ? $posted_fields['zamartz_settings_nonce'] : '';
			$refusal_reason = get_zamartz_admin_request_refusal($nonce_value, 'zamartz-settings', zamartz_is_network_admin_request());
			if ($refusal_reason !== '') {
				echo wp_json_encode(array('status' => false, 'message' => get_zamartz_admin_refusal_message($refusal_reason)));
				wp_die();
			}
			global $wpdb;

			$option_prefix = 'wp_zamartz_admin';
			$error = false;
			$message = __('Your settings have been saved.', 'woo-dis-comments-and-ratings');
			$class = 'updated inline';
			foreach ($posted_fields as $key => $data) {
				if (!zamartz_is_option_name_allowed((string) $key, $option_prefix)) {
					continue;
				}
				/*
				 * The General screen has no "__remove__" fields (a plugin's own screen may use
				 * them, through the trait's save). A posted name of that form is skipped, so
				 * this save only ever writes an option named exactly as the field.
				 */
				if (strpos((string) $key, $option_prefix . '__remove__') === 0) {
					continue;
				}
				$option_name = (string) $key;
				$data = sanitize_zamartz_setting_value($data);
				$consent_before_save = get_option('wp_zamartz_admin_event_tracker');

				update_option($option_name, $data);
				if (isset($wpdb) && !empty($wpdb->last_error)) {
					$error = true;
					$message = __('There was a problem while updating the option data', 'woo-dis-comments-and-ratings');
					$class = 'error inline';
					break;
				}

				//Send the activate events only when consent changes to yes, not on every save
				if ($option_name === 'wp_zamartz_admin_event_tracker' && $data === 'yes' && $consent_before_save !== 'yes') {
					zamartz_send_activation_events();
				}
			}

			echo wp_json_encode(
				array(
					'status' => !$error,
					'message' => '<p><strong>' . esc_html($message) . '</strong></p>',
					'class' => $class
				)
			);
			wp_die();
		}

		/**
		 * The address of the admin/zamartz folder this class file is in, ending in "/".
		 *
		 * Built with plugins_url( '', $file ), which maps a plugin folder that is a
		 * symbolic link back to its name under wp-content/plugins (WordPress records
		 * each active plugin's real path with wp_register_plugin_realpath()). Before
		 * 2.5.0 the address was built from the folder name in __FILE__, which PHP
		 * gives with links resolved, so a linked folder got the wrong address. For an
		 * ordinary folder the address is the same as before, character for character.
		 *
		 * @since    2.5.0
		 * @param    string    $class_file    This file's path (__FILE__).
		 * @return   string
		 */
		public static function get_admin_folder_url($class_file)
		{
			return plugins_url('', $class_file) . '/';
		}

		/**
		 * Add a plugin to the deactivation feedback list, from the data it gave the constructor.
		 *
		 * Every released plugin passes plugin_url['base_plugin_name'] (folder/file.php,
		 * the data-plugin of its row on the Plugins screen) and plugin_name (the name
		 * its events are sent under). A plugin without a basename is left out.
		 *
		 * @since    2.5.0
		 * @param    array    $plugin_data    The array the plugin gave the constructor.
		 */
		public static function add_deactivation_feedback_plugin($plugin_data)
		{
			$plugin_url = (isset($plugin_data['plugin_url']) && is_array($plugin_data['plugin_url'])) ? $plugin_data['plugin_url'] : array();
			$base_plugin_name = (isset($plugin_url['base_plugin_name']) && is_string($plugin_url['base_plugin_name'])) ? $plugin_url['base_plugin_name'] : '';
			/*
			 * The plugins that created the shared admin in this request, by basename, in the
			 * global $zamartz_deactivation_feedback_plugins (one list for every instance).
			 */
			global $zamartz_deactivation_feedback_plugins;
			if (!is_array($zamartz_deactivation_feedback_plugins)) {
				$zamartz_deactivation_feedback_plugins = array();
			}
			if ($base_plugin_name === '' || isset($zamartz_deactivation_feedback_plugins[$base_plugin_name])) {
				return;
			}
			$zamartz_deactivation_feedback_plugins[$base_plugin_name] = array(
				'plugin_name' => (isset($plugin_data['plugin_name']) && is_string($plugin_data['plugin_name']) && $plugin_data['plugin_name'] !== '') ? $plugin_data['plugin_name'] : dirname($base_plugin_name),
				'plugin_data' => $plugin_data,
			);
		}

		/**
		 * The plugins that get the shared deactivation feedback pop-up, by basename.
		 *
		 * The plugins that created the shared admin, then any other plugin that
		 * announced a copy in $zamartz_admin_version but stopped before creating it
		 * (a required plugin missing, for example). For those the basename is found
		 * from the announced path (the plugin folder above admin/zamartz) and the
		 * installed plugins: only an active plugin with exactly one plugin file in
		 * that folder is added, and its events are sent under its folder name.
		 * A plugin that gave the constructor 'deactivation_feedback' => false (an
		 * internal plugin), or, known only from its announced copy, put
		 * 'deactivation_feedback' => false in its $zamartz_admin_version entry,
		 * is left out. Then each one passes through the filter
		 * zamartz_admin_deactivation_feedback ( bool $show, string $plugin_basename,
		 * array $plugin_data ), $show being false for a plugin that opted out;
		 * false leaves that plugin out: no pop-up, so its Deactivate link works as
		 * core's own, and the Ajax handler refuses it.
		 *
		 * Worked out when asked (the footer, the Ajax request), not cached, so every
		 * plugin has loaded by then.
		 *
		 * @since    2.5.0
		 * @return   array    plugin basename => array( 'plugin_name' => …, 'plugin_data' => … )
		 */
		public static function get_deactivation_feedback_plugins()
		{
			global $zamartz_deactivation_feedback_plugins;
			$plugins = is_array($zamartz_deactivation_feedback_plugins) ? $zamartz_deactivation_feedback_plugins : array();

			$known_folders = array();
			foreach (array_keys($plugins) as $base_plugin_name) {
				$known_folders[dirname($base_plugin_name)] = true;
			}
			global $zamartz_admin_version;
			foreach ((array) $zamartz_admin_version as $option_prefix => $announced_copy) {
				if (!is_array($announced_copy) || !isset($announced_copy['path']) || !is_string($announced_copy['path'])) {
					continue;
				}
				$plugin_folder = self::get_plugin_folder_of_admin_path($announced_copy['path']);
				if ($plugin_folder === '' || isset($known_folders[$plugin_folder])) {
					continue;
				}
				$base_plugin_name = self::find_active_plugin_in_folder($plugin_folder);
				if ($base_plugin_name === '') {
					continue;
				}
				$known_folders[$plugin_folder] = true;
				$announced_plugin_data = array(
					'plugin_url' => array('base_plugin_name' => $base_plugin_name),
					'plugin_name' => $plugin_folder,
					'plugin_input_prefix' => (string) $option_prefix,
				);
				//Such a plugin opts out in its announcement instead: $zamartz_admin_version[<prefix>]['deactivation_feedback'] = false
				if (array_key_exists('deactivation_feedback', $announced_copy)) {
					$announced_plugin_data['deactivation_feedback'] = $announced_copy['deactivation_feedback'];
				}
				$plugins[$base_plugin_name] = array(
					'plugin_name' => $plugin_folder,
					'plugin_data' => $announced_plugin_data,
				);
			}

			foreach ($plugins as $base_plugin_name => $plugin) {
				//A plugin opts out in the data it gives the constructor: 'deactivation_feedback' => false (internal plugins)
				$show_feedback = !(isset($plugin['plugin_data']['deactivation_feedback']) && $plugin['plugin_data']['deactivation_feedback'] === false);
				if (!apply_filters('zamartz_admin_deactivation_feedback', $show_feedback, (string) $base_plugin_name, $plugin['plugin_data'])) {
					unset($plugins[$base_plugin_name]);
				}
			}
			return $plugins;
		}

		/**
		 * The plugin folder name of an announced shared admin path (…/<folder>/admin/zamartz/<file>), or ''.
		 *
		 * plugin_basename() maps a linked folder back to its name under wp-content/plugins.
		 *
		 * @since    2.5.0
		 * @param    string    $admin_class_path
		 * @return   string
		 */
		private static function get_plugin_folder_of_admin_path($admin_class_path)
		{
			$relative_path = plugin_basename($admin_class_path);
			$path_parts = explode('/', $relative_path);
			if (count($path_parts) !== 4 || $path_parts[1] !== 'admin' || $path_parts[2] !== 'zamartz') {
				return '';
			}
			return $path_parts[0];
		}

		/**
		 * The basename of the one active plugin in a plugin folder, or '' when there is none or more than one.
		 *
		 * @since    2.5.0
		 * @param    string    $plugin_folder
		 * @return   string
		 */
		private static function find_active_plugin_in_folder($plugin_folder)
		{
			if (!function_exists('get_plugins') || !function_exists('is_plugin_active')) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugin_files = array_keys((array) get_plugins('/' . $plugin_folder));
			if (count($plugin_files) !== 1) {
				return '';
			}
			$base_plugin_name = $plugin_folder . '/' . $plugin_files[0];
			return is_plugin_active($base_plugin_name) ? $base_plugin_name : '';
		}

		/**
		 * Print the deactivation feedback pop-up, on the Plugins screens, for every plugin in the list.
		 *
		 * Hooked to admin_footer at priority 100. A plugin that hooks the trait's
		 * get_deactivation_plugin_modal() itself has printed its pop-up by then (at
		 * the default priority 10), and is skipped. The check is the record kept by
		 * zamartz_print_deactivation_modal(), so it holds whatever order the hooks
		 * were added in; a pop-up this method prints first makes a later call of the
		 * trait method for the same plugin print nothing.
		 *
		 * The markup is the trait's, with this class's Ajax action and the plugin's
		 * basename, which the script sends with the answer.
		 *
		 * @since    2.5.0
		 */
		public function print_deactivation_feedback_modals()
		{
			$screen_id = $this->get_current_screen_id();
			if ($screen_id !== 'plugins' && $screen_id !== 'plugins-network') {
				return;
			}
			foreach (array_keys(self::get_deactivation_feedback_plugins()) as $base_plugin_name) {
				if (zamartz_has_deactivation_modal_been_printed((string) $base_plugin_name)) {
					continue;
				}
				zamartz_print_deactivation_modal((string) $base_plugin_name, self::DEACTIVATION_FEEDBACK_ACTION);
			}
		}

		/**
		 * The Ajax handler of the shared deactivation feedback pop-up.
		 *
		 * The same checks and answers as the trait's zamartz_deactitvate_plugin():
		 * the nonce "zamartz-deactivate-plugin", the ZAMARTZ capability and the right
		 * to deactivate plugins (the network ones from the network screen). The plugin
		 * ("plugin", its basename) must be one in get_deactivation_feedback_plugins();
		 * any other is refused, and nothing is deactivated. The reason goes only
		 * through send_zamartz_tracker_request(), which sends nothing unless the site
		 * agreed to share events; "plugin_other" sends nothing. After the checks the
		 * plugin is deactivated whatever happens to that request.
		 *
		 * @since    2.5.0
		 */
		public function zamartz_deactivation_feedback_ajax()
		{
			$is_network_admin = zamartz_is_network_admin_request();
			$deactivate_capability = $is_network_admin ? 'manage_network_plugins' : 'deactivate_plugins';
			$refusal_reason = get_zamartz_admin_request_refusal(get_zamartz_posted_value('zamartz_nonce'), 'zamartz-deactivate-plugin', $is_network_admin, array($deactivate_capability));
			if ($refusal_reason !== '') {
				echo wp_json_encode(array('status' => false, 'message' => get_zamartz_admin_refusal_message($refusal_reason)));
				wp_die();
			}

			$base_plugin_name = get_zamartz_posted_value('plugin');
			$plugins = self::get_deactivation_feedback_plugins();
			if ($base_plugin_name === '' || !isset($plugins[$base_plugin_name])) {
				echo wp_json_encode(array('status' => false, 'message' => __('That plugin cannot be deactivated from here.', 'woo-dis-comments-and-ratings')));
				wp_die();
			}

			$option_label = sanitize_text_field(get_zamartz_posted_value('option_selected'));
			$option_value = sanitize_text_field(get_zamartz_posted_value('option_value'));
			if ('plugin_other' != $option_label) {
				$remote_request = send_zamartz_tracker_request(
					array(
						'ec' => $plugins[$base_plugin_name]['plugin_name'],
						'ea' => 'deactivate',
						'el' => $option_label . '+' . $option_value,
					)
				);

				//The request does not wait for an answer, so "sent" is the most that can be known
				if (!is_wp_error($remote_request)) {
					echo wp_json_encode(array('status' => true, 'message' => __('Thank you for your feedback!', 'woo-dis-comments-and-ratings')));
				} else {
					echo wp_json_encode(array('status' => false, 'message' => __('Feedback could not be submitted. Plugin deactivated.', 'woo-dis-comments-and-ratings')));
				}
			} else {
				echo wp_json_encode(array('status' => true, 'message' => __('Thank you for using our plugin!', 'woo-dis-comments-and-ratings')));
			}

			deactivate_plugins($base_plugin_name, false, $is_network_admin);
			wp_die();
		}

		/**
		 * Whether the event sharing notice belongs on this screen for this user.
		 *
		 * Only to users with the ZAMARTZ capability, only on the ZAMARTZ screens
		 * and the Plugins screen, only while the site has not answered, and not
		 * to a user who closed it.
		 *
		 * @since    2.3.1
		 * @param    string    $screen_id    The current screen id.
		 * @return   bool
		 */
		public function should_show_event_tracker_notice($screen_id)
		{
			if (get_option('wp_zamartz_admin_event_tracker') !== false) {
				return false;
			}
			if (!current_user_can(get_zamartz_admin_capability(is_network_admin()))) {
				return false;
			}
			$screen_id = (string) $screen_id;
			if (strpos($screen_id, 'zamartz') === false && !in_array($screen_id, array('plugins', 'plugins-network'), true)) {
				return false;
			}
			return get_user_meta(get_current_user_id(), self::EVENT_TRACKER_NOTICE_DISMISSED_META_KEY, true) !== 'yes';
		}

		/**
		 * Add admin event tracker notice
		 */
		public function get_event_tracker_notice_html()
		{
			$screen = function_exists('get_current_screen') ? get_current_screen() : null;
			$screen_id = ($screen && isset($screen->id)) ? $screen->id : '';
			if (!$this->should_show_event_tracker_notice($screen_id)) {
				return;
			}
			//Text, the two buttons, then the dismiss control, each in its own space (laid out with flex in the stylesheet).
			echo '<div class="notice notice-warning zamartz-admin-tracker-notice">
					<div class="zamartz-admin-tracker-notice-text">
						<strong>' . esc_html__('Share anonymous events for ZAMARTZ plugins.', 'woo-dis-comments-and-ratings') . ' <a href="' . esc_url('https://zamartz.com/privacy-policy/') . '">https://zamartz.com/privacy-policy/</a> ' . esc_html__('WordPress does not give us meaningful info so please help.', 'woo-dis-comments-and-ratings') . '</strong>
					</div>
					<div class="zamartz-admin-tracker-notice-buttons">
						<button data-type="accept" type="button" class="button button-primary button-large zamartz-event-tracker-button">
							' . esc_html__('Yes Share Anonymously', 'woo-dis-comments-and-ratings') . '
						</button>
						<button data-type="reject" type="button" class="button button-secondary button-large zamartz-event-tracker-button">
							' . esc_html__('No Thanks', 'woo-dis-comments-and-ratings') . '
						</button>
					</div>
					<button type="button" class="notice-dismiss zamartz-admin-tracker-notice-dismiss">
						<span class="screen-reader-text">' . esc_html__('Dismiss this notice.', 'woo-dis-comments-and-ratings') . '</span>
					</button>
				</div>';
		}

		/**
		 * Set the value for the admin tracker share anonmously notice
		 *
		 * btn_type "accept" saves yes and sends the activate events, "reject"
		 * saves no, "dismiss" (the notice's close button) hides the notice for
		 * this user only and leaves the site's answer unset.
		 */
		public function wp_zamartz_admin_event_tracker_ajax()
		{
			if (!zamartz_is_admin_request_allowed(get_zamartz_posted_value('zamartz_nonce'), 'zamartz-event-tracker', zamartz_is_network_admin_request())) {
				echo wp_json_encode(array('success' => false));
				wp_die();
			}
			$btn_type = sanitize_key(get_zamartz_posted_value('btn_type'));
			if ($btn_type === 'accept') {
				update_option('wp_zamartz_admin_event_tracker', 'yes');
				zamartz_send_activation_events();
			} elseif ($btn_type === 'reject') {
				update_option('wp_zamartz_admin_event_tracker', 'no');
			} elseif ($btn_type === 'dismiss') {
				update_user_meta(get_current_user_id(), self::EVENT_TRACKER_NOTICE_DISMISSED_META_KEY, 'yes');
			} else {
				echo wp_json_encode(array('success' => false));
				wp_die();
			}
			echo wp_json_encode(array('success' => true));
			wp_die();
		}

		/**
		 * Record a click on the dashboard's "Review Now" link (the Review event).
		 *
		 * The same checks and event as the trait's zamartz_review_now_ajax(): the nonce
		 * "zamartz-review-now" and the ZAMARTZ capability; the event goes only through
		 * send_zamartz_tracker_request(), which sends nothing unless the site agreed to
		 * share events. The link itself never waits for this answer (since 2.5.1).
		 *
		 * @since 2.5.1
		 */
		public function zamartz_review_now_ajax()
		{
			$refusal_reason = get_zamartz_admin_request_refusal(get_zamartz_posted_value('zamartz_nonce'), 'zamartz-review-now', zamartz_is_network_admin_request());
			if ($refusal_reason !== '') {
				echo wp_json_encode(array('status' => false, 'message' => get_zamartz_admin_refusal_message($refusal_reason)));
				wp_die();
			}
			send_zamartz_tracker_request(
				array(
					'ec' => sanitize_text_field(get_zamartz_posted_value('current_screen')),
					'ea' => 'Review',
					'el' => sanitize_text_field(get_zamartz_posted_value('current_status')),
				)
			);
			echo wp_json_encode(array('status' => true, 'message' => __('Thank you!', 'woo-dis-comments-and-ratings')));
			wp_die();
		}

		/**
		 * Remember that this user closed one box on the ZAMARTZ dashboard.
		 *
		 * Needs the ZAMARTZ capability and the nonce "zamartz-dismiss-dashboard-box".
		 * The box key must be one of get_zamartz_dashboard_box_keys(); anything else
		 * is refused and nothing is saved. Saved per user, in the user meta
		 * zamartz_dismissed_dashboard_boxes.
		 *
		 * @since    2.4.0
		 */
		public function zamartz_dismiss_dashboard_box_ajax()
		{
			$refusal_reason = get_zamartz_admin_request_refusal(get_zamartz_posted_value('zamartz_nonce'), 'zamartz-dismiss-dashboard-box', zamartz_is_network_admin_request());
			if ($refusal_reason !== '') {
				echo wp_json_encode(array('success' => false, 'message' => get_zamartz_admin_refusal_message($refusal_reason)));
				wp_die();
			}
			if (!zamartz_dismiss_dashboard_box(sanitize_key(get_zamartz_posted_value('box_key')))) {
				echo wp_json_encode(array('success' => false, 'message' => __('That box cannot be closed.', 'woo-dis-comments-and-ratings')));
				wp_die();
			}
			echo wp_json_encode(array('success' => true));
			wp_die();
		}

		/**
		 * The id of the admin screen being drawn, for deciding which files to load.
		 *
		 * @since    2.3.1
		 * @return   string
		 */
		private function get_current_screen_id()
		{
			if (function_exists('current_filter') && current_filter() === 'customize_controls_enqueue_scripts') {
				return 'customize';
			}
			$screen = function_exists('get_current_screen') ? get_current_screen() : null;
			return ($screen && isset($screen->id)) ? (string) $screen->id : '';
		}

		/**
		 * A file's version for its address: the admin version plus the file's
		 * modified time and size, so the address changes whenever the file does
		 * (WP Engine tells browsers to keep scripts and styles for a year).
		 *
		 * @since    2.3.1
		 * @param    string    $relative_path    Path inside the assets folder, such as "js/zamartz-common.js".
		 * @return   string
		 */
		private function get_asset_version($relative_path)
		{
			$file_path = $this->zamartz_path . '/assets/' . $relative_path;
			if (!is_readable($file_path)) {
				return WP_ZAMARTZ_ADMIN_VERSION;
			}
			return WP_ZAMARTZ_ADMIN_VERSION . '-' . filemtime($file_path) . '-' . filesize($file_path);
		}

		/**
		 * Register the JavaScript for the admin area.
		 *
		 * The scripts are registered on every admin screen, so a released plugin
		 * whose own script lists "zamartz-admin-js" as a dependency still gets it.
		 * They are enqueued only where zamartz_should_admin_load_assets() says.
		 *
		 * @since    1.0.0
		 */
		public function zamartz_enqueue_scripts()
		{
			$zamartz_dir = $this->zamartz_url . 'assets';
			if (!wp_script_is('zamartz-admin-js', 'registered')) {
				wp_register_script(
					'zamartz-jquery-tiptip',
					$zamartz_dir . '/js/zamartz-tipTip.min.js',
					array('jquery'),
					$this->get_asset_version('js/zamartz-tipTip.min.js'),
					true
				);
				//select2 is added later, only when something (WooCommerce) provides it
				wp_register_script(
					'zamartz-admin-js',
					$zamartz_dir . '/js/zamartz-common.js',
					array('jquery', 'zamartz-jquery-tiptip'),
					$this->get_asset_version('js/zamartz-common.js'),
					true
				);
				wp_localize_script(
					'zamartz-admin-js',
					'zamartz_localized_object',
					array(
						'ajax_url' => admin_url('admin-ajax.php'),
						'is_network_admin' => is_network_admin(),
						'event_tracker_nonce' => wp_create_nonce('zamartz-event-tracker'),
						'review_nonce' => wp_create_nonce('zamartz-review-now'),
						'deactivate_nonce' => wp_create_nonce('zamartz-deactivate-plugin'),
						'dismiss_box_nonce' => wp_create_nonce('zamartz-dismiss-dashboard-box'),
						'box_closed_message' => __('Box closed.', 'woo-dis-comments-and-ratings'),
						'box_close_failed_message' => __('The box could not be closed. Please try again.', 'woo-dis-comments-and-ratings'),
						//License buttons and Status & Debug, when the request fails or its answer cannot be read (since 2.4.2)
						'request_failed_message' => __('The request could not be completed. Try again.', 'woo-dis-comments-and-ratings'),
						//The rule set delete guard (since 2.4.2; was typed into the script in English)
						'last_rule_set_message' => __('Error: One rule set must be active. If there are no rulesets deactivate section or set a rule that would not happen in normal use.', 'woo-dis-comments-and-ratings'),
					)
				);
			}
			if (zamartz_should_admin_load_assets($this->get_current_screen_id())) {
				wp_enqueue_script('zamartz-admin-js');
			}
		}

		/**
		 * Make the shared script load after select2 when WooCommerce (or anything
		 * else) has registered it, without making the script depend on it. With a
		 * hard dependency, WordPress dropped the whole script on sites without
		 * select2, including the deactivation pop-up on the Plugins screen.
		 *
		 * @since    2.3.1
		 */
		public function add_select2_dependency_when_available()
		{
			if (!wp_script_is('select2', 'registered')) {
				return;
			}
			$registered_script = wp_scripts()->query('zamartz-admin-js', 'registered');
			if ($registered_script && !in_array('select2', $registered_script->deps, true)) {
				$registered_script->deps[] = 'select2';
			}
		}

		/**
		 * Register the stylesheets for the admin area.
		 *
		 * @since    1.0.0
		 */
		public function zamartz_enqueue_styles()
		{
			$zamartz_dir = $this->zamartz_url . 'assets';
			wp_register_style(
				'zamartz-tiptip-css',
				$zamartz_dir . '/css/zamartz-tipTip.css',
				array(),
				$this->get_asset_version('css/zamartz-tipTip.css'),
				'all'
			);
			wp_register_style(
				'zamartz-admin-css',
				$zamartz_dir . '/css/zamartz-common.css',
				array(),
				$this->get_asset_version('css/zamartz-common.css'),
				'all'
			);
			if (zamartz_should_admin_load_assets($this->get_current_screen_id())) {
				wp_enqueue_style('zamartz-tiptip-css');
				wp_enqueue_style('zamartz-admin-css');
			}
		}
	}
}

/*
 * The name released plugins use. They call new Wp_Woo_Main_Zamartz_Admin( $plugin_data )
 * right after requiring this file, so the alias is made here, at once.
 */
if (class_exists('Zamartz_Shared_Admin', false) && !class_exists('Wp_Woo_Main_Zamartz_Admin', false)) {
	class_alias('Zamartz_Shared_Admin', 'Wp_Woo_Main_Zamartz_Admin');
}
