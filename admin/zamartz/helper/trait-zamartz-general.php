<?php

defined( 'ABSPATH' ) || exit;

/**
 * Common functionality utilized in multiple class files. 
 * 
 * Trait class added to reduce code redundancy. Methods defined here are utilized in various classes for
 * general requirements of the overall Zamartz admin area.
 * 
 * @since      1.0.0
 * @author     Zachary Martz <zam@zamartz.com>
 */
trait Zamartz_General
{
    /**
     * The unique display name of this plugin.
     *
     * @since    1.0.0
     * @access   public
     * @var      string    $plugin_display_name    The string used to store the display name of this plugin.
     */
    public $plugin_display_name;

    /**
     * The purchase URL of the current plugin on Zamartz marketplace
     *
     * @since    1.0.0
     * @access   public
     * @var      string    $zamartz_plugin_url    Stores the Zamartz marketplace plugin URL
     */
    public $zamartz_plugin_url;

    /**
     * The unique identifier for Zamartz admin to identify between different input fields.
     *
     * @since    1.0.0
     * @access   public
     * @var      string    $plugin_input_prefix    The string used to uniquely identify input fields in Zamartz admin.
     */
    public $plugin_input_prefix;

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   public
     * @var      string    $plugin_name    The ID of this plugin.
     */
    public $plugin_name;

    /**
     * The current version of the plugin.
     *
     * @since    1.0.0
     * @access   public
     * @var      string    $version    The current version of the plugin.
     */
    public $version;

    /**
     * Stores all path information of the current plugin.
     *
     * @since    1.0.0
     * @access   public
     * @var      array    $plugin_url    Plugin url data.
     */
    public $plugin_url;

    /**
     * The current plugin api version, paid vs free
     *
     * @since    1.0.0
     * @access   public
     * @var      string    $plugin_api_version    Stores if the plugin is paid or free.
     */
    public $plugin_api_version;

    /**
     * The current plugin api authorization, active or needs purchasing
     *
     * @since    1.0.0
     * @access   public
     * @var      string    $plugin_api_version    Stores the authorization of the plugin
     */
    public $plugin_api_authorization;

    /**
     * The list if input names that need to be ignored while saving. 
     * These settings are available only for paid version
     *
     * @since    1.0.0
     * @access   public
     * @var      array    $ignore_list    Stores ignored input name list
     */
    public $ignore_list;

    /**
     * Determins the boolean value of Zamartz admin dashboard free vs paid
     *
     * @since    1.0.0
     * @access   public
     * @var      boolean    $is_remove_ads    Stores boolean value of ads
     */
    public $is_remove_ads;

    /**
     * General settings for building PAID Add-Ons notice box
     *
     * Kept for plugins released before 2.4.0, which put it on their network
     * screens. The shared admin no longer uses it to fill empty tabs.
     */
    public function get_paid_addons_notice_box_settings()
    {
        return array(
            'type' => 'notice_box',
            'option_settings' => array(
                'title' => __('This section is only active for PAID Add-Ons', 'woo-dis-comments-and-ratings'),
                'type' => 'warning',
                'description' => __('Does it look like something is missing? Maybe, but we offer benefits to anyone who has a paid version of our Plugins / Extensions / Add-ons or Themes. This includes removing ads and activating advanced features.', 'woo-dis-comments-and-ratings'),
                'btn_text' => __('Buy Now', 'woo-dis-comments-and-ratings'),
                'btn_link' => 'https://zamartz.com/shop/'
            )
        );
    }

    /**
     * A plain notice for a tab or section with nothing to show yet.
     *
     * @since 2.4.0
     */
    public function get_empty_section_notice_box_settings()
    {
        return array(
            'type' => 'notice_box',
            'option_settings' => array(
                'title' => __('Nothing to set here yet', 'woo-dis-comments-and-ratings'),
                'type' => 'info',
                'description' => __('ZAMARTZ plugins add their settings to this tab when they are active.', 'woo-dis-comments-and-ratings'),
            )
        );
    }

    /**
     * General settings for building Zamartz Review notice box
     */
    public function get_zamartz_review_notice_box_settings()
    {

        if (is_network_admin()) {
            $current_screen = 'Dashboard-Network';
        } else {
            $current_screen = 'Dashboard-Site';
        }
        //A fixed key, never a translated word: it is sent as the event label
        if ($this->is_remove_ads === true) {
            $current_status = 'Paid';
        } else {
            $current_status = 'Free';
        }
        $stars = str_repeat('<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>', 5);
        return array(
            'type' => 'notice_box',
            'option_settings' => array(
                /* translators: %s: five star icons. */
                'title' => sprintf(__('If you like Zamartz leave us a %s review.', 'woo-dis-comments-and-ratings'), $stars),
                'type' => 'info',
                'description' => __('Thank you in advance! <br>This helps us improve our products and hopefully keep the prices low.', 'woo-dis-comments-and-ratings'),
                'btn_text' => __('Review Now', 'woo-dis-comments-and-ratings'),
                //A real link since 2.5.1, opened in a new tab; the script records the click on the side and never holds the link
                'btn_link' => function_exists('get_zamartz_review_address') ? get_zamartz_review_address() : 'https://profiles.wordpress.org/zamartz/#content-plugins',
                'btn_target' => '_blank',
                'btn_rel' => 'noopener noreferrer',
                'btn_class' => 'zamartz-review-now',
                'data-params' => array(
                    'current_screen' => $current_screen,
                    'current_status' => $current_status
                )
            )
        );
    }

    /**
     * Send google analytics event on "review now" button click
     */
    public function zamartz_review_now_ajax()
    {
        $refusal_reason = get_zamartz_admin_request_refusal(get_zamartz_posted_value('zamartz_nonce'), 'zamartz-review-now', zamartz_is_network_admin_request());
        if ($refusal_reason !== '') {
            echo wp_json_encode(array('status' => false, 'message' => get_zamartz_admin_refusal_message($refusal_reason)));
            wp_die();
        }

        $current_screen = sanitize_text_field(get_zamartz_posted_value('current_screen'));
        $current_status = sanitize_text_field(get_zamartz_posted_value('current_status'));

        //The sender checks the site's consent itself
        $event_data = array(
            'ec' => $current_screen,
            'ea' => 'Review',
            'el' => $current_status,
        );
        send_zamartz_tracker_request($event_data);

        echo wp_json_encode(array('status' => true, 'message' => __('Redirecting!', 'woo-dis-comments-and-ratings')));
        wp_die();
    }

    /**
     * Generate section slug by plugin name
     */
    public function get_plugin_section_slug()
    {
        return str_replace('-', '_', (string) $this->plugin_name);
    }

    /**
     * Sets the plugin data required in various class files
     * @param   object  Settings instance of the relevant plugin file
     */
    public function set_plugin_data($plugin_settings_instance)
    {
        foreach ($plugin_settings_instance as $parameter_name => $value) {
            if (property_exists($this, $parameter_name)) {
                $this->{$parameter_name} = $value;
            }
        }
    }

    /**
     * Sets the plugin API data for differentiation between plugin being free or paid
     *
     * Kept for plugins released before 2.4.0; it only reads their stored
     * license options and never contacts zamartz.com. Paid add-ons decide
     * this themselves.
     *
     * plugin_api_version is always the fixed key 'Free' or 'Paid', never a
     * translated word, because older plugins compare it
     * (`=== 'Free'`). Before 2.4.0 it was passed through __(), so a site in
     * another language lost its free/paid checks. The translated label is
     * shown with get_zamartz_plan_label().
     */
    public function set_plugin_api_data()
    {
        $is_plugin_paid = false;
        if (is_multisite()) {
            $domain_list = get_sites();
            foreach ($domain_list as $domain) {
                $blog_id = $domain->blog_id;
                $api_license_key = get_blog_option($blog_id, $this->plugin_input_prefix . 'api_license_key');
                $api_get_response = get_blog_option($blog_id, $this->plugin_input_prefix . 'api_get_response');
                //Check if current plugin is paid or free
                if (!empty($api_license_key) && !empty($api_get_response) && isset($api_get_response->activated) && $api_get_response->activated === true) {
                    $is_plugin_paid = true;
                    break;
                }
            }
        } else {
            $api_license_key = get_option($this->plugin_input_prefix . 'api_license_key');
            $api_get_response = get_option($this->plugin_input_prefix . 'api_get_response');
            //Check if current plugin is paid or free
            if (!empty($api_license_key) && !empty($api_get_response) && isset($api_get_response->activated) && $api_get_response->activated === true) {
                $is_plugin_paid = true;
            }
        }
        if ($is_plugin_paid === true) {
            $this->plugin_api_version = 'Paid';
            $this->plugin_api_authorization = __("Active", "woo-dis-comments-and-ratings");
            add_filter('zamartz_is_remove_ads', '__return_true');
        } else {
            $this->plugin_api_version = 'Free';
            $this->plugin_api_authorization = '<a href="' . esc_url((string) $this->zamartz_plugin_url) . '">[' . esc_html__("Buy full version", "woo-dis-comments-and-ratings") . ']</a>';
        }
    }

    /**
     * Sets the default information to display on the Zamartz admin and network setting tabs
     *
     * A tab with no sections shows one plain notice. Before 2.4.0 it showed a
     * "Buy Now" box and a review box that could not be closed.
     */
    public function set_default_page_settings()
    {
        $page_settings[] = array(
            'row_field_settings' => $this->get_empty_section_notice_box_settings(),
            'page_structure' => array(
                'desktop_span' => '75',
                'mobile_span' => '100',
            ),
        );
        return $page_settings;
    }

    /**
     * Render the page content for the Zamartz admin and network setting tabs
     * 
     * @param	array	$tab_list		    In-page sub menu navigation settings
     * @param	string	$current_tab		Current selected tab
     * @param	string	$current_section	Current selected section
     * @param	array	$settings	        Settings of the current page content
     */
    public function render_settings_page_content($tab_list, $current_tab, $current_section, $page_data)
    {
        $page_content = array();
        $page_structure = array();
        $page_content = '';
        $wrapper_class = '';
        $plugin_input_prefix = '';
        $i = 0;
        //Get page settings
        if (isset($page_data['settings']) && !empty($page_data['settings'])) {
            $settings_data = $page_data['settings'];
            if ($current_section == '' || !isset($settings_data[$current_section])) {
                $current_section = key($settings_data);
            }
            $settings = $settings_data[$current_section];

            //Get page information
            if (isset($page_data['information'][$current_section]) && !empty($page_data['information'][$current_section])) {
                $page_content =  $page_data['information'][$current_section];
                $wrapper_class = isset($page_content['wrapper_class']) && !empty($page_content['wrapper_class']) ? $page_content['wrapper_class'] : '';
                $plugin_input_prefix = isset($page_content['input_prefix']) && !empty($page_content['input_prefix']) ? $page_content['input_prefix'] : '';
            }
        } else {
            $settings = $this->set_default_page_settings();
        }
        //Run foreach based on page settings to generate relevant fields
        foreach ($settings as $page_settings) {
            $page_structure[$i] = isset($page_settings['page_structure']) ? $page_settings['page_structure'] : array();
            //Printed in place when the column is drawn (since 2.4.3), so every value is escaped where it is printed
            $page_structure[$i]['content'] = function () use ($page_settings) {
                if (!empty($page_settings['column_array']) && is_array($page_settings['column_array'])) {
                    foreach ($page_settings['column_array'] as $accordion_data) {
                        $accordion_settings = isset($accordion_data['accordion_settings']) ? $accordion_data['accordion_settings'] : array();
                        $table_section_array = isset($accordion_data['table_section_array']) ? $accordion_data['table_section_array'] : array();
                        $table_params = isset($accordion_data['table_params']) ? $accordion_data['table_params'] : array();
                        $this->generate_accordion_html($accordion_settings, $table_section_array, $table_params);
                    }
                } elseif (!empty($page_settings['row_field_settings']) && $page_settings['row_field_settings'] != '') {
                    $this->get_field_settings($page_settings['row_field_settings']);
                } else {
                    $accordion_settings = isset($page_settings['accordion_settings']) ? $page_settings['accordion_settings'] : array();
                    $table_section_array = isset($page_settings['table_section_array']) ? $page_settings['table_section_array'] : array();
                    $table_params = isset($page_settings['table_params']) ? $page_settings['table_params'] : array();
                    $this->generate_accordion_html($accordion_settings, $table_section_array, $table_params);
                }
            };
            $i++;
        }

        //Generate form
        echo '<form method="post" action="" enctype="multipart/form-data">';
        echo '<div class="wrap">';
        echo '<h2>' . esc_html__('Settings', 'woo-dis-comments-and-ratings') . '</h2>';
        $section_array = apply_filters("zamartz_settings_subnav", array());
        $this->get_navigation_html($tab_list, $current_tab, $section_array, $current_section);
        if (!empty($page_structure)) {
            //Older callers pass the class with or without its leading space
            $wrapper_class = trim((string) $wrapper_class);
            echo '<div class="zamartz-wrapper' . ($wrapper_class !== '' ? ' ' . esc_attr($wrapper_class) : '') . '" data-input_prefix="' . esc_attr($plugin_input_prefix) . '">';
            echo '<div id="zamartz-message" role="status" aria-live="polite"></div>';
            $this->generate_column_html($page_structure, $page_content);
            echo '</div><!-- /.zamartz-wrapper -->';
        }
        echo '</div><!--- /.wrap -->';
        echo '</form><!--- /.form -->';
    }

    /**
     * Render the second column page content for the Zamartz admin and network dashboard
     * 
     * @param   boolean $is_remove_ads      Stores true/false for removing/displaying ads
     * @param   array   $page_structure     Settings for displaying content on page
     * @param   array   $page_content       Title or description to display on page
     */
    public function render_dashboard_ad_column($is_remove_ads, $page_structure, $page_content = '')
    {
        //Printed in place when the column is drawn (since 2.4.3), so every value is escaped where it is printed
        $second_column = function () use ($is_remove_ads) {
            //Review notice box, until this user closes it
            if (!zamartz_is_dashboard_box_dismissed('review')) {
                $settings = $this->get_zamartz_review_notice_box_settings();
                $settings['option_settings']['dismiss_key'] = 'review';
                $settings['option_settings']['dismiss_label'] = __('Close the review request', 'woo-dis-comments-and-ratings');
                $this->get_field_settings($settings);
            }

            //News and offers from zamartz.com: only with the site's consent, or when this user asks for them
            if ($is_remove_ads !== true) {
                if (zamartz_is_outside_content_allowed()) {
                    $this->set_ads_feed_url();
                    $this->print_rss_feed();
                } else {
                    $this->get_field_settings($this->get_outside_content_prompt_settings());
                }

                //Paid addons notice box, until this user closes it
                if (!zamartz_is_dashboard_box_dismissed('paid_addons')) {
                    $settings = $this->get_paid_addons_notice_box_settings();
                    $settings['option_settings']['dismiss_key'] = 'paid_addons';
                    $settings['option_settings']['dismiss_label'] = __('Close the paid add-ons notice', 'woo-dis-comments-and-ratings');
                    $this->get_field_settings($settings);
                }
            }
        };

        //Define second column
        $page_structure[] = array(
            'desktop_span' => '50',
            'mobile_span' => '100',
            'content' => $second_column
        );

        if (!empty($page_structure)) {
            echo '<div class="zamartz-wrapper zamartz-dashboard">
			<div id="zamartz-message" role="status" aria-live="polite"></div>';
            $this->generate_column_html($page_structure, $page_content);
            echo '</div>';
        }
    }

    /**
     * The box shown in place of zamartz.com's news and offers until the site agrees to load them.
     *
     * Its button loads them for this page view only, after a nonce check.
     *
     * @since   2.4.0
     * @return  string
     */
    public function get_outside_content_prompt_html()
    {
        ob_start();
        $this->get_field_settings($this->get_outside_content_prompt_settings());
        return ob_get_clean();
    }

    /**
     * The settings of the box get_outside_content_prompt_html() draws, for get_field_settings().
     *
     * @since   2.4.3
     * @return  array
     */
    public function get_outside_content_prompt_settings()
    {
        $page_slug = is_network_admin() ? 'zamartz-network-admin' : 'zamartz-admin';
        $page_address = is_network_admin() ? network_admin_url('admin.php?page=' . $page_slug) : admin_url('admin.php?page=' . $page_slug);
        $load_address = $page_address . '&zamartz_load_outside_content=' . rawurlencode(wp_create_nonce('zamartz-load-outside-content'));
        $settings_address = is_network_admin() ? '' : admin_url('admin.php?page=zamartz-settings&tab=general');

        $description = esc_html__('News, offers and partner posts come from zamartz.com. They are not loaded until you allow it, so nothing is sent from this page.', 'woo-dis-comments-and-ratings');
        if ($settings_address !== '') {
            $description .= ' ' . sprintf(
                /* translators: %s: link to the General settings tab. */
                esc_html__('To always show them, turn on sharing under %s.', 'woo-dis-comments-and-ratings'),
                '<a href="' . esc_url($settings_address) . '">' . esc_html__('Settings, General', 'woo-dis-comments-and-ratings') . '</a>'
            );
        }

        return array(
                'type' => 'notice_box',
                'option_settings' => array(
                    'title' => __('ZAMARTZ news and offers', 'woo-dis-comments-and-ratings'),
                    'type' => 'info',
                    'description' => $description,
                    'btn_text' => __('Load them now', 'woo-dis-comments-and-ratings'),
                    'btn_link' => $load_address,
                    'btn_class' => 'zamartz-load-outside-content',
                )
        );
    }

    /**
     * Check if plugin is active for the current blog id
     * 
     * @param   string  $blog_id            The current domain id
     */
    public function is_plugin_active_zamartz($blog_id)
    {
        $plugin_to_test = (is_array($this->plugin_url) && isset($this->plugin_url['base_plugin_name'])) ? $this->plugin_url['base_plugin_name'] : '';
        if (is_multisite() && is_network_admin()) {
            $plugins = get_site_option('active_sitewide_plugins');
            $is_network_plugin_exists = isset($plugins[$plugin_to_test]);
            //Get active plugin list for current blog
            if (!$is_network_plugin_exists) {
                $active_plugins = get_blog_option($blog_id, 'active_plugins');
                return in_array($plugin_to_test, (array) $active_plugins);
            }
            return $is_network_plugin_exists;
        } elseif (is_multisite()) {
            $active_plugins = get_blog_option($blog_id, 'active_plugins');
            return in_array($plugin_to_test, (array) $active_plugins);
        } else {
            $active_plugins = get_option('active_plugins');
            return in_array($plugin_to_test, (array) $active_plugins);
        }
    }

    /**
     * Check if any of the domain has a paid plugin for network admin settings
     */
    public function is_any_site_plugin_paid_zamartz()
    {
        //If single site
        if (!is_multisite()) {
            $api_license_key = get_option($this->plugin_input_prefix . 'api_license_key');
            $api_get_response = get_option($this->plugin_input_prefix . 'api_get_response');
            if (!empty($api_license_key) && !empty($api_get_response) && isset($api_get_response->activated) && $api_get_response->activated === true) {
                return true;
            } else {
                return false;
            }
        }

        //Get current domain list
        $domain_list = get_sites();
        foreach ($domain_list as $domain) {
            $blog_id = $domain->blog_id;
            $api_license_key = get_blog_option($blog_id, $this->plugin_input_prefix . 'api_license_key');
            $api_get_response = get_blog_option($blog_id, $this->plugin_input_prefix . 'api_get_response');
            if (!empty($api_license_key) && !empty($api_get_response) && isset($api_get_response->activated) && $api_get_response->activated === true) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get list to populate section navigation link
     * 
     * @since    1.0.0
     */
    public function get_section_tab_settings($section_array)
    {
        $slug = $this->get_plugin_section_slug();
        //A plugin's name is not translated here: a variable cannot be a translatable string
        $section_array['addons'][$slug] = (string) $this->plugin_display_name;
        return $section_array;
    }

    /**
     * Set the accordion loop order variable based on GET input in url
     * 
     * @since   1.0.0
     */
    public function set_accordion_loop_order()
    {
        $accordion = get_zamartz_requested_value('accordion');
        switch ($accordion) {
            case 'license':
                $this->loop_order = array(
                    'zamartz_functionality_settings' => 2,
                    'zamartz_license_settings' => 1,
                    'zamartz_advanced_settings' => 3
                );
                break;
            case 'advanced':
                $this->loop_order = array(
                    'zamartz_functionality_settings' => 2,
                    'zamartz_license_settings' => 3,
                    'zamartz_advanced_settings' => 1
                );
                break;
            default:
                $this->loop_order = array(
                    'zamartz_functionality_settings' => 1,
                    'zamartz_license_settings' => 2,
                    'zamartz_advanced_settings' => 3
                );
                break;
        }
    }

    /**
     * Generates the sidebar for Add-on settings
     *
     * @since   1.0.0
     */
    public function get_sidebar_settings()
    {
        //Define type of accordion with relevant information
        $accordion_settings = array(
            'type' => 'save_footer',
            'accordion_class' => 'zamartz-accordion-sidebar',
            'form_section_data' => array(
                'toggle' => 'affix'
            ),
            'title' => (string) $this->plugin_display_name
        );

        //"Status & Debug" asks a license handler; only plugins with one (released before 2.4.0) show it
        $status_link = false;
        if (is_string($this->plugin_input_prefix) && $this->plugin_input_prefix !== '' && has_action('wp_ajax_' . $this->plugin_input_prefix . 'get_api_status_ajax')) {
            $status_link = array(
                'link' => 'javascript:void(0)',
                'title' => __("Status & Debug", "woo-dis-comments-and-ratings"),
                'id' => 'zamartz-status-debug',
                'is_spinner_dashicon' => true,
                'class' => ''
            );
        }

        //Define data to display inside the accordion
        $table_section_array =
            array(
                'row_data' => array(
                    array(
                        'data' => array(
                            __("Version", "woo-dis-comments-and-ratings"),
                            esc_html(get_zamartz_plan_label($this->plugin_api_version))
                        ),
                        'row_id' => 'zamartz-plugin-api-version',
                        'tabindex' => 0
                    ),
                    array(
                        'data' => array(
                            __("Authorization", "woo-dis-comments-and-ratings"),
                            $this->plugin_api_authorization
                        ),
                        'row_id' => 'zamartz-plugin-api-authorization',
                        'tabindex' => 0
                    ),
                ),
                'row_footer' => array(
                    'is_link' => $status_link,
                    'is_button' => array(
                        'name' => 'save',
                        'type' => 'submit',
                        'action' => $this->plugin_input_prefix . 'form_data_ajax',
                        'class' => 'button button-primary button-large',
                        'value' => __("Save changes", "woo-dis-comments-and-ratings"),
                    )
                ),
                //Return the field without printing it; printing it here put a stray copy before the form
                'nonce' => wp_nonce_field('zamartz-settings', 'zamartz_settings_nonce', true, false)
            );

        //Define page structure
        $page_structure = array(
            'desktop_span' => '25',
            'mobile_span' => '100',
        );

        return array(
            'accordion_settings' => $accordion_settings,
            'table_section_array' => $table_section_array,
            'page_structure' => $page_structure,
        );
    }

    /**
     * Generates the network admin sidebar for Add-on settings
     *
     * @since   1.0.0
     */
    public function get_network_admin_sidebar_settings()
    {
        $network_api_status_data = get_option($this->plugin_input_prefix . 'network_admin_api_status');

        if (!is_array($network_api_status_data)) {
            $total_activations = '-';
            $activations_remaining = '-';
            $count_updated = '-';
            $add_accordion_class = ' zamartz-get-api-data';
        } else {
            $total_activations = isset($network_api_status_data['total_activations']) ? $network_api_status_data['total_activations'] : '-';
            $activations_remaining = isset($network_api_status_data['activations_remaining']) ? $network_api_status_data['activations_remaining'] : '-';
            $count_updated = isset($network_api_status_data['count_updated']) ? $network_api_status_data['count_updated'] : '-';
            $add_accordion_class = '';
        }

        //Define type of accordion with relevant information
        $accordion_settings = array(
            'type' => 'save_footer',
            'accordion_class' => 'zamartz-accordion-sidebar' . $add_accordion_class,
            'form_section_data' => array(
                'toggle' => 'affix'
            ),
            'title' => (string) $this->plugin_display_name
        );
        //Define data to display inside the accordion

        $table_section_array =
            array(
                'row_data' => array(
                    array(
                        'data' => array(
                            __("API Keys Used:", "woo-dis-comments-and-ratings"),
                            esc_html($total_activations)
                        ),
                        'row_id' => 'zamartz-api-key-used',
                        'tabindex' => 0
                    ),
                    array(
                        'data' => array(
                            __("API Keys Available:", "woo-dis-comments-and-ratings"),
                            esc_html($activations_remaining)
                        ),
                        'row_id' => 'zamartz-api-key-available',
                        'tabindex' => 0
                    ),
                    array(
                        'data' => array(
                            __("API Key Count Updated:", "woo-dis-comments-and-ratings"),
                            '<span class="zamartz-text-red">' . esc_html($count_updated) . '</span>' .
                                '<span data-plugin_prefix="' . esc_attr($this->plugin_input_prefix) . '" tabindex="0" role="button" aria-label="' . esc_attr__('Refresh the count of API keys', 'woo-dis-comments-and-ratings') . '" id="zamartz-api-key-refresh" class="dashicons dashicons-update"></span>',
                        ),
                        'row_id' => 'zamartz-api-key-count-update',
                        'tabindex' => 0
                    ),
                ),
                'row_footer' => array(
                    'is_button' => array(
                        'name' => 'save',
                        'type' => 'submit',
                        'action' => $this->plugin_input_prefix . 'network_addon_form_data_ajax',
                        'class' => 'button button-primary button-large',
                        'value' => __("Save changes", "woo-dis-comments-and-ratings"),
                    )
                ),
                //Return the field without printing it; printing it here put a stray copy before the form
                'nonce' => wp_nonce_field('zamartz-settings', 'zamartz_settings_nonce', true, false)
            );

        //Define page structure
        $page_structure = array(
            'desktop_span' => '25',
            'mobile_span' => '100',
        );

        return array(
            'accordion_settings' => $accordion_settings,
            'table_section_array' => $table_section_array,
            'page_structure' => $page_structure,
        );
    }

    /**
     * Save the form data of settings page
     * 
     * Checks the capability and the nonce, then saves each submitted field
     * whose name starts with this plugin's prefix. Answers with the same JSON
     * as always (status, message, class), as text, because the shared script
     * reads it as JSON text.
     *
     * Since 2.4.1 it also leaves out, whatever is posted:
     * - fields drawn disabled or locked, when the plugin draws its section
     *   through the per-section hooks (zamartz_admin_plugin_settings_<section>
     *   or zamartz_admin_addon_settings_<section>, where <section> is
     *   get_plugin_section_slug()); see get_zamartz_declared_section_fields();
     * - a posted choice of a select that cannot be picked (the stored value is kept);
     * - whatever the filter zamartz_admin_section_savable_fields_<section>
     *   removes. It receives option name => field definition (an empty array
     *   when the field is not known), the section slug and this object.
     *
     * Since 2.5.0 it writes only what changed (see
     * get_zamartz_setting_value_to_write(); every value is still cleaned by
     * sanitize_zamartz_setting_value(), never a field's sanitize_callback):
     * - a field posted as it is stored (compared before any cleaning, see
     *   zamartz_is_posted_value_same_as_stored()) is not written, so an
     *   untouched save leaves every option byte for byte as it was (a field
     *   with nothing stored is written, as before);
     * - a declared one-choice select whose stored choice is not among its
     *   choices is drawn with that choice added, disabled, so nothing is
     *   posted for it until another choice is picked, which is saved (since
     *   2.5.2; 2.5.0 and 2.5.1 left it out whatever was posted); a
     *   multi-select keeps such members;
     * - in an array (rule set) option, the items posted as stored keep their
     *   stored bytes and only edited items are cleaned.
     * The answer is the same, including when nothing needed writing, except
     * that since 2.5.2 it names the fields the person changed that the save
     * left out (see get_zamartz_settings_saved_reply()).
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

        $option_prefix = is_string($this->plugin_input_prefix) ? $this->plugin_input_prefix : '';
        if ($option_prefix === '') {
            echo wp_json_encode(
                array(
                    'status' => false,
                    'message' => '<p><strong>' . esc_html__('These settings could not be saved: the plugin has no option prefix.', 'woo-dis-comments-and-ratings') . '</strong></p>',
                    'class' => 'error inline'
                )
            );
            wp_die();
        }

        global $wpdb;

        //What the section declares: its fields, and which are disabled or locked (whole, or in one ruleset)
        $section_slug = $this->get_plugin_section_slug();
        $known_fields = array();
        $blocked_names = array();
        $blocked_ruleset_keys = array();
        $declared_definitions = array();
        foreach (get_zamartz_declared_section_fields($section_slug) as $declared) {
            $field = $declared['field'];
            $field_name = isset($field['option_settings']['name']) && is_string($field['option_settings']['name']) ? $field['option_settings']['name'] : '';
            if ($field_name === '') {
                continue;
            }
            //Any definition of the name, for naming it in the reply (since 2.5.2)
            if (!isset($declared_definitions[$field_name]) || $declared['key'] === '') {
                $declared_definitions[$field_name] = $field;
            }
            if (zamartz_is_field_save_blocked($field)) {
                if ($declared['key'] === '') {
                    $blocked_names[$field_name] = true;
                } else {
                    $blocked_ruleset_keys[$field_name][] = $declared['key'];
                }
            } elseif ($declared['key'] === '') {
                $known_fields[$field_name] = $field;
            }
        }

        $savable_fields = array();
        $blocked_posted_names = array();
        foreach ($posted_fields as $key => $data) {
            $key = (string) $key;
            if (!zamartz_is_option_name_allowed($key, $option_prefix) || (!empty($this->ignore_list) && in_array($key, $this->ignore_list))) {
                continue;
            }
            if (isset($blocked_names[$key])) {
                $blocked_posted_names[] = $key;
                continue;
            }
            $savable_fields[$key] = isset($known_fields[$key]) ? $known_fields[$key] : array();
        }
        $unfiltered_names = array_keys($savable_fields);
        $savable_fields = apply_filters("zamartz_admin_section_savable_fields_{$section_slug}", $savable_fields, $section_slug, $this);
        $savable_fields = is_array($savable_fields) ? $savable_fields : array();

        //Since 2.5.0 only what changed is written, cleaned by sanitize_zamartz_setting_value() as before; it also has the reply's helpers (see zamartz-section-save-functions.php)
        if (!function_exists('zamartz_save_changed_settings')) {
            require_once __DIR__ . '/zamartz-section-save-functions.php';
        }

        /*
         * Fields the person changed that this save does not take, named in the reply (since 2.5.2): a disabled or
         * locked field posted, a name the savable-fields filter removed, a ruleset of a field disabled in that
         * ruleset, and (below) a disabled choice posted. Only a changed stored value counts.
         */
        $left_out_names = array();
        foreach (array_merge($blocked_posted_names, array_diff($unfiltered_names, array_map('strval', array_keys($savable_fields)))) as $key) {
            if (zamartz_is_posted_value_changed($posted_fields[$key], get_zamartz_stored_setting(get_zamartz_setting_option_name($key, $option_prefix)))) {
                $left_out_names[$key] = true;
            }
        }

        $error = false;
        $message = '';
        $class = 'error inline';
        $entries = array();
        foreach ($posted_fields as $key => $data) {
            $key = (string) $key;
            if (!array_key_exists($key, $savable_fields) || !zamartz_is_option_name_allowed($key, $option_prefix)) {
                continue;
            }
            $field = is_array($savable_fields[$key]) ? $savable_fields[$key] : array();

            //"<prefix>__remove__<name>" saves the option <name> (Shop Page Manager saves WooCommerce options this way)
            $option_name = get_zamartz_setting_option_name($key, $option_prefix);

            //A ruleset whose field is disabled in some rulesets keeps those rulesets' stored values
            if (isset($blocked_ruleset_keys[$key]) && is_array($data)) {
                $stored_value = get_option($option_name);
                foreach ($blocked_ruleset_keys[$key] as $ruleset_key) {
                    if (array_key_exists($ruleset_key, $data) && is_array($stored_value) && array_key_exists($ruleset_key, $stored_value) && !zamartz_is_posted_value_same_as_stored($data[$ruleset_key], $stored_value[$ruleset_key])) {
                        $left_out_names[$key] = true;
                    }
                    if (is_array($stored_value) && array_key_exists($ruleset_key, $stored_value)) {
                        $data[$ruleset_key] = $stored_value[$ruleset_key];
                    } else {
                        unset($data[$ruleset_key]);
                    }
                }
            }
            $entries[] = array(
                'option_name' => $option_name,
                'field' => $field,
                'value' => $data,
            );
        }

        $option_keys = array();
        foreach ($posted_fields as $key => $data) {
            $option_keys[get_zamartz_setting_option_name((string) $key, $option_prefix)] = (string) $key;
        }
        foreach (get_zamartz_settings_save_plan($entries) as $planned) {
            if (!empty($planned['is_disabled_choice_left_out']) && zamartz_is_posted_value_changed($planned['posted_value'], $planned['stored'])) {
                $left_out_names[isset($option_keys[$planned['option_name']]) ? $option_keys[$planned['option_name']] : $planned['option_name']] = true;
            }
            $to_write = get_zamartz_setting_value_to_write($planned, false);
            if (!$to_write['write']) {
                continue;
            }
            update_option($planned['option_name'], $to_write['value']);
            if (isset($wpdb) && !empty($wpdb->last_error)) {
                $error = true;
                $message = __('There was a problem while updating the option data', 'woo-dis-comments-and-ratings');
                $class = 'error inline';
                break;
            }
        }

        if ($error) {
            $reply = array(
                'status' => false,
                'message' => '<p><strong>' . esc_html($message) . '</strong></p>',
                'class' => $class
            );
        } else {
            $left_out_titles = array();
            foreach (array_keys($left_out_names) as $key) {
                $key = (string) $key;
                $definition = isset($declared_definitions[$key]) ? $declared_definitions[$key] : (isset($savable_fields[$key]) && is_array($savable_fields[$key]) ? $savable_fields[$key] : array());
                $left_out_titles[] = get_zamartz_field_title_for_reply($definition, $key);
            }
            $reply = get_zamartz_settings_saved_reply($left_out_titles);
        }
        echo wp_json_encode($reply);
        wp_die();
    }

    /**
     * Deactivate the current plugin
     *
     * Called from the deactivation pop-up on the Plugins screen. Needs the
     * ZAMARTZ capability, the right to deactivate plugins and a valid nonce.
     * The reason is sent to zamartz.com only if the site agreed to share
     * events (the sender checks). The plugin is deactivated whatever happens
     * to that request.
     */
    public function zamartz_deactitvate_plugin()
    {
        $is_network_admin = zamartz_is_network_admin_request();
        $deactivate_capability = $is_network_admin ? 'manage_network_plugins' : 'deactivate_plugins';
        $refusal_reason = get_zamartz_admin_request_refusal(get_zamartz_posted_value('zamartz_nonce'), 'zamartz-deactivate-plugin', $is_network_admin, array($deactivate_capability));
        if ($refusal_reason !== '') {
            echo wp_json_encode(array('status' => false, 'message' => get_zamartz_admin_refusal_message($refusal_reason)));
            wp_die();
        }

        $option_label = sanitize_text_field(get_zamartz_posted_value('option_selected'));
        $option_value = sanitize_text_field(get_zamartz_posted_value('option_value'));
        if ('plugin_other' != $option_label) {
            $event_data = array(
                'ec' => $this->plugin_name,
                'ea' => 'deactivate',
                'el' => $option_label . '+' . $option_value,
            );
            $remote_request = send_zamartz_tracker_request($event_data);

            //The request does not wait for an answer, so "sent" is the most that can be known
            if (!is_wp_error($remote_request)) {
                echo wp_json_encode(array('status' => true, 'message' => __('Thank you for your feedback!', 'woo-dis-comments-and-ratings')));
            } else {
                echo wp_json_encode(array('status' => false, 'message' => __('Feedback could not be submitted. Plugin deactivated.', 'woo-dis-comments-and-ratings')));
            }
        } else {
            echo wp_json_encode(array('status' => true, 'message' => __('Thank you for using our plugin!', 'woo-dis-comments-and-ratings')));
        }

        $base_plugin_name = (is_array($this->plugin_url) && isset($this->plugin_url['base_plugin_name'])) ? $this->plugin_url['base_plugin_name'] : '';
        if ($base_plugin_name !== '') {
            deactivate_plugins($base_plugin_name, false, $is_network_admin);
        }
        wp_die();
    }

    /**
     * Set active site list for add-on activated on the respective domain for the current plugin
     */
    public function set_active_addons_site_list($site_list)
    {
        $domain_list = get_sites();

        foreach ($domain_list as $domain) {
            $domain_url = $domain->domain . $domain->path;
            $blog_id = $domain->blog_id;
            $blog_details = get_blog_details(array('blog_id' => $blog_id));

            //Add logic to test for plugin active state for the respective blog
            if (isset($site_list[$domain_url]) || !is_object($blog_details) || !empty($blog_details->deleted) || !$this->is_plugin_active_zamartz($blog_id)) {
                continue;
            }
            $site_list[$domain_url] = $domain;
        }
        return $site_list;
    }

    /**
     * Get plugin core file information
     */
    public function get_plugin_info()
    {
        if (is_admin() && is_array($this->plugin_url) && isset($this->plugin_url['base_plugin_path'], $this->plugin_url['base_plugin_name'])) {
            if (!function_exists('get_plugin_data')) {
                require_once(ABSPATH . 'wp-admin/includes/plugin.php');
            }
            $plugin_parent_path = dirname($this->plugin_url['base_plugin_path']);
            $plugin_absolute_path = $plugin_parent_path . '/' . $this->plugin_url['base_plugin_name'];
            $plugin_data = get_plugin_data($plugin_absolute_path);
            return $plugin_data;
        }
        return false;
    }
}
