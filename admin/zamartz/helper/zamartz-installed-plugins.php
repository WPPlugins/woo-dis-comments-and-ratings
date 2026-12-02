<?php
/**
 * What is installed, answered from what is on disk: this copy, other copies, the add-on, the free plugin.
 *
 * For uninstall.php and the other-copy safeguards of every Zamartz plugin and add-on (fault classes 4, 5 and
 * 11, and rule 6 of the contract between a free plugin and its paid add-on). It answers:
 *
 * - which plugin file is "this copy", named from the file being run (zamartz_get_this_plugin_file());
 * - which copies of a plugin are installed, with their version, by main file name or Text Domain, in any folder
 *   (zamartz_get_installed_plugin_copies()), and the two common questions built on it: "is another copy of this
 *   plugin installed" (zamartz_is_another_copy_installed()) and "is the add-on installed"
 *   (zamartz_is_add_on_installed());
 * - whether any of those copies is active on the site in use or network-active
 *   (zamartz_is_plugin_active_on_this_site());
 * - and runs a callback on every site of a network, a page of sites at a time (zamartz_run_for_each_site()).
 *
 * The plugin list is read afresh on every call: WordPress keeps get_plugins() for the request and does not clear
 * it when a plugin's files are deleted, so when one request deletes two copies (WP-CLI, a bulk Delete) the second
 * would still see the first. Each call clears that list first and counts a plugin only while its main file is
 * still on disk. Nothing is kept in a static or between calls.
 *
 * This file stands alone: it uses only WordPress core functions and nothing else of the shared ZAMARTZ admin, so
 * uninstall.php (where the shared admin is not loaded) and a paid add-on (which ships its own copy, for when the
 * free plugin is absent) can include it directly.
 *
 * Several plugins may each include their own copy of this file. The first copy loaded declares the functions and
 * the others are skipped, whichever is newest. So a function here never changes what it does or what it takes:
 * a changed behaviour gets a new function name, and new options are added to an arguments array only when an
 * older copy ignoring them gives the same answer as before.
 *
 * @package Zamartz_WordPress_Admin
 * @since   2.5.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'zamartz_get_this_plugin_file' ) ) {
	/**
	 * The plugin file of the copy a file belongs to, as WordPress names it (folder/main-file.php).
	 *
	 * Pass __FILE__ of uninstall.php or of the main file (or any other file of the plugin). The folder is taken
	 * from plugin_basename(), which gives the folder's own name in the plugins folder even when that folder is a
	 * symlink: WordPress registers a symlinked plugin's real path when it loads the plugin, and again just before
	 * it includes uninstall.php. Never from basename( __DIR__ ), which PHP resolves to the folder the symlink
	 * points to, and never from WP_UNINSTALL_PLUGIN, which WordPress defines once a request, so the second of two
	 * copies uninstalled in one request would still see the first copy's name. Worked out on every call.
	 *
	 * @since 2.5.0
	 *
	 * @param string $file           A file of the plugin, usually __FILE__ of the caller.
	 * @param string $main_file_name The plugin's main file name, such as wp-dis-comments-and-ratings-woo.php.
	 * @return string Folder and main file, such as my-copy/wp-dis-comments-and-ratings-woo.php, or the main file
	 *                name alone for a plugin that sits in the plugins folder itself.
	 */
	function zamartz_get_this_plugin_file( $file, $main_file_name ) {
		$plugin_basename = (string) plugin_basename( (string) $file );
		$first_slash     = strpos( $plugin_basename, '/' );

		// The first part of the plugin's name is its folder, whichever file of the plugin was passed.
		if ( false === $first_slash || 0 === $first_slash ) {
			return (string) $main_file_name;
		}
		return substr( $plugin_basename, 0, $first_slash ) . '/' . $main_file_name;
	}
}

if ( ! function_exists( 'zamartz_get_installed_plugin_copies' ) ) {
	/**
	 * The installed copies of a plugin, active or not, read from disk: plugin file => its Version header.
	 *
	 * A copy is a plugin in a folder of its own whose main file has the given name, or (when a text domain is
	 * given) whose Text Domain header has the given value, in any folder: the WordPress.org folder, a zamartz.com
	 * zip's folder, a site's own renamed copy. The plugin list is read afresh (the request's list is cleared
	 * first) and a plugin counts only while its main file is still on disk, so a copy deleted earlier in this
	 * request is not counted.
	 *
	 * Reading the list reads every installed plugin's header. On a network, read it once, before going through
	 * the sites, not once per site.
	 *
	 * @since 2.5.0
	 *
	 * @param array $arguments {
	 *     What to look for. Unknown keys are ignored.
	 *
	 *     @type string $main_file_name     The main file name, such as wp-shop-page-manager-woo.php. Required
	 *                                      unless a text domain is given.
	 *     @type string $text_domain        A Text Domain header value that also marks a copy. Optional.
	 *     @type string $except_plugin_file A plugin file to leave out, such as this copy. Optional.
	 *     @type string $version_below      Only copies whose version is lower than this. A copy with no
	 *                                      readable version is left out. Optional.
	 *     @type string $version_at_least   Only copies whose version is this or higher. A copy with no readable
	 *                                      version is left out. Optional.
	 * }
	 * @return array Plugin file as WordPress names it (folder/file.php) => its version ('' when it has none).
	 */
	function zamartz_get_installed_plugin_copies( $arguments ) {
		$arguments = is_array( $arguments ) ? $arguments : array();
		$settings  = array();
		foreach ( array( 'main_file_name', 'text_domain', 'except_plugin_file', 'version_below', 'version_at_least' ) as $setting_name ) {
			$settings[ $setting_name ] = isset( $arguments[ $setting_name ] ) && is_scalar( $arguments[ $setting_name ] ) ? trim( (string) $arguments[ $setting_name ] ) : '';
		}
		if ( '' === $settings['main_file_name'] && '' === $settings['text_domain'] ) {
			return array();
		}

		if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'wp_clean_plugins_cache' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		// get_plugins() keeps the list it read earlier in this request, and deleting a plugin's files does not clear it.
		wp_clean_plugins_cache( false );

		$copies = array();
		foreach ( (array) get_plugins() as $plugin_file => $headers ) {
			$plugin_file = (string) $plugin_file;
			$headers     = is_array( $headers ) ? $headers : array();

			// A plugin file in the plugins folder itself is not a copy of a plugin that has a folder.
			if ( '.' === dirname( $plugin_file ) || $settings['except_plugin_file'] === $plugin_file ) {
				continue;
			}

			$text_domain   = isset( $headers['TextDomain'] ) && is_string( $headers['TextDomain'] ) ? trim( $headers['TextDomain'] ) : '';
			$has_main_file = '' !== $settings['main_file_name'] && basename( $plugin_file ) === $settings['main_file_name'];
			$has_domain    = '' !== $settings['text_domain'] && $text_domain === $settings['text_domain'];
			if ( ! $has_main_file && ! $has_domain ) {
				continue;
			}

			// The list can name a copy whose files were deleted earlier in this request: it is not installed.
			if ( ! file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
				continue;
			}

			$version = isset( $headers['Version'] ) && is_scalar( $headers['Version'] ) ? trim( (string) $headers['Version'] ) : '';
			if ( '' !== $settings['version_below'] && ( '' === $version || ! version_compare( $version, $settings['version_below'], '<' ) ) ) {
				continue;
			}
			if ( '' !== $settings['version_at_least'] && ( '' === $version || ! version_compare( $version, $settings['version_at_least'], '>=' ) ) ) {
				continue;
			}

			$copies[ $plugin_file ] = $version;
		}
		return $copies;
	}
}

if ( ! function_exists( 'zamartz_is_another_copy_installed' ) ) {
	/**
	 * Whether another copy of this plugin is installed, active or not, its main file still on disk.
	 *
	 * "This copy" is worked out from the file passed (see zamartz_get_this_plugin_file()); every other folder with
	 * the same main file name (or the same Text Domain, when one is given) is another copy, of any version.
	 *
	 * @since 2.5.0
	 *
	 * @param array $arguments {
	 *     @type string $this_file        A file of this copy, usually __FILE__ of uninstall.php. Required.
	 *     @type string $main_file_name   This plugin's main file name. Required.
	 *     @type string $text_domain      This plugin's Text Domain, to also find copies whose main file was
	 *                                    renamed. Optional.
	 *     @type string $version_at_least Count only copies at this version or later. Optional.
	 * }
	 * @return bool
	 */
	function zamartz_is_another_copy_installed( $arguments ) {
		$arguments      = is_array( $arguments ) ? $arguments : array();
		$this_file      = isset( $arguments['this_file'] ) && is_string( $arguments['this_file'] ) ? $arguments['this_file'] : '';
		$main_file_name = isset( $arguments['main_file_name'] ) && is_string( $arguments['main_file_name'] ) ? $arguments['main_file_name'] : '';
		if ( '' === $this_file || '' === $main_file_name ) {
			return false;
		}
		$arguments['except_plugin_file'] = zamartz_get_this_plugin_file( $this_file, $main_file_name );
		unset( $arguments['version_below'] );
		return array() !== zamartz_get_installed_plugin_copies( $arguments );
	}
}

if ( ! function_exists( 'zamartz_is_add_on_installed' ) ) {
	/**
	 * Whether a plugin's paid add-on is installed, active or not, in any folder, its main file still on disk.
	 *
	 * @since 2.5.0
	 *
	 * @param array $arguments {
	 *     @type string $main_file_name   The add-on's main file name. Required unless a text domain is given.
	 *     @type string $text_domain      The add-on's Text Domain. Optional.
	 *     @type string $version_at_least Count only copies at this version or later. Optional.
	 * }
	 * @return bool
	 */
	function zamartz_is_add_on_installed( $arguments ) {
		$arguments = is_array( $arguments ) ? $arguments : array();
		unset( $arguments['except_plugin_file'], $arguments['version_below'] );
		return array() !== zamartz_get_installed_plugin_copies( $arguments );
	}
}

if ( ! function_exists( 'zamartz_is_plugin_active_on_this_site' ) ) {
	/**
	 * Whether any of these plugins is active on the site in use (the one switched to, on a network) or
	 * network-active.
	 *
	 * Reads the site's active_plugins and, on a network, active_sitewide_plugins, where a network-activated plugin
	 * is listed (it is not in any site's own list). Use it with copies found once by
	 * zamartz_get_installed_plugin_copies(), for example a free plugin older than 4.0.0 that has the paid features
	 * built in: it keeps the add-on's data only where it runs, so its leftovers do not keep a license forever.
	 *
	 * @since 2.5.0
	 *
	 * @param string[] $plugin_files Plugins as WordPress names them (folder/file.php).
	 * @return bool
	 */
	function zamartz_is_plugin_active_on_this_site( $plugin_files ) {
		$plugin_files = array_map( 'strval', (array) $plugin_files );
		if ( array() === $plugin_files ) {
			return false;
		}
		$active_plugins = (array) get_option( 'active_plugins', array() );
		$network_active = is_multisite() ? (array) get_site_option( 'active_sitewide_plugins', array() ) : array();
		foreach ( $plugin_files as $plugin_file ) {
			if ( in_array( $plugin_file, $active_plugins, true ) || isset( $network_active[ $plugin_file ] ) ) {
				return true;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'zamartz_run_for_each_site' ) ) {
	/**
	 * Run a callback on every site of a network, switched to that site, a page of sites at a time; on a single
	 * site, run it once.
	 *
	 * Deleting a plugin from Network Admin runs its uninstall.php once, on the main site, but every site has its
	 * own options. The sites are read with get_sites() a page at a time (never all at once), and the site in use
	 * is restored after each one, also when the callback fails.
	 *
	 * @since 2.5.0
	 *
	 * @param callable $callback  Called with the site's ID, while switched to it.
	 * @param array    $arguments {
	 *     Optional.
	 *
	 *     @type int $page_size How many sites to read at a time. Default 100.
	 * }
	 * @return int How many sites the callback ran on.
	 */
	function zamartz_run_for_each_site( $callback, $arguments = array() ) {
		if ( ! is_callable( $callback ) ) {
			return 0;
		}
		if ( ! is_multisite() ) {
			call_user_func( $callback, (int) get_current_blog_id() );
			return 1;
		}

		$arguments = is_array( $arguments ) ? $arguments : array();
		$page_size = isset( $arguments['page_size'] ) ? (int) $arguments['page_size'] : 100;
		$page_size = $page_size > 0 ? $page_size : 100;
		$offset    = 0;
		$run_count = 0;

		do {
			$site_ids = (array) get_sites(
				array(
					'fields' => 'ids',
					'number' => $page_size,
					'offset' => $offset,
				)
			);
			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				try {
					call_user_func( $callback, (int) $site_id );
				} finally {
					restore_current_blog();
				}
				++$run_count;
			}
			$offset += $page_size;
		} while ( count( $site_ids ) === $page_size );

		return $run_count;
	}
}
