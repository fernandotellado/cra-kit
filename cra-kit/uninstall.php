<?php
/**
 * Removes what CRA Kit stores: the last options of each user and the
 * temporary results.
 *
 * @package AyudaWP\CraKit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_metadata( 'user', 0, 'ayudawp_crakit_last', '', true );

global $wpdb;
// Results and messages are per-user transients that expire within the hour; this removes any left.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ayudawp\_crakit\_%' OR option_name LIKE '\_transient\_timeout\_ayudawp\_crakit\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup on uninstall; transients have no API to delete by prefix.
