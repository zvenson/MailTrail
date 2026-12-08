<?php
/**
 * Records every wp_mail() call and its outcome.
 *
 * @package MailTrail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Mail_Trail_Logger {

	/** Longest email body that is stored, in bytes. */
	const MAX_BODY = 500000;

	/**
	 * Log ids of the mails currently being sent. A stack, because sending one
	 * mail can trigger another one before the first has finished.
	 *
	 * @var int[]
	 */
	private static $open = array();

	public static function init() {
		// Very late, so the log shows what other plugins made of the mail.
		add_filter( 'wp_mail', array( __CLASS__, 'on_mail' ), 99999 );
		add_action( 'wp_mail_succeeded', array( __CLASS__, 'on_success' ) );
		add_action( 'wp_mail_failed', array( __CLASS__, 'on_failure' ) );
	}

	/**
	 * Turns a string or list into one comma separated line.
	 *
	 * @param mixed $value Recipients as passed to wp_mail().
	 * @return string
	 */
	public static function flatten( $value ) {
		if ( is_array( $value ) ) {
			return implode( ', ', array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Works out which plugin or theme called wp_mail().
	 *
	 * @return string e.g. "plugins/woocommerce", "themes/my-theme" or "WordPress".
	 */
	private static function source() {
		$trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 30 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		$base  = wp_normalize_path( WP_CONTENT_DIR );
		foreach ( $trace as $frame ) {
			if ( isset( $frame['function'], $frame['file'] ) && 'wp_mail' === $frame['function'] ) {
				$file = wp_normalize_path( $frame['file'] );
				if ( 0 === strpos( $file, $base ) ) {
					$parts = explode( '/', ltrim( substr( $file, strlen( $base ) ), '/' ) );
					return isset( $parts[1] ) ? $parts[0] . '/' . $parts[1] : $parts[0];
				}
				return 'WordPress';
			}
		}
		return '';
	}

	/**
	 * Filter on wp_mail: stores the mail as "pending" and passes it on unchanged.
	 *
	 * @param array $args Arguments of wp_mail().
	 * @return array
	 */
	public static function on_mail( $args ) {
		global $wpdb;
		try {
			if ( ! is_array( $args ) ) {
				return $args;
			}

			/**
			 * Return false to keep a mail out of the log.
			 *
			 * @param bool  $log  Whether to log the mail.
			 * @param array $args Arguments of wp_mail().
			 */
			if ( ! apply_filters( 'mail_trail_log_mail', true, $args ) ) {
				self::$open[] = 0;
				return $args;
			}

			$body = isset( $args['message'] ) && is_scalar( $args['message'] ) ? (string) $args['message'] : '';
			if ( ! Mail_Trail_DB::settings()['log_content'] ) {
				$body = '';
			} elseif ( strlen( $body ) > self::MAX_BODY ) {
				$body = substr( $body, 0, self::MAX_BODY ) . "\n\n[…]";
			}

			$attachments = array();
			if ( ! empty( $args['attachments'] ) ) {
				foreach ( (array) $args['attachments'] as $file ) {
					if ( is_string( $file ) && '' !== $file ) {
						$attachments[] = basename( $file );
					}
				}
			}

			$headers = isset( $args['headers'] ) ? $args['headers'] : '';
			$headers = is_array( $headers ) ? implode( "\n", array_map( 'strval', array_filter( $headers, 'is_scalar' ) ) ) : self::flatten( $headers );

			$ok = $wpdb->insert(
				Mail_Trail_DB::table(),
				array(
					'sent_at'     => current_time( 'mysql', true ),
					'status'      => 'pending',
					'recipients'  => self::flatten( isset( $args['to'] ) ? $args['to'] : '' ),
					'subject'     => isset( $args['subject'] ) && is_scalar( $args['subject'] ) ? (string) $args['subject'] : '',
					'headers'     => $headers,
					'body'        => $body,
					'attachments' => implode( ', ', $attachments ),
					'source'      => substr( self::source(), 0, 190 ),
				)
			);
			self::$open[] = $ok ? (int) $wpdb->insert_id : 0;
		} catch ( \Throwable $e ) {
			// Logging must never prevent a mail from being sent.
			self::$open[] = 0;
		}
		return $args;
	}

	public static function on_success() {
		global $wpdb;
		$id = array_pop( self::$open );
		if ( $id ) {
			$wpdb->update( Mail_Trail_DB::table(), array( 'status' => 'sent' ), array( 'id' => $id ) );
		}
	}

	/**
	 * @param WP_Error|mixed $error Error passed by wp_mail_failed.
	 */
	public static function on_failure( $error ) {
		global $wpdb;
		$id = array_pop( self::$open );
		if ( $id ) {
			$message = is_wp_error( $error ) ? implode( ' | ', $error->get_error_messages() ) : '';
			$wpdb->update(
				Mail_Trail_DB::table(),
				array(
					'status' => 'failed',
					'error'  => $message,
				),
				array( 'id' => $id )
			);
		}
	}
}
