<?php
/**
 * Runs when the plugin is deleted in the dashboard: removes the log table,
 * the settings and the scheduled clean-up. Deactivating keeps everything.
 *
 * @package MailTrail
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Removes the plugin's data for the current site.
 */
function mail_trail_uninstall_site() {
	global $wpdb;
	$table = $wpdb->prefix . 'mail_trail';
	$wpdb->query( "DROP TABLE IF EXISTS $table" ); // phpcs:ignore WordPress.DB
	delete_option( 'mail_trail_db_version' );
	delete_option( 'mail_trail_settings' );
	delete_option( 'mail_trail_import_cutoff' );
	wp_clear_scheduled_hook( 'mail_trail_cleanup' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $mail_trail_site_id ) {
		switch_to_blog( $mail_trail_site_id );
		mail_trail_uninstall_site();
		restore_current_blog();
	}
} else {
	mail_trail_uninstall_site();
}
