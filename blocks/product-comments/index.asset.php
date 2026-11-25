<?php
/**
 * The Product comments block's editor script: the WordPress scripts it uses, and its version.
 *
 * The script is plain JavaScript with no build step, so this file is written by
 * hand. The version is a hash of the script, so it changes whenever the script does.
 *
 * @package Wp_Woo_Dis_Comments_And_Ratings
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => substr( (string) md5_file( __DIR__ . '/index.js' ), 0, 20 ),
);
