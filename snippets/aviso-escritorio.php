<?php
/**
 * Post-update security notice for administrators.
 *
 * Ship this in the release that fixes an actively exploited vulnerability.
 * It tells administrators that updating closes the hole but does not clean a
 * site that was already compromised, and links to the advisory.
 *
 * - Only users who can update plugins see it.
 * - Only on the Dashboard and Plugins screens.
 * - Each user can dismiss it; the dismissal is stored per advisory ID.
 *
 * Replace the "myplugin" prefix and text domain with yours, set the advisory
 * ID and URL, and load this file from your main plugin file. Remove it in a
 * later release once the advisory is old news.
 *
 * Aviso de seguridad tras actualizar: sustituye el prefijo "myplugin" y el
 * dominio de texto por los tuyos, pon el identificador y la URL del aviso, y
 * cárgalo desde el archivo principal del plugin.
 *
 * @package MyPlugin
 */

defined( 'ABSPATH' ) || exit;

const MYPLUGIN_SECURITY_NOTICE_ID  = 'exa-2026-001';
const MYPLUGIN_SECURITY_NOTICE_URL = 'https://example.com/security/exa-2026-001/';

add_action( 'admin_notices', 'myplugin_security_notice' );
add_action( 'network_admin_notices', 'myplugin_security_notice' );
add_action( 'admin_init', 'myplugin_security_notice_dismiss' );

/**
 * Prints the notice.
 */
function myplugin_security_notice() {
	if ( ! current_user_can( 'update_plugins' ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'dashboard-network', 'plugins', 'plugins-network' ), true ) ) {
		return;
	}

	if ( get_user_meta( get_current_user_id(), 'myplugin_dismissed_' . MYPLUGIN_SECURITY_NOTICE_ID, true ) ) {
		return;
	}

	$dismiss_url = wp_nonce_url(
		add_query_arg( 'myplugin_dismiss_notice', MYPLUGIN_SECURITY_NOTICE_ID ),
		'myplugin_dismiss_' . MYPLUGIN_SECURITY_NOTICE_ID
	);

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p><p><a href="%3$s" target="_blank" rel="noopener">%4$s</a> | <a href="%5$s">%6$s</a></p></div>',
		esc_html__( 'Security update installed.', 'myplugin' ),
		esc_html__( 'The previous versions had a vulnerability that was being actively exploited. Updating fixes it, but if your site was attacked before the update, check it for administrator accounts you did not create and files you did not upload.', 'myplugin' ),
		esc_url( MYPLUGIN_SECURITY_NOTICE_URL ),
		esc_html__( 'Read the security advisory', 'myplugin' ),
		esc_url( $dismiss_url ),
		esc_html__( 'Dismiss', 'myplugin' )
	);
}

/**
 * Stores the dismissal for the current user.
 */
function myplugin_security_notice_dismiss() {
	if ( ! isset( $_GET['myplugin_dismiss_notice'] ) ) {
		return;
	}

	$id = sanitize_key( wp_unslash( $_GET['myplugin_dismiss_notice'] ) );
	if ( MYPLUGIN_SECURITY_NOTICE_ID !== $id ) {
		return;
	}

	check_admin_referer( 'myplugin_dismiss_' . $id );

	if ( ! current_user_can( 'update_plugins' ) ) {
		return;
	}

	update_user_meta( get_current_user_id(), 'myplugin_dismissed_' . $id, 1 );

	wp_safe_redirect( remove_query_arg( array( 'myplugin_dismiss_notice', '_wpnonce' ) ) );
	exit;
}
