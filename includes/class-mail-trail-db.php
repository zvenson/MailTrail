<?php
/**
 * Database table, settings and housekeeping.
 *
 * @package MailTrail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Mail_Trail_DB {

	const DB_VERSION      = '1';
	const OPTION_VERSION  = 'mail_trail_db_version';
	const OPTION_SETTINGS = 'mail_trail_settings';
	const CRON_HOOK       = 'mail_trail_cleanup';

	public static function init() {
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_install' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'cleanup' ) );
	}

	/**
	 * Name of the log table for the current site.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'mail_trail';
	}

	/**
	 * Plugin settings with defaults applied.
	 *
	 * @return array{retention_days:int,log_content:bool}
	 */
	public static function settings() {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'retention_days' => isset( $saved['retention_days'] ) ? max( 0, (int) $saved['retention_days'] ) : 90,
			'log_content'    => isset( $saved['log_content'] ) ? (bool) $saved['log_content'] : true,
		);
	}

	public static function activate() {
		self::install();
		self::schedule();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Creates or updates the table when the stored schema version differs.
	 * Also covers updates that do not run the activation hook.
	 */
	public static function maybe_install() {
		if ( get_option( self::OPTION_VERSION ) !== self::DB_VERSION ) {
			self::install();
		}
		self::schedule();
	}

	private static function schedule() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	private static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			sent_at datetime NOT NULL,
			status varchar(10) NOT NULL DEFAULT 'pending',
			recipients text NOT NULL,
			subject text NOT NULL,
			headers text NULL,
			body longtext NULL,
			attachments text NULL,
			error text NULL,
			source varchar(190) NULL,
			import_id bigint(20) unsigned NULL,
			PRIMARY KEY  (id),
			KEY sent_at (sent_at),
			KEY status (status),
			UNIQUE KEY import_id (import_id)
			) $charset;"
		);
		update_option( self::OPTION_VERSION, self::DB_VERSION, true );
	}

	/**
	 * Daily housekeeping: removes entries older than the retention period.
	 */
	public static function cleanup() {
		global $wpdb;
		$days = self::settings()['retention_days'];
		if ( $days > 0 ) {
			$limit = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
			$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE sent_at < %s', $limit ) ); // phpcs:ignore WordPress.DB
		}
	}
}
