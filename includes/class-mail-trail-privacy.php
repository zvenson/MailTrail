<?php
/**
 * Hooks into the WordPress privacy tools (Tools → Export / Erase Personal Data).
 *
 * @package MailTrail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Mail_Trail_Privacy {

	const PER_PAGE = 100;

	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
	}

	public static function register_exporter( $exporters ) {
		$exporters['mail-trail'] = array(
			'exporter_friendly_name' => __( 'Email log (Mail Trail)', 'mail-trail' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['mail-trail'] = array(
			'eraser_friendly_name' => __( 'Email log (Mail Trail)', 'mail-trail' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . esc_html__( 'This site keeps a log of the emails it sends (recipient address, subject, date, delivery status and, if enabled, the content). The log is used to check whether an email was sent and to find the cause of delivery problems. Entries are deleted automatically after the retention period set by the site owner.', 'mail-trail' ) . '</p>';
		wp_add_privacy_policy_content( 'Mail Trail', wp_kses_post( $text ) );
	}

	/**
	 * Entries addressed to one email address.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page, starting at 1.
	 * @return array
	 */
	private static function rows( $email, $page ) {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( $email ) . '%';
		return $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT id, sent_at, status, recipients, subject FROM ' . Mail_Trail_DB::table() . ' WHERE recipients LIKE %s ORDER BY id ASC LIMIT %d OFFSET %d', // phpcs:ignore WordPress.DB
				$like,
				self::PER_PAGE,
				( max( 1, (int) $page ) - 1 ) * self::PER_PAGE
			)
		);
	}

	public static function export( $email, $page = 1 ) {
		$items = array();
		$rows  = self::rows( $email, $page );
		foreach ( $rows as $row ) {
			$items[] = array(
				'group_id'    => 'mail-trail',
				'group_label' => __( 'Emails sent to you', 'mail-trail' ),
				'item_id'     => 'mail-trail-' . $row->id,
				'data'        => array(
					array(
						'name'  => __( 'Date', 'mail-trail' ),
						'value' => get_date_from_gmt( $row->sent_at, 'Y-m-d H:i:s' ),
					),
					array(
						'name'  => __( 'Recipient', 'mail-trail' ),
						'value' => $row->recipients,
					),
					array(
						'name'  => __( 'Subject', 'mail-trail' ),
						'value' => $row->subject,
					),
					array(
						'name'  => __( 'Status', 'mail-trail' ),
						'value' => $row->status,
					),
				),
			);
		}
		return array(
			'data' => $items,
			'done' => count( $rows ) < self::PER_PAGE,
		);
	}

	public static function erase( $email, $page = 1 ) {
		global $wpdb;
		// Always read the first page: erased rows drop out of the result.
		$rows    = self::rows( $email, 1 );
		$removed = 0;
		foreach ( $rows as $row ) {
			$removed += (int) $wpdb->delete( Mail_Trail_DB::table(), array( 'id' => $row->id ), array( '%d' ) );
		}
		return array(
			'items_removed'  => $removed > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $rows ) < self::PER_PAGE,
		);
	}
}
