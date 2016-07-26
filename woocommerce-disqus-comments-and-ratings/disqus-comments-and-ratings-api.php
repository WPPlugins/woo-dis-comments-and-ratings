<?php
/**
*API Integrations
 **/
// All Functions
// Build Request URL
function build_woodis_request_url($woodis_plugin_domain,$woodis_request,$woodis_email,$the_woodis_license_key,$product_id,$platform,$woodis_instance,$woodis_software_version){
    if( $woodis_plugin_domain && $the_woodis_license_key){
    $woodis_requested_url = $woodis_plugin_domain;
    $woodis_requested_url .= "?wc-api=am-software-api";
    if($woodis_request){ $woodis_requested_url .= "&request=".$woodis_request;}
    if($woodis_email){$woodis_requested_url .= "&email=".$woodis_email;}
    if($the_woodis_license_key){$woodis_requested_url .= "&licence_key=".$the_woodis_license_key;}
    if($product_id){$woodis_requested_url .= "&product_id=".$product_id;}
    if($platform){$woodis_requested_url .= "&platform=".$platform;}
    if($woodis_instance){$woodis_requested_url .= "&instance=".$woodis_instance;}
    if($woodis_requested_url){$woodis_requested_url .= "&software_version=".$woodis_software_version;}
    return $woodis_requested_url;
     }else{ return "";};
}
// API Request Function
function Call_woodis_API($url)
{
    // Get cURL resource
    $curl = curl_init();
    // Set some options - we are passing in a useragent too here
    curl_setopt_array($curl, array(
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_URL => $url,
        CURLOPT_USERAGENT => 'Codular Sample cURL Request'
    ));
    // Send the request & save response to $resp
    $resp = curl_exec($curl);
    // Close request to clear up some resources
    curl_close($curl);
    
    return $resp;
}
// Get Version of Plugin
function plugin_get_woodis_version() {
    if ( ! function_exists( 'get_plugins' ) )
        require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
    $woodis_plugin_folder = get_plugins( '/' . plugin_basename( dirname( __FILE__ ) ) );
    $woodis_plugin_file = basename( ( __FILE__ ) );
    return $woodis_plugin_folder[$woodis_plugin_file]['Version'];
}
// Debug Message Format
function debug_admin_woodis_notice_error($woodis_message,$the_api_url) {
    printf( '<div class="notice notice-info is-dismissible"><p>'.$woodis_message->status_check.'</p></div>'); 
    printf( '<div class="notice notice-info is-dismissible"><p>'.$the_api_url.'</p></div>'); 
    printf( '<div class="notice notice-info is-dismissible"><p>'.json_encode($woodis_message).'</p></div>'); 
}
// Product Name to Call
$the_woodis_product_name = 'WooCommerce_Disqus_Comments_and_Ratings';
// Start Build Check Status URL
$the_status_api_url = build_woodis_request_url("https://zamartz.com/",
    "status",
    get_option('woocommerce_disqus_comments_and_ratings_email_label'),
    get_option('woocommerce_disqus_comments_and_ratings_api_label'),
    $the_woodis_product_name,
    $_SERVER['HTTP_HOST'],
    get_option('woocommerce_disqus_comments_and_ratings_password_label'),
    "");
// Start Build Activate URL
$the_woodis_activate_api_url = build_woodis_request_url(
    "https://zamartz.com/",
    "activation",
    get_option('woocommerce_disqus_comments_and_ratings_email_label'),
    get_option('woocommerce_disqus_comments_and_ratings_api_label'),
    $the_woodis_product_name,
    $_SERVER['HTTP_HOST'],
    get_option('woocommerce_disqus_comments_and_ratings_password_label'),
    plugin_get_woodis_version());
// Start Build Dectivate URL
$the_woodis_deactivate_api_url = build_woodis_request_url(
    "https://zamartz.com/",
    "deactivation",
    get_option('woocommerce_disqus_comments_and_ratings_email_label'),
    get_option('woocommerce_disqus_comments_and_ratings_api_label'),
    $the_woodis_product_name,
    $_SERVER['HTTP_HOST'],
    get_option('woocommerce_disqus_comments_and_ratings_password_label'),
    plugin_get_woodis_version());
//Only Try and Activate if settings are saved
if (get_option('woocommerce_disqus_comments_and_ratings_email_label') &&  get_option('woocommerce_disqus_comments_and_ratings_api_label') && get_option('woocommerce_disqus_comments_and_ratings_password_label')){
     if($_GET["dcarApiFunction"] == 'activate' ){
        $woodis_message=json_decode(Call_woodis_API($the_woodis_activate_api_url));
     }elseif($_GET["dcarApiFunction"] == 'deactivate' ){
        $woodis_message=json_decode(Call_woodis_API($the_woodis_deactivate_api_url));
        update_option( "woocommerce_disqus_comments_and_ratings", "");
     }elseif($_GET["dcarApiFunction"] == 'debug' ){
        $woodis_message=json_decode(Call_woodis_API($the_status_api_url));
        debug_admin_woodis_notice_error($woodis_message,$the_status_api_url);
     }
     $woodis_message=json_decode(Call_woodis_API($the_status_api_url));
     update_option( "woocommerce_disqus_comments_and_ratings_status", $woodis_message->status_check);
}else{
     update_option( "woocommerce_disqus_comments_and_ratings_status", 'inactive');
}
?>