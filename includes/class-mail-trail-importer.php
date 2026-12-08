<?php
/**
 * Optional one-time import of the email log kept by WP Mail SMTP Pro.
 *
 * Only does anything if that plugin's log table exists. Mail Trail itself does
 * not depend on WP Mail SMTP in any way.
 *
 * @package MailTrail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Mail_Trail_Importer {

	const OPTION_CUTOFF = 'mail_trail_import_cutoff';

	/**
	 * Name of the WP Mail SMTP log table, or '' if there is none.
	 *
	 * @return string
	 */
	public static function source_table() {
		global $wpdb;
		$table = $wpdb->prefix . 'wpmailsmtp_emails_log';
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ? $table : '';
	}

	/**
	 * Entries newer than this were already logged by Mail Trail itself and are
	 * skipped, so nothing shows up twice. Fixed on first use.
	 *
	 * @return string GMT datetime.
	 */
	private static function cutoff() {
		global $wpdb;
		$cutoff = get_option( self::OPTION_CUTOFF );
		if ( ! $cutoff ) {
			$cutoff = $wpdb->get_var( 'SELECT MIN(sent_at) FROM ' . Mail_Trail_DB::table() . ' WHERE import_id IS NULL' ); // phpcs:ignore WordPress.DB
			$cutoff = $cutoff ? $cutoff : current_time( 'mysql', true );
			update_option( self::OPTION_CUTOFF, $cutoff, false );
		}
		return $cutoff;
	}

	/**
	 * Number of old entries that have not been imported yet.
	 *
	 * @return int
	 */
	public static function remaining() {
		global $wpdb;
		$src = self::source_table();
		if ( ! $src ) {
			return 0;
		}
		$last = (int) $wpdb->get_var( 'SELECT COALESCE(MAX(import_id),0) FROM ' . Mail_Trail_DB::table() ); // phpcs:ignore WordPress.DB
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $src WHERE id > %d AND date_sent < %s", $last, self::cutoff() ) ); // phpcs:ignore WordPress.DB
	}

	private static function recipients( $json ) {
		$people = json_decode( (string) $json, true );
		if ( ! is_array( $people ) ) {
			return (string) $json;
		}
		$to = isset( $people['to'] ) ? (array) $people['to'] : array();
		return implode( ', ', array_map( 'strval', array_filter( $to, 'is_scalar' ) ) );
	}

	private static function status( $code ) {
		// WP Mail SMTP: 0 = not sent, 1 = sent, 2 = waiting, 3 = delivered.
		$map = array(
			0 => 'failed',
			1 => 'sent',
			2 => 'pending',
			3 => 'sent',
		);
		return isset( $map[ (int) $code ] ) ? $map[ (int) $code ] : 'pending';
	}

	/**
	 * Copies old entries in batches. Safe to call repeatedly: every source row
	 * ends up here at most once (import_id is unique).
	 *
	 * @param int $seconds Time budget for this call.
	 * @return int Number of entries copied.
	 */
	public static function run( $seconds = 20 ) {
		global $wpdb;
		$src = self::source_table();
		if ( ! $src ) {
			return 0;
		}
		$table   = Mail_Trail_DB::table();
		$cutoff  = self::cutoff();
		$att     = $wpdb->prefix . 'wpmailsmtp_email_attachments';
		$has_att = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $att ) ) ) === $att;
		$start   = microtime( true );
		$done    = 0;
		do {
			$last = (int) $wpdb->get_var( "SELECT COALESCE(MAX(import_id),0) FROM $table" ); // phpcs:ignore WordPress.DB
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $src WHERE id > %d AND date_sent < %s ORDER BY id ASC LIMIT 100", $last, $cutoff ) ); // phpcs:ignore WordPress.DB
			foreach ( $rows as $row ) {
				$headers = json_decode( (string) $row->headers, true );
				$headers = is_array( $headers ) ? implode( "\n", array_map( 'strval', array_filter( $headers, 'is_scalar' ) ) ) : (string) $row->headers;
				$files   = array();
				if ( $has_att && ! empty( $row->attachments ) ) {
					$files = $wpdb->get_col( $wpdb->prepare( "SELECT filename FROM $att WHERE email_log_id = %d", $row->id ) ); // phpcs:ignore WordPress.DB
				}
				$ok = $wpdb->insert(
					$table,
					array(
						'sent_at'     => $row->date_sent,
						'status'      => self::status( $row->status ),
						'recipients'  => self::recipients( $row->people ),
						'subject'     => (string) $row->subject,
						'headers'     => $headers,
						'body'        => '' !== (string) $row->content_html ? $row->content_html : $row->content_plain,
						'attachments' => implode( ', ', array_filter( array_map( 'strval', (array) $files ) ) ),
						'error'       => isset( $row->error_text ) && '' !== (string) $row->error_text ? $row->error_text : null,
						'source'      => isset( $row->initiator_name ) ? substr( (string) $row->initiator_name, 0, 190 ) : '',
						'import_id'   => (int) $row->id,
					)
				);
				if ( false === $ok ) {
					return $done; // Stop here, otherwise the import would leave a gap.
				}
				++$done;
			}
		} while ( $rows && ( microtime( true ) - $start ) < $seconds );
		return $done;
	}
}
