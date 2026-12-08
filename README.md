# Mail Trail – Email Log for WordPress

[![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE)
![WordPress 6.2+](https://img.shields.io/badge/WordPress-6.2%2B-21759b.svg)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)

**See every email your WordPress site sends – who got it, when, and whether it went out.**

"Did the customer get the order confirmation?" "Why did nobody receive the contact form?" Mail Trail answers these in seconds. It records every email sent through `wp_mail()` and shows the history in your dashboard, including the full content and the error message when sending failed.

Free, no account, no external service. Works with any mailer or SMTP plugin, and without one.

*Deutsche Fassung: [README.de.md](README.de.md)*

---

## Contents

- [Features](#features)
- [Coming from WP Mail SMTP Pro?](#coming-from-wp-mail-smtp-pro)
- [Installation](#installation)
- [Using it](#using-it)
- [Privacy](#privacy)
- [For developers](#for-developers)
- [FAQ](#faq)
- [Status of this release](#status-of-this-release)
- [License](#license)

## Features

| | |
|---|---|
| **Searchable history** | All emails, newest first, with date, status, recipient, subject and the plugin or theme that triggered them. Filter by status, search by recipient or subject. |
| **Read the full email** | Headers, attachment names and content on a detail page. HTML emails are rendered in a sandboxed frame: nothing in them can run scripts or reach your dashboard. |
| **See why it failed** | The error message exactly as WordPress reported it, right next to the entry. |
| **Send again** | Resend a logged email to the same recipients with one click. |
| **Cleans up after itself** | Entries are deleted after 90 days by default. Pick your own period, or keep everything. |
| **Privacy tools built in** | Supports *Export Personal Data* and *Erase Personal Data*, and suggests a paragraph for your privacy policy. |
| **Works with any mailer** | PHP mail, your host's SMTP, WP Mail SMTP, FluentSMTP, Post SMTP, … Mail Trail only listens to `wp_mail()`. |
| **Translated** | English and German (informal and formal) included. |

## Coming from WP Mail SMTP Pro?

If the **email log** is the main reason you pay for WP Mail SMTP Pro, Mail Trail is a free alternative for that part:

- It logs every email with status, content and errors, and lets you resend.
- It can **import your existing WP Mail SMTP Pro log**, so you keep your history. The import copies the entries and leaves the original data untouched.
- You can keep using the free version of WP Mail SMTP (or any other mailer) for the actual sending. Mail Trail does not send email itself and does not replace your SMTP setup.

What Mail Trail deliberately does not do: store attachment files, track opens and clicks, or produce reports. If you rely on those, Mail Trail is not a full replacement.

Mail Trail is an independent project. It is not affiliated with, endorsed by or connected to WP Mail SMTP or its makers; the name is used only to describe compatibility.

## Installation

Requirements: WordPress 6.2 or newer, PHP 7.4 or newer.

1. On this page choose **Code → Download ZIP**.
2. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the ZIP and activate *Mail Trail – Email Log*.
3. Open **Email Log** in the dashboard menu (envelope icon, near the bottom).

From then on every email is logged. Emails sent before activation are not in the log.

With WP-CLI:

```bash
wp plugin install https://github.com/zvenson/MailTrail/archive/refs/heads/main.zip --activate
```

## Using it

### What the status means

| Status | Meaning |
|---|---|
| **Sent** | WordPress handed the email to the mail server without an error. |
| **Failed** | Sending failed. The error message is shown next to the entry. |
| **Unknown** | WordPress reported neither success nor failure. This happens when another plugin takes over sending completely (via the `pre_wp_mail` filter), or when the page request was aborted mid-send. |

"Sent" is not proof of delivery. It means your site passed the email on successfully. Whether it reached the inbox, landed in spam or bounced later is decided by the mail servers involved, and WordPress is not told.

### Settings

At the bottom of the log (administrators only):

- **Delete entries after this many days** – default 90, `0` keeps entries forever.
- **Store the content of the emails** – on by default. Switch it off if recipient, subject and status are enough. Emails logged without content cannot be read or sent again.
- **Delete all entries** – empties the log.

### Importing the WP Mail SMTP Pro log

If the email-log table of WP Mail SMTP Pro exists, a notice above the list offers **Import old log**.

- Emails that Mail Trail already logged itself are skipped.
- Running the import twice does not create duplicates.
- The retention period applies to imported entries too. Set it to `0` before importing if you want to keep entries older than the period.

## Privacy

For each email Mail Trail stores: time, recipients, subject, headers, content (optional, capped at 500 kB), attachment file names, status, error message and the calling plugin or theme. Attachment files are **not** stored, which is why "Send again" sends without attachments.

Emails can contain personal or sensitive data, such as password-reset links or order details, and anyone who can open the log can read them. Choose a retention period that fits your privacy obligations, or switch off content logging.

Nothing leaves your site: no external requests, no tracking, no telemetry.

## For developers

**Let other roles read the log.** The default capability is `manage_options`. Settings, deleting and importing always require `manage_options`.

```php
add_filter( 'mail_trail_capability', function () {
	return 'manage_woocommerce'; // shop managers may read the log and resend emails
} );
```

**Keep certain emails out of the log.**

```php
add_filter( 'mail_trail_log_mail', function ( $log, $args ) {
	// $args are the wp_mail() arguments: to, subject, message, headers, attachments.
	if ( false !== strpos( (string) $args['subject'], 'Password Reset' ) ) {
		return false;
	}
	return $log;
}, 10, 2 );
```

**How it works.** A late filter on `wp_mail` stores the email as "Unknown"; `wp_mail_succeeded` and `wp_mail_failed` then set the final status.

**Data.** One table per site, `{prefix}mail_trail`, plus the options `mail_trail_settings`, `mail_trail_db_version` and `mail_trail_import_cutoff`. A daily cron event `mail_trail_cleanup` applies the retention period. Deleting the plugin in the dashboard removes all of it; deactivating keeps the log.

**Translations.** The template is [`languages/mail-trail.pot`](languages/mail-trail.pot). Pull requests with new languages are welcome.

## FAQ

**Does Mail Trail send or fix my emails?**
No. It records what WordPress sends. If emails do not arrive, the log tells you whether WordPress sent them and what error came back, which is the first step in finding the cause.

**Does it slow down my site?**
Each email costs one database insert and one update. Nothing runs on page views that send no email.

**Are attachments stored?**
Only their file names.

**Does it work on multisite?**
Each site gets its own log table. Deleting the plugin removes the tables of all sites.

**What happens to the log when I remove the plugin?**
Deactivating keeps it. Deleting removes the table and the settings.

## Status of this release

Version 1.0.0 is the first public release. It grew out of a plugin that runs on a production WooCommerce shop, but this generalised version is new: please try it on a staging site first and [open an issue](https://github.com/zvenson/MailTrail/issues) if something does not work.

## License

GPL-2.0-or-later, see [LICENSE](LICENSE).
