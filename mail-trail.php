<?php
/**
 * Plugin Name:       Mail Trail – Email Log
 * Description:       Logs every email WordPress sends through wp_mail() – recipient, subject, content, status and errors – and shows the history in the dashboard. Works with any mailer or SMTP plugin, or with none at all.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            webdesignhamburg
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mail-trail
 * Domain Path:       /languages
 *
 * @package MailTrail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MAIL_TRAIL_VERSION', '1.0.0' );
define( 'MAIL_TRAIL_FILE', __FILE__ );
define( 'MAIL_TRAIL_DIR', plugin_dir_path( __FILE__ ) );

require_once MAIL_TRAIL_DIR . 'includes/class-mail-trail-db.php';
require_once MAIL_TRAIL_DIR . 'includes/class-mail-trail-logger.php';
require_once MAIL_TRAIL_DIR . 'includes/class-mail-trail-importer.php';
require_once MAIL_TRAIL_DIR . 'includes/class-mail-trail-privacy.php';
require_once MAIL_TRAIL_DIR . 'includes/class-mail-trail-admin.php';

register_activation_hook( __FILE__, array( 'Mail_Trail_DB', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Mail_Trail_DB', 'deactivate' ) );

add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'mail-trail', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
);

Mail_Trail_DB::init();
Mail_Trail_Logger::init();
Mail_Trail_Privacy::init();

if ( is_admin() ) {
	Mail_Trail_Admin::init();
}
