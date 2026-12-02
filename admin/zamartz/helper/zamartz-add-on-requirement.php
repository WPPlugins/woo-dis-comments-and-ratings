<?php
/**
 * A paid add-on's "free plugin missing or too old" state, and its one notice.
 *
 * Rule 5 of the contract between a free plugin and its paid add-on: the add-on finds the free plugin by the free
 * plugin's version constant, after plugins_loaded, never by its folder (which differs between WordPress.org, a
 * zamartz.com zip and a site's own copy) and never through a "Requires Plugins" header (which WordPress matches by
 * folder and would refuse to activate the add-on). When the free plugin is missing or too old the add-on shows one
 * notice and does nothing else: it never stops the site and never deletes anything.
 *
 * - zamartz_get_add_on_requirement_state() answers 'ok', 'missing', 'too_old' or (when the add-on gives a way to
 *   tell) 'not_running'.
 * - zamartz_register_add_on_requirement_notice() works the state out and, unless it is 'ok', registers the notice
 *   once, then returns the state so the add-on can stop.
 *
 * The notice's words are the add-on's own, translated by the add-on and passed in: this file has no text of its
 * own to translate, because the shared admin's text domain is rewritten for each plugin and an add-on's copy of
 * this file carries none.
 *
 * This file stands alone: it uses only WordPress core functions and nothing else of the shared ZAMARTZ admin,
 * because the add-on needs it exactly when the free plugin (which carries the shared admin) is absent. An add-on
 * ships its own copy.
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

if ( ! function_exists( 'zamartz_get_add_on_requirement_state' ) ) {
	/**
	 * The free plugin's state as the add-on needs it, from the free plugin's version constant.
	 *
	 * Call it on plugins_loaded or later: every active plugin's main file has been read by then, so the free
	 * plugin's constant is defined whatever the order the two plugins were loaded in. Worked out on every call.
	 *
	 * @since 2.5.0
	 *
	 * @param array $arguments {
	 *     @type string   $version_constant The name of the free plugin's version constant, such as
	 *                                      WP_WOO_DIS_COMMENTS_AND_RATINGS_VERSION. Required.
	 *     @type string   $required_version The lowest free plugin version the add-on works with, such as 4.0.0.
	 *                                      Optional: without it any version is enough.
	 *     @type callable $is_running       Optional. Asked only when the version is enough; returning false gives
	 *                                      'not_running' (the free plugin is active but did not start, for example
	 *                                      because WooCommerce is not active).
	 * }
	 * @return string 'ok', 'missing' (no constant: not installed or not active), 'too_old' or 'not_running'.
	 */
	function zamartz_get_add_on_requirement_state( $arguments ) {
		$arguments        = is_array( $arguments ) ? $arguments : array();
		$version_constant = isset( $arguments['version_constant'] ) && is_string( $arguments['version_constant'] ) ? $arguments['version_constant'] : '';
		$required_version = isset( $arguments['required_version'] ) && is_scalar( $arguments['required_version'] ) ? trim( (string) $arguments['required_version'] ) : '';

		if ( '' === $version_constant || ! defined( $version_constant ) ) {
			return 'missing';
		}
		$installed_version = constant( $version_constant );
		$installed_version = is_scalar( $installed_version ) ? trim( (string) $installed_version ) : '';
		if ( '' !== $required_version && ( '' === $installed_version || version_compare( $installed_version, $required_version, '<' ) ) ) {
			return 'too_old';
		}
		if ( isset( $arguments['is_running'] ) && is_callable( $arguments['is_running'] ) && ! call_user_func( $arguments['is_running'] ) ) {
			return 'not_running';
		}
		return 'ok';
	}
}

if ( ! function_exists( 'zamartz_register_add_on_requirement_notice' ) ) {
	/**
	 * Work out the free plugin's state and, unless it is 'ok', show the add-on's one notice about it.
	 *
	 * The notice is shown on every admin screen, network admin included, to users who can activate plugins, as the
	 * Zamartz add-ons have shown it since 4.0.0: a warning box with the add-on's name in bold and the message for
	 * the state. It is registered once per add-on, however many times this is called in a request. Call it on
	 * plugins_loaded; when it returns anything but 'ok', load nothing else of the add-on.
	 *
	 * @since 2.5.0
	 *
	 * @param array $arguments {
	 *     Everything zamartz_get_add_on_requirement_state() takes, and:
	 *
	 *     @type string $add_on_name The add-on's name, shown in bold, translated by the add-on. Required: it also
	 *                               tells one add-on's notice from another's.
	 *     @type array  $messages    The message for each state, translated by the add-on, with any version
	 *                               already filled in: 'missing', 'too_old' and, when is_running is given,
	 *                               'not_running'. Plain text; it is escaped when printed.
	 *     @type string $capability  Who sees the notice. Default 'activate_plugins'.
	 * }
	 * @return string The state, as zamartz_get_add_on_requirement_state() answers it.
	 */
	function zamartz_register_add_on_requirement_notice( $arguments ) {
		$arguments = is_array( $arguments ) ? $arguments : array();
		$state     = zamartz_get_add_on_requirement_state( $arguments );
		if ( 'ok' === $state ) {
			return $state;
		}

		$add_on_name = isset( $arguments['add_on_name'] ) && is_scalar( $arguments['add_on_name'] ) ? (string) $arguments['add_on_name'] : '';
		$messages    = isset( $arguments['messages'] ) && is_array( $arguments['messages'] ) ? $arguments['messages'] : array();
		$message     = isset( $messages[ $state ] ) && is_scalar( $messages[ $state ] ) ? (string) $messages[ $state ] : '';
		$capability  = isset( $arguments['capability'] ) && is_string( $arguments['capability'] ) && '' !== $arguments['capability'] ? $arguments['capability'] : 'activate_plugins';

		// One notice per add-on in a request: an action named after the add-on marks that it is registered.
		$registered_marker = 'zamartz_add_on_requirement_notice_' . md5( $add_on_name . '|' . ( isset( $arguments['version_constant'] ) && is_string( $arguments['version_constant'] ) ? $arguments['version_constant'] : '' ) );
		if ( has_action( $registered_marker ) ) {
			return $state;
		}
		add_action( $registered_marker, '__return_true' );

		$print_notice = static function () use ( $add_on_name, $message, $capability ) {
			if ( ! current_user_can( $capability ) ) {
				return;
			}
			echo '<div class="notice notice-warning">';
			if ( '' !== $add_on_name ) {
				echo '<p><strong>' . esc_html( $add_on_name ) . '</strong></p>';
			}
			if ( '' !== $message ) {
				echo '<p>' . esc_html( $message ) . '</p>';
			}
			echo '</div>';
		};
		add_action( 'admin_notices', $print_notice );
		add_action( 'network_admin_notices', $print_notice );

		return $state;
	}
}
