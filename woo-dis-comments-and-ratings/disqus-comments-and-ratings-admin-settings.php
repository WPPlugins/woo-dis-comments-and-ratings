<?php
/**
 * Create the section beneath the products tab
 **/
add_filter( 'woocommerce_get_sections_products', 'disqus_comments_and_ratings_add_section' );
function disqus_comments_and_ratings_add_section( $sections ) {
    
    $sections['disqus_comments_and_ratings'] = __( 'Disqus Comments and Ratings', 'text-domain' );
    return $sections;
    
}

/**
 * Add settings to the specific section we created before
 */
add_filter( 'woocommerce_get_settings_products', 'disqus_comments_and_ratings_all_settings', 10, 2 );
function disqus_comments_and_ratings_all_settings( $settings, $current_section ) {
    /**
     * Check the current section is what we want
     **/
    if ( $current_section == 'disqus_comments_and_ratings' ) {
        $settings_slider = array();
        // Add Title to the Settings
        $settings_slider[] = array( 'name' => __( 'Disqus Comments and Ratings Settings', 'text-domain' ), 'type' => 'title', 'desc' => __( 'The following options are used to configure Disqus Comments and Ratings', 'text-domain' ), 'id' => 'disqus_comments_and_ratings' );
        // Add first checkbox option
        $settings_slider[] = array(
                    'title'    => __( 'API License Key', 'woocommerce' ),
                    'desc'     => __( 'Add API Key to Activate Disqus Comments or Ratings', 'woocommerce' ),
                    'id'       => 'woocommerce_disqus_comments_and_ratings_api_label',
                    'type'     => 'text',
                    'autoload' => false,
                    'desc_tip' => true
                );
        $settings_slider[] = array(
                    'title'    => __( 'API Password', 'woocommerce' ),
                    'desc'     => __( 'Create a Password to make access to your API Code Unique', 'woocommerce' ),
                    'id'       => 'woocommerce_disqus_comments_and_ratings_password_label',
                    'type'     => 'password',
                    'autoload' => false,
                    'desc_tip' => true
                );
        $settings_slider[] = array(
                    'title'    => __( 'Purchased Email', 'woocommerce' ),
                    'desc'     => __( 'The Email you registered with the Disqus Comments or Ratings API code Purchase', 'woocommerce' ),
                    'id'       => 'woocommerce_disqus_comments_and_ratings_email_label',
                    'type'     => 'text',
                    'autoload' => false,
                    'desc_tip' => true
                );
        // Add second text field option
        if (get_option("woocommerce_disqus_comments_and_ratings_status")=="active"){
            $settings_slider[] = array(
                        'name'    => __( 'Display Settings', 'woocommerce' ),
                        'desc'     => __( 'This controls if a product will show Disqus comments or Standard WooCommerce Ratings', 'woocommerce' ),
                        'id'       => 'woocommerce_disqus_comments_and_ratings',
                        'class'    => 'wc-disqus-radio',
                        'default'  => '',
                        'type'     => 'select',
                        'options'  => array(
                            ''           => __( 'theme Default', 'woocommerce' ),
                            'show_disqus' => __( 'Show Disqus Comments', 'woocommerce' ),
                            'show_ratings'  => __( 'Show Ratings', 'woocommerce' ),
                            'show_both'  => __( 'Show Ratings & Comments in Separate Tabs', 'woocommerce' ),
                        ),
                        'desc_tip' =>  true,
                    );
        }else{
            $settings_slider[] = array(
                        'name'    => __( 'Display Settings', 'woocommerce' ),
                        'desc'     => __( 'This controls if a product will show Disqus comments or Standard WooCommerce Ratings', 'woocommerce' ),
                        'id'       => 'woocommerce_disqus_comments_and_ratings',
                        'class'    => 'wc-disqus-radio',
                        'default'  => '',
                        'type'     => 'select',
                        'options'  => array(
                            ''           => __( 'theme Default', 'woocommerce' ),
                            'show_disqus' => __( 'Show Disqus Comments', 'woocommerce' ),
                            'show_ratings'  => __( 'Show Ratings', 'woocommerce' ),
                        ),
                        'desc_tip' =>  true,
                    );
        }
        
        $settings_slider[] = array( 'type' => 'sectionend', 'id' => 'disqus_comments_and_ratings' );
        return $settings_slider;
    
    /**
     * If not, return the standard settings
     **/
    } else {
        return $settings;
    }
}
?>