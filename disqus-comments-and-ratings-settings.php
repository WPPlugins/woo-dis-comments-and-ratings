<?php 
//Fix Adding Disqus
function disqus_woodis_override_tabs($tabs){
    if ( has_filter( 'comments_template', 'dsq_comments_template' ) ){
        remove_filter( 'comments_template', 'dsq_comments_template' );
        add_filter('comments_template', 'dsq_comments_template',90);
    }elseif (is_product()){
      //removes current tab
        unset($tabs['reviews']);
        // Adds the new tab content
        $tabs['reviews'] = array(
            'title'     => __( 'Reviews', 'woocommerce' ),
            'priority'  => 50,
            'callback'  => 'woodis_new_product_tab_content'
        );
    }
    return $tabs;
}
// Block Disqus and use Reviews
function block_woodis_disqus() {
    if ( get_post_type() == 'product' )
      if ( has_filter( 'comments_template', 'dsq_comments_template' ) ){
        remove_filter('comments_template', 'dsq_comments_template');
      }else{

      }
}


// Add New Tab For Disqus
function woodis_new_product_tab( $tabs ) {
    // Adds the new tab
    $tabs['comments'] = array(
        'title'     => __( 'Comments', 'woocommerce' ),
        'priority'  => 50,
        'callback'  => 'woodis_new_product_tab_content'
    );
    return $tabs;
}
function woodis_new_product_tab_content() {
  // The new tab content
  if (get_option('disqus_active') === '0'){ return false; }else{
    $disqus_shortname = strtolower( get_option('disqus_forum_url') );
    wp_enqueue_script('disqus_embed','//'.$disqus_shortname.'.disqus.com/embed.js');
    echo '<div id="disqus_thread"></div>
    <script type="text/javascript">
        var disqus_config = function () {
        this.page.url = "'.get_permalink($post->ID).'";
        this.page.identifier = "'.$disqus_shortname.'-'.get_the_ID().'";
        this.page.title = "'.get_the_title($post->ID).'";
        };
        var disqus_shortname = "'.$disqus_shortname.'";
        var disqus_title = "'.get_the_title($post->ID).'";
        var disqus_url = "'.get_permalink($post->ID).'";
        var disqus_identifier = "'.$disqus_shortname.'-'.get_the_ID().'";
    </script>';
  }
}
//check if comments enabled on product

if (has_filter( 'comments_template')|| WP_Comment){
  //prevent normal disqus from enqueuing
  remove_action('wp_enqueue_scripts', 'enqueue_comment_embed');
  //Set For Show Disqus In Comments
  if(get_option( 'woocommerce_disqus_comments_and_ratings' ) == "show_disqus"){ 
    add_filter( 'woocommerce_product_tabs', 'disqus_woodis_override_tabs', 98);
  }
  //Set to Show Review In Comments
  if(get_option( 'woocommerce_disqus_comments_and_ratings' ) == "show_ratings"){
    remove_action('pre_comment_on_post', 'dsq_pre_comment_on_post');
    add_action( 'the_post' , 'block_woodis_disqus');
  }
  //Set to Show Reviews and Disqus in Comments Tab
  if(get_option( 'woocommerce_disqus_comments_and_ratings' ) == "show_both"){
    remove_action('pre_comment_on_post', 'dsq_pre_comment_on_post');
    add_action( 'the_post' , 'block_woodis_disqus');
    add_filter( 'woocommerce_product_tabs', 'woodis_new_product_tab' );
  };
}
?>