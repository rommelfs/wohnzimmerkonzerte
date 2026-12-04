# Rommelfangen Living Room Concerts

Eigenständiges WordPress-Plugin für Wohnzimmerkonzerte, nach dem Installationsprinzip von [taka-platform](https://github.com/rommelfs/taka-platform). Das Repository wird direkt nach **`wp-content/plugins/wohnzimmerkonzerte`** geklont und dort mit **`git pull --ff-only`** aktualisiert. Es funktioniert auf einer Einzelwebsite und in WordPress Multisite.

## Erkennbarer Mailabsender ab 2.4.3

Der Standard-Absendername lautet **Rommelfangen Living Room Concerts**, auch für WordPress-Passwortmails der Konzertwebsite. Eigene Absendernamen bleiben in den Nachrichteneinstellungen bearbeitbar. Gäste melden sich unter **Ausloggen** in der Navigation oder im Gästezugang aus ihrer Sitzung ab; ihre Freigabe und Konzertnachrichten bleiben dabei bestehen.

## Gäste ohne 2FA und verständliche Passwortmeldungen ab 2.4.2

Persönlich freigeschaltete Gäste mit den Rollen Abonnent oder Kunde melden sich auf der Konzertwebsite mit E-Mail und Passwort an, ohne WP-2FA-Abfrage oder verpflichtende Einrichtung. Konten mit erweiterten Rechten auf irgendeiner Multisite-Website behalten 2FA; andere Websites sind von der Ausnahme nicht betroffen. Gespeicherte 2FA-Verfahren werden nicht entfernt. Passwortmeldungen an die Website-Verwaltung nennen Name und E-Mail des Gastes und unterscheiden Passwortaktionen von neuen Anmeldungen.

## Passwortvergabe und Multisite-Anmeldung ab 2.4.1

Alle freigeschalteten Gäste erhalten einen direkten Link zum Festlegen ihres Passworts, auch bei bereits vorhandenen Konten ohne bekanntes Passwort. Anmeldung und Passwortwiederherstellung bleiben auf der Konzertdomain; WooCommerce und die Multisite-Hauptdomain unterbrechen den Ablauf nicht mehr. Bestätigungsseiten behalten die gewählten Konzertfarben auch bei überschreibenden Theme-Stilen. Für bereits freigeschaltete Gäste unter **Konzerte → Gästekreis → Freigegeben → Passwortlink erneut senden** einen frischen Link versenden. Vorhandene Passwörter bleiben gültig, bis Gäste selbst ein neues speichern.

## Blogdesign und Anmeldehinweise ab 2.4

Blogbeiträge erhalten das Konzertdesign. Im Beitragseditor steuern Konzertzuordnung bzw. die ausdrückliche Freigabe als öffentlicher Rückblick die Sichtbarkeit. Zukünftige Informationen bleiben geschützt. Benachrichtigungen nach bestätigten Gästeanmeldungen verwenden die konfigurierte Empfängeradresse und erfolgen auch bei automatischer Freigabe einer Empfehlung. [Einrichtung und Bedienung](docs/PRIVATE-ACCESS.md).

## Öffentliche Rückblicke und gestaltete Anmeldung ab 2.3

Logo, vergangene Konzerte und zugeordnete Rückblickmedien sind öffentlich; zukünftige Konzertinformationen bleiben geschützt. Anmeldung, Passwortvergabe und Passwortzurücksetzung erscheinen im Design der Konzertwebsite. Die sichere WordPress-Kontoverwaltung und ihre Authentifizierungshooks bleiben bestehen. **Bei bereits eingerichtetem Nginx-Uploadschutz den aktualisierten internen Autorisierungsblock aus [der Anleitung](docs/PRIVATE-ACCESS.md) übernehmen**, damit öffentliche Medien auch serverseitig freigegeben werden.

## Bearbeitbare Zugangsmails ab 2.2

Unter **Konzerte → Gästekreis → Zugangsmail bearbeiten** Betreff, Button und Texte für neue/vorhandene Konten sowie erneuten Versand anpassen. Die Standardmail beschreibt den privaten Veranstaltungsrahmen und persönliche Empfehlungen. Empfehlungen speichern auch das angegebene Bekanntheitsverhältnis. Normale Gäste bleiben nach Anmeldung auf der Konzertwebsite; Dashboard und WordPress-Werkzeugleiste sind für sie gesperrt bzw. ausgeblendet. Administratoren behalten ihre Rechte.

## Ein Gästekreis ab 2.1

Gästeanfrage und Konzertnachrichten verwenden eine gemeinsame Anmeldung: Formular mit Bekanntheitsverhältnis → E-Mail bestätigen → Freigabe → persönlicher Zugang und Nachrichten. Eine zweite Newsletter-Anmeldung entfällt. Abmeldung beendet Nachrichten und Zugang gemeinsam. Bereits bestätigte Abonnenten können unter **Konzerte → Gästekreis** direkt übernommen werden (bis zu 25 je Durchlauf); dabei erhalten sie ihre persönliche Zugangsmail. Bestehende Passwörter und Newsletter-Einwilligungen bleiben erhalten.

## Persönlicher Gästekreis ab 2.0

**Nach dem Update standardmäßig geschützt:** Konzertdetails, Stories, Kalender und Ticketshop erfordern ein persönlich freigeschaltetes Konto. Anfragen und Empfehlungen werden unter **Konzerte → Gästekreis** verwaltet; Die Anmeldung umfasst Gästezugang und Konzertnachrichten. Bestehende Konten und Newsletterkontakte werden nicht automatisch freigeschaltet.

**Vor Einsatz erforderlich:** [Einrichtung, Uploadschutz für Nginx und Abnahme](docs/PRIVATE-ACCESS.md). Statische Dateien und vorgelagerte Caches brauchen zusätzlich eine Serverkonfiguration. Ein Zugangsschutz allein begründet rechtlich keine private Veranstaltung.

## Funktionen

- Eigene Konzertverwaltung mit Beginn, Einlass, Ortsangabe und Ticketprodukt.
- Startseite per `[rommelfangen_homepage]`: nächstes Konzert als Highlight, andernfalls letzter Abend. Kommende Konzerte, Stories und Gästestimmen direkt erreichbar.
- Eigene responsive Vorlagen für die Konzertstartseite, Konzertdetails und das Konzertarchiv. Ein zusätzliches Konzert-Theme ist nicht erforderlich. Das vorhandene Theme gestaltet normale Beiträge und Seiten; Warenkorb und Kasse können optional das Konzertdesign verwenden.
- Ticketverkauf und Bestandsverwaltung über WooCommerce, PayPal Payments und Überweisung.
- WooCommerce-Rabattcodes sowie PW WooCommerce Gift Cards für Geschenkgutscheine mit Restguthaben.
- Konzertbenachrichtigungen mit freiwilliger Anmeldung, Double-Opt-in, Abmeldung und WooCommerce-Kundenanbindung. Bearbeitbare HTML-Mails mit Bildern, Links und Textalternative, persönlichen Platzhaltern und einstellbarem Absender zu kommenden und vergangenen Konzerten. Versand über den vorhandenen WordPress-Mailweg, ohne Newsletter-Dienst.
- Galerien, Videos, Stories, Tags und Social-Media-Links. Ohne Inhalte erscheinen passende Leerzustände und eine eigene Bühnenillustration.
- Einstellungen, Konzerte und Ticketzuordnungen beziehen sich auf die aktuelle Website. Website-Einstellungen bleiben beim Themewechsel erhalten.

## Konzertbetrieb

Ab Version 1.6: Konzertübersicht mit Gästeliste, CSV und Einlassstatus, gezielte Bestellermails, private Buchungsinformationen nach Zahlung, Überweisungsfristen, eigene Wartelisten und Kalenderdownloads. [Betriebsabläufe](docs/KONZERTBETRIEB.md) · [Arbeitskatalog und Abnahmen](docs/ARBEITSKATALOG.md).

## Website im Backend gestalten

Ab Version 1.2 unter **Einstellungen → Rommelfangen Concerts** Marke, Farben, Schriften, Bilder, Navigation und sämtliche Plugin-Beschriftungen bearbeiten. Startseitenbereiche lassen sich hinzufügen, ausblenden und per Ziehen oder Tasten sortieren. **Über uns** und **Vergangene Konzerte** sind vorbereitet. Jedes Konzert hat getrennte Design-/Bildoptionen vor und nach dem Konzertbeginn.

Der eigene Ticketshop wählt den nächsten Abend bzw. das übergebene Konzert vor und verwendet einen gemeinsamen WooCommerce-Warenkorb für Tickets mehrerer Konzerte. Über **Tickets** ist er sofort erreichbar. Für eine eigene Shop-Seite `[rommelfangen_tickets]` verwenden und diese in den Einstellungen auswählen. Warenkorb und Kasse können dasselbe Konzertdesign verwenden.

**[Bedienungsanleitung für Website-Editor und Ticketshop](docs/WEBSITE-EDITOR.md)**

## Installation in deiner bestehenden Multisite

Die vollständige Anleitung einschließlich Domainzuordnung, GitHub-Zugriff, Einrichtung ohne WP-CLI und Migration steht unter **[Multisite installieren und aktualisieren](docs/MULTISITE.md)**.

Voraussetzungen: Netzwerkadministrator-Zugang, SSH und Git auf dem Host, PHP 8.2+, WordPress 7.0+, MySQL/MariaDB und HTTPS. WordPress und Drittanbieter-Erweiterungen werden separat verwaltet.

Nach eingerichteter Website und GitHub-Zugriff:

```sh
cd /pfad/zur/multisite/wp-content/plugins
git clone git@github.com:rommelfs/wohnzimmerkonzerte.git wohnzimmerkonzerte
cd /pfad/zur/multisite

# Nur fehlende Erweiterungen installieren; bestehende Installationen weiterverwenden.
wp plugin install woocommerce woocommerce-paypal-payments pw-woocommerce-gift-cards
wp plugin activate woocommerce --url=https://rommelfangen.de
wp plugin activate wohnzimmerkonzerte --url=https://rommelfangen.de
wp plugin activate woocommerce-paypal-payments pw-woocommerce-gift-cards --url=https://rommelfangen.de
```

Im Dashboard von **rommelfangen.de** eine Seite mit `[rommelfangen_homepage]` veröffentlichen. Unter **Einstellungen → Lesen** als statische Startseite auswählen. Unter **Einstellungen → Rommelfangen Concerts** Social-Media-, Gutschein- und rechtliche Links eintragen. Das vorhandene Theme bleibt aktiv; kein Theme-Verzeichnis kopieren und keine Dateien nach dem Update synchronisieren.

Die Aktivierung erfolgt gezielt pro Website. Eine bewusste Netzwerkaktivierung ist ebenfalls möglich; dann ist die Konzertverwaltung auf allen Websites verfügbar. Für euren einzelnen Konzertauftritt ist die Aktivierung nur auf rommelfangen.de vorgesehen.

## Updates

```sh
cd /pfad/zur/multisite/wp-content/plugins/wohnzimmerkonzerte
git status --short
git pull --ff-only
```

Zuvor Dateien und Datenbank sichern, Änderungen auf der Testwebsite prüfen. Bei lokalen Codeänderungen zuerst vergleichen und committen; bei Fehlern abbrechen, keine erzwungenen Resets. Bei aktiviertem Cache anschließend den Website-Cache leeren.

Das Plugin prüft benötigte Weiterentwicklungen seiner URL-Regeln pro Website automatisch beim nächsten Laden. Nach einem normalen Update ist keine erneute Aktivierung nötig. Für Konzertbenachrichtigungen legt es drei eigene Tabellen pro Website an; es verändert weder die Netzwerk-Konfiguration noch `.htaccess`.

Konzerte, Bestellungen, Einstellungen, Uploads, Zugangsdaten sowie TAKA und andere Plugins liegen außerhalb dieses Repositorys. WordPress, WooCommerce und Erweiterungen weiterhin separat aktualisieren. Alle Websites, die dieses Plugin aktiv verwenden, erhalten dieselbe Codeversion.

## Redaktion und Verkauf

Siehe **[Betrieb, Tickets, Gutscheine und Abnahme](docs/BETRIEB.md)**. WooCommerce-Einrichtung, Zahlungskonten und echte Buchungstests vor dem Livegang abschließen. Das Plugin baut auf den vorhandenen WooCommerce-Zahlungs- und Gutschein-Erweiterungen auf; diese sind nicht im Repository enthalten.

## Wechsel vom ursprünglichen Repository-Aufbau

Version 1.0 lag im WordPress-Hauptverzeichnis und enthielt `wohnzimmer-core` plus das Theme `wohnzimmer`. **Bei einer bereits installierten Version 1.0 zunächst die [Migration](docs/MULTISITE.md#wechsel-von-version-10) durchführen; im alten Root-Checkout noch kein `git pull` ausführen.** Die neue Version liegt ausschließlich im Plugin-Verzeichnis. Konzertdaten und Ticketprodukt-IDs bleiben erhalten.

## Prüfung

```sh
# Im Plugin-Repository, ohne WordPress:
php tests/selection.php
find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;

# Nur auf einer isolierten WordPress-Testinstallation:
wp eval-file wp-content/plugins/wohnzimmerkonzerte/tests/wordpress.php --url=https://test.example.test
```

GitHub Actions prüft PHP-Syntax, Highlight-Auswahl und Multisite-Isolation. Die Multisite-Testanleitung steht in [tests/MULTISITE.md](tests/MULTISITE.md). Externe Zahlungen und E-Mail-Zustellung werden dabei nicht durchgeführt.

Ab Version 1.7 stehen im Konzert eigene Ankündigungs-/Rückblicktexte, kurze Seitentitel mit Untertitel, eine sortierbare Fotogalerie und lokale Videos mit Vorschaubild bereit. Allgemeine Website-Texte sind auch für Redakteure unter **Konzerte → Website-Texte** zugänglich. Details und die Trennung von Titelbildern und Galerie beschreibt [WEBSITE-EDITOR.md](docs/WEBSITE-EDITOR.md).

Ab Version 1.8 genügt der Bestätigungslink aus der Newsletter-Mail; der zusätzliche Klick auf der Website entfällt. Für offene Anmeldungen gibt es ab Version 1.8.1 eine automatische einmalige Erinnerung nach einer Stunde und für abgeschlossene Anmeldungen eine einstellbare Admin-Mail. Passende bereits offene Einträge werden ebenfalls erinnert, aber nicht automatisch bestätigt. Die Abläufe und Fristen stehen in [BETRIEB.md](docs/BETRIEB.md).
