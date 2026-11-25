<?php
/**
 * Draws the Product comments block on the site: the wrapper, the optional heading and the Disqus thread element.
 *
 * WordPress includes this file with $attributes, $content and $block set. The
 * free plugin's front object decides whether the thread belongs on this page
 * (see Woo_Disqus_Comments_Front::get_product_comments_block_html()); when it
 * does not, or the thread is already on the page, nothing is drawn.
 *
 * @link       https://zamartz.com
 * @since      4.1.0
 *
 * @package    Wp_Woo_Dis_Comments_And_Ratings
 */

defined( 'ABSPATH' ) || exit;

$comments_plugin = isset( $GLOBALS['wp_woo_dis_comments_and_ratings'] ) ? $GLOBALS['wp_woo_dis_comments_and_ratings'] : null;
if ( ! $comments_plugin instanceof Wp_Woo_Dis_Comments_And_Ratings || ! $comments_plugin->front instanceof Woo_Disqus_Comments_Front ) {
	return;
}

// Escaped inside: the heading with esc_html(), the wrapper by get_block_wrapper_attributes(), the thread is fixed markup.
echo $comments_plugin->front->get_product_comments_block_html( $attributes, isset( $block ) ? $block : null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
