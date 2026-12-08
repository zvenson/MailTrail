<?php
/**
 * Dashboard screens: list, single email, settings and actions.
 *
 * @package MailTrail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Mail_Trail_Admin {

	const SLUG     = 'mail-trail';
	const PER_PAGE = 50;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_mail_trail_resend', array( __CLASS__, 'handle_resend' ) );
		add_action( 'admin_post_mail_trail_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_mail_trail_clear', array( __CLASS__, 'handle_clear' ) );
		add_action( 'admin_post_mail_trail_settings', array( __CLASS__, 'handle_settings' ) );
		add_action( 'admin_post_mail_trail_import', array( __CLASS__, 'handle_import' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MAIL_TRAIL_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Capability needed to read the log and resend emails.
	 *
	 * @return string
	 */
	public static function capability() {
		/**
		 * Lets other roles read the log, e.g. 'manage_woocommerce' for shop managers.
		 *
		 * @param string $capability Default 'manage_options'.
		 */
		return (string) apply_filters( 'mail_trail_capability', 'manage_options' );
	}

	public static function menu() {
		add_menu_page(
			__( 'Email Log', 'mail-trail' ),
			__( 'Email Log', 'mail-trail' ),
			self::capability(),
			self::SLUG,
			array( __CLASS__, 'page' ),
			'dashicons-email-alt',
			98
		);
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open log', 'mail-trail' ) . '</a>' );
		return $links;
	}

	private static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	private static function statuses() {
		return array(
			'sent'    => array( __( 'Sent', 'mail-trail' ), '#1a7f37' ),
			'failed'  => array( __( 'Failed', 'mail-trail' ), '#b32d2e' ),
			'pending' => array( __( 'Unknown', 'mail-trail' ), '#996800' ),
		);
	}

	private static function status_label( $status ) {
		$all   = self::statuses();
		$label = isset( $all[ $status ] ) ? $all[ $status ] : $all['pending'];
		return '<span style="color:' . esc_attr( $label[1] ) . ';font-weight:600">' . esc_html( $label[0] ) . '</span>';
	}

	private static function local_time( $gmt ) {
		return get_date_from_gmt( $gmt, get_option( 'date_format' ) . ' H:i:s' );
	}

	/* ------------------------------------------------------------------ Screens */

	public static function page() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to view the email log.', 'mail-trail' ) );
		}
		echo '<div class="wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Email Log', 'mail-trail' ) . '</h1><hr class="wp-header-end">';
		self::notice();
		if ( isset( $_GET['mail'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			self::detail( absint( $_GET['mail'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		} else {
			self::listing();
		}
		echo '</div>';
	}

	private static function notice() {
		if ( ! isset( $_GET['msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$messages = array(
			'resent'      => array( 'success', __( 'The email was sent again (without attachments).', 'mail-trail' ) ),
			'resend_fail' => array( 'error', __( 'Sending again failed – see the newest entry for the error.', 'mail-trail' ) ),
			'deleted'     => array( 'success', __( 'Entry deleted.', 'mail-trail' ) ),
			'cleared'     => array( 'success', __( 'All entries were deleted.', 'mail-trail' ) ),
			'saved'       => array( 'success', __( 'Settings saved.', 'mail-trail' ) ),
			'imported'    => array( 'success', __( 'The log of WP Mail SMTP was imported.', 'mail-trail' ) ),
			'import_more' => array( 'warning', __( 'Not everything was imported yet – please start the import again.', 'mail-trail' ) ),
		);
		$key      = sanitize_key( wp_unslash( $_GET['msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $messages[ $key ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $messages[ $key ][0] ) . ' is-dismissible"><p>' . esc_html( $messages[ $key ][1] ) . '</p></div>';
		}
	}

	private static function listing() {
		global $wpdb;
		// phpcs:disable WordPress.Security.NonceVerification -- read-only filters.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$table  = Mail_Trail_DB::table();
		$where  = array( '1=1' );
		$params = array();
		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(subject LIKE %s OR recipients LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}
		if ( isset( self::statuses()[ $status ] ) ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		} else {
			$status = '';
		}
		$where_sql = implode( ' AND ', $where );
		$count_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
		$rows_sql  = "SELECT id, sent_at, status, recipients, subject, error, source FROM $table WHERE $where_sql ORDER BY sent_at DESC, id DESC LIMIT %d OFFSET %d";
		// phpcs:disable WordPress.DB -- table name and WHERE are built from fixed strings, values are prepared.
		$total = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $params, array( self::PER_PAGE, ( $paged - 1 ) * self::PER_PAGE ) ) ) );
		// phpcs:enable

		self::import_offer();

		echo '<form method="get" style="margin:12px 0"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '">';
		echo '<label class="screen-reader-text" for="mail-trail-status">' . esc_html__( 'Filter by status', 'mail-trail' ) . '</label>';
		echo '<select name="status" id="mail-trail-status"><option value="">' . esc_html__( 'All statuses', 'mail-trail' ) . '</option>';
		foreach ( self::statuses() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $status, $key, false ) . '>' . esc_html( $label[0] ) . '</option>';
		}
		echo '</select> ';
		echo '<label class="screen-reader-text" for="mail-trail-search">' . esc_html__( 'Search recipient or subject', 'mail-trail' ) . '</label>';
		echo '<input type="search" id="mail-trail-search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Recipient or subject', 'mail-trail' ) . '"> ';
		submit_button( __( 'Filter', 'mail-trail' ), 'secondary', '', false );
		echo ' <span style="margin-left:10px;color:#646970">' . esc_html(
			sprintf(
				/* translators: %s: number of log entries */
				_n( '%s entry', '%s entries', $total, 'mail-trail' ),
				number_format_i18n( $total )
			)
		) . '</span></form>';

		echo '<table class="wp-list-table widefat fixed striped"><thead><tr>';
		echo '<th style="width:160px">' . esc_html__( 'Date', 'mail-trail' ) . '</th>';
		echo '<th style="width:110px">' . esc_html__( 'Status', 'mail-trail' ) . '</th>';
		echo '<th>' . esc_html__( 'Recipient', 'mail-trail' ) . '</th>';
		echo '<th>' . esc_html__( 'Subject', 'mail-trail' ) . '</th>';
		echo '<th style="width:170px">' . esc_html__( 'Triggered by', 'mail-trail' ) . '</th>';
		echo '</tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No emails found.', 'mail-trail' ) . '</td></tr>';
		}
		foreach ( $rows as $row ) {
			$link = self::url( array( 'mail' => (int) $row->id ) );
			echo '<tr>';
			echo '<td>' . esc_html( self::local_time( $row->sent_at ) ) . '</td>';
			echo '<td>' . self::status_label( $row->status ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in status_label().
			if ( ! empty( $row->error ) ) {
				echo '<br><small>' . esc_html( wp_html_excerpt( $row->error, 90, '…' ) ) . '</small>';
			}
			echo '</td>';
			echo '<td>' . esc_html( $row->recipients ) . '</td>';
			echo '<td><a href="' . esc_url( $link ) . '"><strong>' . esc_html( '' !== (string) $row->subject ? $row->subject : __( '(no subject)', 'mail-trail' ) ) . '</strong></a></td>';
			echo '<td>' . esc_html( (string) $row->source ) . '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';

		$pages = (int) ceil( $total / self::PER_PAGE );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $paged,
						'total'     => $pages,
						'prev_text' => '‹',
						'next_text' => '›',
					)
				)
			);
			echo '</div></div>';
		}

		self::settings_form();
	}

	private static function import_offer() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$remaining = Mail_Trail_Importer::remaining();
		if ( $remaining < 1 ) {
			return;
		}
		$days = Mail_Trail_DB::settings()['retention_days'];
		echo '<div class="notice notice-info inline" style="margin:12px 0"><p>';
		echo esc_html(
			sprintf(
				/* translators: %s: number of emails */
				_n( 'WP Mail SMTP has %s older email in its own log.', 'WP Mail SMTP has %s older emails in its own log.', $remaining, 'mail-trail' ),
				number_format_i18n( $remaining )
			)
		) . ' ';
		esc_html_e( 'You can copy them into this log, so the history stays complete when you remove WP Mail SMTP Pro.', 'mail-trail' );
		if ( $days > 0 ) {
			echo ' ' . esc_html(
				sprintf(
					/* translators: %s: number of days */
					_n( 'Note: entries older than %s day are deleted automatically – set the retention period to 0 first if you want to keep them.', 'Note: entries older than %s days are deleted automatically – set the retention period to 0 first if you want to keep them.', $days, 'mail-trail' ),
					number_format_i18n( $days )
				)
			);
		}
		echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0 0 10px">';
		wp_nonce_field( 'mail_trail_import' );
		echo '<input type="hidden" name="action" value="mail_trail_import">';
		submit_button( __( 'Import old log', 'mail-trail' ), 'secondary', '', false );
		echo '</form></div>';
	}

	private static function settings_form() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = Mail_Trail_DB::settings();
		$post_url = admin_url( 'admin-post.php' );

		echo '<h2 style="margin-top:32px">' . esc_html__( 'Settings', 'mail-trail' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( $post_url ) . '">';
		wp_nonce_field( 'mail_trail_settings' );
		echo '<input type="hidden" name="action" value="mail_trail_settings">';
		echo '<p><label for="mail-trail-retention">' . esc_html__( 'Delete entries after this many days', 'mail-trail' ) . '</label> ';
		echo '<input type="number" id="mail-trail-retention" min="0" max="3650" name="retention_days" value="' . esc_attr( $settings['retention_days'] ) . '" style="width:80px"> ';
		echo '<span style="color:#646970">' . esc_html__( '(0 = keep forever)', 'mail-trail' ) . '</span></p>';
		echo '<p><label><input type="checkbox" name="log_content" value="1"' . checked( $settings['log_content'], true, false ) . '> ' . esc_html__( 'Store the content of the emails', 'mail-trail' ) . '</label><br>';
		echo '<span style="color:#646970">' . esc_html__( 'Without content you still see recipient, subject and status, but emails cannot be read or sent again.', 'mail-trail' ) . '</span></p>';
		submit_button( __( 'Save settings', 'mail-trail' ), 'primary', '', false );
		echo '</form>';

		echo '<form method="post" action="' . esc_url( $post_url ) . '" style="margin-top:24px" onsubmit="return confirm(\'' . esc_js( __( 'Really delete all entries of the email log? This cannot be undone.', 'mail-trail' ) ) . '\');">';
		wp_nonce_field( 'mail_trail_clear' );
		echo '<input type="hidden" name="action" value="mail_trail_clear">';
		submit_button( __( 'Delete all entries', 'mail-trail' ), 'delete', '', false );
		echo '</form>';
	}

	private static function detail( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Mail_Trail_DB::table() . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		echo '<p><a href="' . esc_url( self::url() ) . '">&larr; ' . esc_html__( 'Back to the list', 'mail-trail' ) . '</a></p>';
		if ( ! $row ) {
			echo '<p>' . esc_html__( 'Entry not found.', 'mail-trail' ) . '</p>';
			return;
		}
		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th>' . esc_html__( 'Date', 'mail-trail' ) . '</th><td>' . esc_html( self::local_time( $row->sent_at ) ) . '</td></tr>';
		echo '<tr><th>' . esc_html__( 'Status', 'mail-trail' ) . '</th><td>' . self::status_label( $row->status ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in status_label().
		if ( 'pending' === $row->status ) {
			echo '<br><span style="color:#646970">' . esc_html__( 'WordPress reported neither success nor failure for this email. This happens when another plugin takes over the sending completely, or when the request was aborted.', 'mail-trail' ) . '</span>';
		}
		echo '</td></tr>';
		if ( ! empty( $row->error ) ) {
			echo '<tr><th>' . esc_html__( 'Error', 'mail-trail' ) . '</th><td><code>' . esc_html( $row->error ) . '</code></td></tr>';
		}
		echo '<tr><th>' . esc_html__( 'Recipient', 'mail-trail' ) . '</th><td>' . esc_html( $row->recipients ) . '</td></tr>';
		echo '<tr><th>' . esc_html__( 'Subject', 'mail-trail' ) . '</th><td>' . esc_html( $row->subject ) . '</td></tr>';
		if ( ! empty( $row->attachments ) ) {
			echo '<tr><th>' . esc_html__( 'Attachments', 'mail-trail' ) . '</th><td>' . esc_html( $row->attachments ) . ' <span style="color:#646970">' . esc_html__( '(file names only – the files themselves are not stored)', 'mail-trail' ) . '</span></td></tr>';
		}
		if ( ! empty( $row->source ) ) {
			echo '<tr><th>' . esc_html__( 'Triggered by', 'mail-trail' ) . '</th><td>' . esc_html( $row->source ) . '</td></tr>';
		}
		if ( ! empty( $row->headers ) ) {
			echo '<tr><th>' . esc_html__( 'Headers', 'mail-trail' ) . '</th><td><pre style="white-space:pre-wrap;margin:0">' . esc_html( $row->headers ) . '</pre></td></tr>';
		}
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Content', 'mail-trail' ) . '</h2>';
		$body = (string) $row->body;
		if ( '' === $body ) {
			echo '<p style="color:#646970">' . esc_html__( 'No content stored.', 'mail-trail' ) . '</p>';
		} elseif ( preg_match( '/<(html|body|table|div|p|br|a)\b/i', $body ) ) {
			// HTML email: shown in a sandboxed frame – no scripts, no access to the dashboard.
			echo '<iframe sandbox="" referrerpolicy="no-referrer" title="' . esc_attr__( 'Content of the email', 'mail-trail' ) . '" style="width:100%;max-width:900px;height:700px;border:1px solid #c3c4c7;background:#fff" srcdoc="' . esc_attr( $body ) . '"></iframe>';
		} else {
			echo '<pre style="white-space:pre-wrap;background:#fff;border:1px solid #c3c4c7;padding:12px;max-width:900px">' . esc_html( $body ) . '</pre>';
		}

		$post_url = admin_url( 'admin-post.php' );
		echo '<div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">';
		if ( '' !== $body ) {
			echo '<form method="post" action="' . esc_url( $post_url ) . '" onsubmit="return confirm(\'' . esc_js( __( 'Really send this email to the recipients again?', 'mail-trail' ) ) . '\');">';
			wp_nonce_field( 'mail_trail_resend_' . (int) $row->id );
			echo '<input type="hidden" name="action" value="mail_trail_resend"><input type="hidden" name="mail" value="' . (int) $row->id . '">';
			submit_button( __( 'Send again (without attachments)', 'mail-trail' ), 'secondary', '', false );
			echo '</form>';
		}
		echo '<form method="post" action="' . esc_url( $post_url ) . '" onsubmit="return confirm(\'' . esc_js( __( 'Really delete this entry?', 'mail-trail' ) ) . '\');">';
		wp_nonce_field( 'mail_trail_delete_' . (int) $row->id );
		echo '<input type="hidden" name="action" value="mail_trail_delete"><input type="hidden" name="mail" value="' . (int) $row->id . '">';
		submit_button( __( 'Delete entry', 'mail-trail' ), 'delete', '', false );
		echo '</form></div>';
	}

	/* ------------------------------------------------------------------ Actions */

	private static function guard( $capability, $nonce_action ) {
		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'mail-trail' ), 403 );
		}
		check_admin_referer( $nonce_action );
	}

	private static function back( $msg ) {
		wp_safe_redirect( self::url( array( 'msg' => $msg ) ) );
		exit;
	}

	public static function handle_resend() {
		global $wpdb;
		$id = isset( $_POST['mail'] ) ? absint( $_POST['mail'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		self::guard( self::capability(), 'mail_trail_resend_' . $id );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Mail_Trail_DB::table() . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		$ok  = false;
		if ( $row && '' !== (string) $row->body ) {
			$to      = array_filter( array_map( 'trim', explode( ',', $row->recipients ) ) );
			$headers = array_filter( array_map( 'trim', explode( "\n", (string) $row->headers ) ) );
			// Imported entries carry the complete raw headers; only reuse the ones that make sense.
			$headers = array_values( preg_grep( '/^(Content-Type|Reply-To|From|Cc|Bcc)\s*:/i', $headers ) );
			$ok      = wp_mail( $to, $row->subject, $row->body, $headers );
		}
		self::back( $ok ? 'resent' : 'resend_fail' );
	}

	public static function handle_delete() {
		global $wpdb;
		$id = isset( $_POST['mail'] ) ? absint( $_POST['mail'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		self::guard( 'manage_options', 'mail_trail_delete_' . $id );
		$wpdb->delete( Mail_Trail_DB::table(), array( 'id' => $id ), array( '%d' ) );
		self::back( 'deleted' );
	}

	public static function handle_clear() {
		global $wpdb;
		self::guard( 'manage_options', 'mail_trail_clear' );
		$wpdb->query( 'DELETE FROM ' . Mail_Trail_DB::table() ); // phpcs:ignore WordPress.DB
		self::back( 'cleared' );
	}

	public static function handle_settings() {
		self::guard( 'manage_options', 'mail_trail_settings' );
		update_option(
			Mail_Trail_DB::OPTION_SETTINGS,
			array(
				'retention_days' => isset( $_POST['retention_days'] ) ? min( 3650, absint( $_POST['retention_days'] ) ) : 90,
				'log_content'    => ! empty( $_POST['log_content'] ),
			),
			true
		);
		self::back( 'saved' );
	}

	public static function handle_import() {
		self::guard( 'manage_options', 'mail_trail_import' );
		Mail_Trail_Importer::run( 20 );
		self::back( Mail_Trail_Importer::remaining() > 0 ? 'import_more' : 'imported' );
	}
}
