<?php
// If uninstall is not called from WordPress, exit
if ( !defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit();
}
 
$arr = array("woocommerce_disqus_comments_and_ratings_api_label","woocommerce_disqus_comments_and_ratings_password_label", "woocommerce_disqus_comments_and_ratings_email_label", "woocommerce_disqus_comments_and_ratings","woocommerce_disqus_comments_and_ratings_status");

if (!is_multisite()){
	//cycle through options
	foreach ($arr as &$value) {
	   delete_site_option( $value );
	}
}else{
	// get database of multisites
	global $wpdb;
	// get blog id list
	$blog_ids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
	// store original id list
	$original_blog_id = get_current_blog_id();
	// cycle through blog ids
	foreach ( $blog_ids as $blog_id ) 
	{
		switch_to_blog( $blog_id );
		//cycle through options
		foreach ($arr as &$value) {
			delete_option( $value );
		}    
	}
	// Set Back to Current Blog
	restore_current_blog($original_blog_id );
}
?>