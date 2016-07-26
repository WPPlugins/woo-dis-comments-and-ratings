<?php /**
 * Plugin Name: WooCommerce Disqus Comments and Ratings
 * Plugin URI: https://zamartz.com/product/woocommerce-disqus-comments-and-ratings/
 * Description: Allows the user to choose if they want Disqus to override ratings with the disqus comments or disable disqus on product pages.
 * Version: 1.0.2
 * Author: ZAMARTZ
 * Author URI: https://zamartz.com/about
 * Developer: Zachary A. Martz
 * Developer URI: https://githib.com/zamartz
 * Text Domain: zamartz
 * Domain Path: /code
 * Copyright: © 2016 ZAMARTZ.
 **/
if ( ! defined( 'ABSPATH' ) ) { 
    exit; // Exit if accessed directly
}

// Add settings link on plugin page
function dcar_plugin_settings_link($links) { 
  $settings_link = '<a href="/wp-admin/admin.php?page=wc-settings&tab=products&section=disqus_comments_and_ratings">Settings</a>'; 
  array_unshift($links, $settings_link); 
  return $links; 
}
 
$woodis_plugin = plugin_basename(__FILE__); 
add_filter("plugin_action_links_$woodis_plugin", 'dcar_plugin_settings_link' );

/**
 * Check if WooCommerce is active
**/
if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
	if (get_option('disqus_active') === '0'){ return false; }else{
		//If Correct Section
		if (isset($_GET["section"]) && $_GET["section"] == 'disqus_comments_and_ratings' ){
			//Set status option
			if (!get_option("woocommerce_disqus_comments_and_ratings_status")){
			    add_option( "woocommerce_disqus_comments_and_ratings_status", $value, $deprecated); 
			}
			//API Settings
			include( 'disqus-comments-and-ratings-api.php' ); 	 
			
			//Add In API Buttons
			wp_register_script('disqus-comments-and-ratings-js', plugins_url('/disqus-comments-and-ratings-js.js', __FILE__), array( 'jquery' ));
			
			// Localize the script with new data
			$dcar_array = array(
				'active_status' => get_option("woocommerce_disqus_comments_and_ratings_status")
			);
			wp_localize_script( 'disqus-comments-and-ratings-js', 'dcar_array', $dcar_array );
			wp_enqueue_script('disqus-comments-and-ratings-js');
		}
		//Add Full Settings
		include( 'disqus-comments-and-ratings-admin-settings.php' ); 
		
		//Apply Settings   
		include( 'disqus-comments-and-ratings-settings.php' );  
	}//end if disqus active check
}//end if active plugin
?>