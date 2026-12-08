# Mail Trail – E-Mail-Protokoll für WordPress

[![Lizenz: GPL v2 oder neuer](https://img.shields.io/badge/Lizenz-GPL--2.0--or--later-blue.svg)](LICENSE)
![WordPress 6.2+](https://img.shields.io/badge/WordPress-6.2%2B-21759b.svg)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)

**Sieh jede E-Mail, die deine WordPress-Seite verschickt – wer sie bekommen hat, wann, und ob sie rausging.**

„Hat die Kundin die Bestellbestätigung bekommen?“ „Warum kam das Kontaktformular nicht an?“ Mail Trail beantwortet das in Sekunden. Es protokolliert jede über `wp_mail()` versendete E-Mail und zeigt den Verlauf im Backend, samt vollständigem Inhalt und der Fehlermeldung, wenn der Versand scheiterte.

Kostenlos, ohne Konto, ohne externen Dienst. Funktioniert mit jedem Mailer- oder SMTP-Plugin und auch ohne.

*English version: [README.md](README.md)*

---

## Inhalt

- [Funktionen](#funktionen)
- [Umstieg von WP Mail SMTP Pro?](#umstieg-von-wp-mail-smtp-pro)
- [Installation](#installation)
- [Benutzung](#benutzung)
- [Datenschutz](#datenschutz)
- [Für Entwickler](#für-entwickler)
- [Häufige Fragen](#häufige-fragen)
- [Stand dieser Version](#stand-dieser-version)
- [Lizenz](#lizenz)

## Funktionen

| | |
|---|---|
| **Durchsuchbarer Verlauf** | Alle E-Mails, neueste zuerst, mit Datum, Status, Empfänger, Betreff und dem auslösenden Plugin oder Theme. Nach Status filtern, nach Empfänger oder Betreff suchen. |
| **Die ganze Mail lesen** | Kopfzeilen, Namen der Anhänge und Inhalt auf einer Detailseite. HTML-Mails werden in einem abgeschotteten Rahmen angezeigt: Darin kann nichts Skripte ausführen oder auf dein Backend zugreifen. |
| **Sehen, warum es scheiterte** | Die Fehlermeldung, so wie WordPress sie gemeldet hat, direkt beim Eintrag. |
| **Erneut senden** | Eine protokollierte Mail mit einem Klick noch einmal an dieselben Empfänger schicken. |
| **Räumt selbst auf** | Einträge werden standardmäßig nach 90 Tagen gelöscht. Die Frist bestimmst du, oder du behältst alles. |
| **Datenschutz-Werkzeuge** | Unterstützt *Personenbezogene Daten exportieren* und *… löschen* und schlägt einen Absatz für die Datenschutzerklärung vor. |
| **Mit jedem Mailer** | PHP-Mail, SMTP deines Hosters, WP Mail SMTP, FluentSMTP, Post SMTP, … Mail Trail hört nur auf `wp_mail()`. |
| **Übersetzt** | Englisch und Deutsch (Du und Sie) sind enthalten. |

## Umstieg von WP Mail SMTP Pro?

Wenn du WP Mail SMTP Pro vor allem wegen des **E-Mail-Protokolls** bezahlst, ist Mail Trail für diesen Teil eine kostenlose Alternative:

- Es protokolliert jede Mail mit Status, Inhalt und Fehlern und kann erneut senden.
- Es kann dein **bestehendes Protokoll aus WP Mail SMTP Pro übernehmen**, damit die Historie erhalten bleibt. Der Import kopiert die Einträge und lässt die Originaldaten unberührt.
- Für den eigentlichen Versand kannst du die kostenlose Version von WP Mail SMTP (oder jeden anderen Mailer) weiter nutzen. Mail Trail verschickt selbst keine Mails und ersetzt deine SMTP-Einrichtung nicht.

Was Mail Trail bewusst nicht macht: Anhänge als Dateien speichern, Öffnungen und Klicks verfolgen oder Berichte erstellen. Wenn du das brauchst, ist Mail Trail kein vollständiger Ersatz.

Mail Trail ist ein unabhängiges Projekt. Es steht in keiner Verbindung zu WP Mail SMTP oder dessen Herstellern und wird von ihnen nicht unterstützt; der Name wird nur genannt, um die Kompatibilität zu beschreiben.

## Installation

Voraussetzungen: WordPress 6.2 oder neuer, PHP 7.4 oder neuer.

1. Auf dieser Seite **Code → Download ZIP** wählen.
2. In WordPress unter **Plugins → Plugin hinzufügen → Plugin hochladen** das ZIP auswählen und *Mail Trail – Email Log* aktivieren.
3. Im Backend-Menü **Mail-Verlauf** öffnen (Briefumschlag, weit unten).

Ab dann wird jede E-Mail protokolliert. Mails, die vor der Aktivierung verschickt wurden, stehen nicht im Verlauf.

Mit WP-CLI:

```bash
wp plugin install https://github.com/zvenson/MailTrail/archive/refs/heads/main.zip --activate
```

## Benutzung

### Was der Status bedeutet

| Status | Bedeutung |
|---|---|
| **Gesendet** | WordPress hat die Mail ohne Fehler an den Mailserver übergeben. |
| **Fehlgeschlagen** | Der Versand ist gescheitert. Die Fehlermeldung steht beim Eintrag. |
| **Unbekannt** | WordPress hat weder Erfolg noch Fehler gemeldet. Das passiert, wenn ein anderes Plugin den Versand komplett übernimmt (über den Filter `pre_wp_mail`) oder der Seitenaufruf mitten im Versand abgebrochen wurde. |

„Gesendet“ ist kein Zustellnachweis. Es heißt, dass deine Seite die Mail erfolgreich weitergegeben hat. Ob sie im Postfach ankam, im Spam landete oder später zurückkam, entscheiden die beteiligten Mailserver; WordPress erfährt davon nichts.

### Einstellungen

Unter der Liste (nur für Administratoren):

- **Einträge löschen nach so vielen Tagen** – Standard 90, bei `0` wird nie gelöscht.
- **Inhalt der E-Mails mitspeichern** – standardmäßig an. Schalte es aus, wenn dir Empfänger, Betreff und Status reichen. Ohne Inhalt protokollierte Mails lassen sich weder lesen noch erneut senden.
- **Alle Einträge löschen** – leert den Verlauf.

### Protokoll aus WP Mail SMTP Pro übernehmen

Gibt es die Protokoll-Tabelle von WP Mail SMTP Pro, bietet ein Hinweis über der Liste **Altes Protokoll übernehmen** an.

- Mails, die Mail Trail schon selbst protokolliert hat, werden ausgelassen.
- Ein zweiter Durchlauf erzeugt keine Dubletten.
- Die Aufbewahrungsfrist gilt auch für übernommene Einträge. Stelle sie vor dem Import auf `0`, wenn du ältere Einträge behalten willst.

## Datenschutz

Je E-Mail speichert Mail Trail: Zeitpunkt, Empfänger, Betreff, Kopfzeilen, Inhalt (abschaltbar, höchstens 500 kB), Dateinamen der Anhänge, Status, Fehlermeldung und das auslösende Plugin oder Theme. Die Anhänge selbst werden **nicht** gespeichert; deshalb verschickt „Erneut senden“ ohne Anhänge.

E-Mails können personenbezogene oder vertrauliche Daten enthalten, etwa Links zum Zurücksetzen des Passworts oder Bestelldetails, und wer den Verlauf öffnen darf, kann sie lesen. Wähle eine Aufbewahrungsfrist, die zu deinen Datenschutzpflichten passt, oder schalte das Speichern des Inhalts ab.

Nichts verlässt deine Seite: keine externen Aufrufe, kein Tracking, keine Telemetrie.

## Für Entwickler

**Anderen Rollen den Verlauf zeigen.** Standard ist die Berechtigung `manage_options`. Einstellungen, Löschen und Import verlangen immer `manage_options`.

```php
add_filter( 'mail_trail_capability', function () {
	return 'manage_woocommerce'; // Shop-Manager dürfen lesen und erneut senden
} );
```

**Bestimmte Mails nicht protokollieren.**

```php
add_filter( 'mail_trail_log_mail', function ( $log, $args ) {
	// $args sind die Argumente von wp_mail(): to, subject, message, headers, attachments.
	if ( false !== strpos( (string) $args['subject'], 'Passwort' ) ) {
		return false;
	}
	return $log;
}, 10, 2 );
```

**So funktioniert es.** Ein später Filter auf `wp_mail` speichert die Mail als „Unbekannt“; `wp_mail_succeeded` und `wp_mail_failed` setzen danach den endgültigen Status.

**Daten.** Eine Tabelle je Seite, `{prefix}mail_trail`, dazu die Optionen `mail_trail_settings`, `mail_trail_db_version` und `mail_trail_import_cutoff`. Der tägliche Cron-Job `mail_trail_cleanup` setzt die Aufbewahrungsfrist um. Wird das Plugin im Backend gelöscht, verschwindet das alles; Deaktivieren lässt den Verlauf bestehen.

**Übersetzungen.** Die Vorlage ist [`languages/mail-trail.pot`](languages/mail-trail.pot). Pull Requests mit weiteren Sprachen sind willkommen.

## Häufige Fragen

**Verschickt oder repariert Mail Trail meine E-Mails?**
Nein. Es protokolliert, was WordPress verschickt. Kommen Mails nicht an, zeigt der Verlauf, ob WordPress sie abgeschickt hat und welcher Fehler zurückkam – der erste Schritt zur Ursache.

**Macht es meine Seite langsamer?**
Jede E-Mail kostet einen Datenbank-Eintrag und eine Aktualisierung. Bei Seitenaufrufen ohne Mailversand läuft nichts.

**Werden Anhänge gespeichert?**
Nur ihre Dateinamen.

**Läuft es auf Multisite?**
Jede Seite bekommt ihre eigene Protokoll-Tabelle. Beim Löschen des Plugins werden die Tabellen aller Seiten entfernt.

**Was passiert mit dem Verlauf, wenn ich das Plugin entferne?**
Deaktivieren behält ihn. Löschen entfernt Tabelle und Einstellungen.

## Stand dieser Version

Version 1.0.0 ist die erste öffentliche Fassung. Sie ist aus einem Plugin entstanden, das in einem produktiven WooCommerce-Shop läuft; diese verallgemeinerte Fassung ist aber neu. Probier sie bitte zuerst auf einer Testseite aus und [melde ein Problem](https://github.com/zvenson/MailTrail/issues), wenn etwas nicht funktioniert.

## Lizenz

GPL-2.0-or-later, siehe [LICENSE](LICENSE).
