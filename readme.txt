=== Mail Trail – Email Log ===
Contributors: zvenson
Tags: email log, mail log, wp_mail, smtp, email
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Logs every email WordPress sends and shows recipient, subject, content, status and errors in the dashboard. Works with any mailer.

== Description ==

Mail Trail keeps a record of every email your WordPress site sends through `wp_mail()` and shows it in the dashboard: who got which email, when, whether sending worked, and if not, why.

It works with whatever sends your mail – the PHP default, your host's SMTP or any mailer plugin – and needs none of them.

* Searchable list with date, status, recipient, subject and the plugin or theme that triggered the email
* Full email on a detail page; HTML emails are shown in a sandboxed frame
* Error message when sending failed
* Send a logged email again
* Automatic clean-up after a period you choose (default 90 days)
* Works with the WordPress personal data export and erase tools
* Optional import from the email log of WP Mail SMTP Pro
* English and German included

No account, no external service, no tracking.

== Installation ==

1. Upload the plugin ZIP under Plugins → Add New → Upload Plugin and activate it.
2. Open "Email Log" in the dashboard menu.

== Frequently Asked Questions ==

= Does "Sent" mean the email was delivered? =

No. It means WordPress handed the email to the mail server without an error. Whether it reached the inbox is decided by the mail servers involved.

= Why is an email marked "Unknown"? =

WordPress reported neither success nor failure. This happens when another plugin takes over sending completely, or when the page request was aborted.

= Are attachments stored? =

Only their file names. "Send again" therefore sends without attachments.

= What happens to the log when I remove the plugin? =

Deactivating keeps it. Deleting the plugin removes the table and the settings.

== Changelog ==

= 1.0.0 =
* First public release.
