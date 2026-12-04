# Halböffentliche Website und persönlicher Gästekreis (ab 2.0)

Der geschützte Modus ist auf einer Konzertwebsite nach dem Update **standardmäßig eingeschaltet**. Bei einer Netzwerkaktivierung bleiben unbeteiligte Blogs ohne Konzertinhalte/-Startseite und ohne eigene Zugangseinstellung öffentlich; ihre vorhandenen Beiträge und Shops werden nicht automatisch gesperrt. Auf einer einzeln aktivierten Website gilt der Schutz sofort. Diese Funktion beschränkt den Zugang technisch. Ob Veranstaltungen rechtlich privat sind, folgt daraus nicht automatisch; das tatsächliche Einladungs- und Veranstaltungskonzept muss dazu passen.

## Einrichtung nach `git pull`

1. Im Plugin-Verzeichnis `git pull --ff-only` ausführen. Plugin auf **rommelfangen.de** aktiv lassen. Bei einer Netzwerkaktivierung gelten die Regeln und Freigaben separat je Website; deshalb für diesen Auftritt die Aktivierung nur auf der Konzertwebsite verwenden.
2. In deren Dashboard **Konzerte → Gästekreis** öffnen. Schutz eingeschaltet lassen. „Gültige Empfehlungen … automatisch freigeben“ bleibt zunächst ausgeschaltet. Öffentlichen Hinweis und Verfahrenshinweis anpassen.
3. Unter `https://rommelfangen.de/?rl_members=1` den Gästezugang öffnen. Bei einer abweichenden Konzertstartseite deren URL mit `?rl_members=1` verwenden. Alternativ eine öffentliche Seite mit `[rommelfangen_access]` anlegen. Die Plugin-Navigation enthält den Gästezugang automatisch.
4. **Vor öffentlichem Betrieb** den unten beschriebenen Uploadschutz und die Cache-Ausnahmen einrichten. Das Plugin kann diese Nginx-Einstellungen nicht selbst installieren.
5. Mailversand mit einer eigenen Testadresse vollständig prüfen: Anfrage → E-Mail bestätigen → im Dashboard freigeben → Zugangsmail → Passwort festlegen → anmelden. `wp_mail` muss zuverlässig über euren eingerichteten Mailweg zustellen. `sent` bedeutet Übergabe an den Mailserver, nicht bestätigte Zustellung.
6. Alle öffentlichen Seiten, Startseitentexte, Navigation, Impressum/Datenschutz und Social-Media-Vorschauen auf Konzertdaten und Ortsangaben prüfen. Das Plugin interpretiert freie Texte nicht automatisch. Caches löschen und die untenstehenden Zugriffsprüfungen durchführen.

## Aufnahme und Newsletter

- Jede Person verwendet ihr eigenes WordPress-Konto und Passwort. Es gibt kein gemeinsames weitergebbares Veranstaltungspasswort und keine versendeten Klartextpasswörter.
- Eine öffentliche Anfrage für den Gästekreis einschließlich Konzertnachrichten schickt zunächst nur einen **48 Stunden gültigen Bestätigungslink**. Die E-Mail-Bestätigung erzeugt eine offene Anfrage; sie gewährt noch keinen Zugang.
- Unter **Konzerte → Gästekreis → Freigabe ausstehend** siehst du Name, E-Mail, Bekanntheitsverhältnis und Empfehlende. **Freigeben** erlaubt den Zugang und verschickt die Zugangsmail. Alle Konten erhalten einen persönlichen Link zum Festlegen des Passworts, auch bereits vorhandene Konten, deren Passwort der Gast nicht kennt. Vorhandene Passwörter bleiben gültig, bis der Gast selbst ein neues speichert. Rollen auf anderen Multisite-Websites bleiben erhalten.
- Unter **Freigegeben → Zugang sperren** wird die Freigabe sofort entzogen, auch bei einer noch aktiven Anmeldung. Andere Websites und das Benutzerkonto bleiben erhalten. **Passwortlink erneut senden** versendet einen neuen direkten Link zum Festlegen des Passworts. Nur der zuletzt erzeugte Passwortlink ist gültig; zuvor verschickte Links werden ersetzt. Bereits gültige Passwörter bleiben unverändert.
- Eine angemeldete, freigeschaltete Person kann im Gästezugang eine E-Mail-Adresse empfehlen. Der erzeugte Link wird von ihr persönlich geteilt; das System mailt die empfohlene Person nicht ungefragt an. Der Link gilt **sieben Tage**, einmalig und nur für diese Adresse. Gesperrte Personen können keine gültigen Empfehlungen mehr ausstellen; ihre noch unbenutzten Links werden ungültig.
- Auch Empfehlungen brauchen standardmäßig deine Freigabe. Optional kann die Aufnahme nach gültiger Empfehlung **und** E-Mail-Bestätigung automatisch erfolgen. Nicht empfohlene Personen benötigen immer deine Freigabe. Den Verfahrenshinweis bei einer Änderung entsprechend anpassen.
- **Ab Version 2.1 gibt es einen gemeinsamen Gästekreis:** Gästeanfrage und Anmeldung für Konzertnachrichten sind derselbe Vorgang. Ein Formular fragt Name, E-Mail und „Woher kennen wir uns?“ ab. Eine gemeinsame Einwilligung, ein E-Mail-Bestätigungslink und deine Freigabe reichen aus. Danach sind persönlicher Zugang und Konzertnachrichten aktiv; es gibt keine zweite Newsletter-Bestätigung und keine zweite Empfängerliste im Backend. Unter **Benachrichtigungen** werden ausschließlich Nachrichten vorbereitet und Versandaufträge verwaltet; die Personenverwaltung liegt unter **Gästekreis**.
- **Bisherige bestätigte Abonnenten direkt aufnehmen:** Unter **Konzerte → Gästekreis** unten **Bisherige Abonnenten in den Gästekreis übernehmen** öffnen. Die angezeigten Kontakte mit dem Button freischalten und Zugangsmails senden. Bis zu 25 Kontakte werden pro Durchlauf aufgenommen; danach bei Bedarf den nächsten Durchlauf ausführen. Alle aufgenommenen Kontakte erhalten einen Link zur Passwortsetzung; vorhandene Passwörter bleiben bis zur eigenen Änderung gültig. Die bisherige Newsletter-Einwilligung bleibt unverändert. Unbestätigte, abgemeldete, bereits freigeschaltete, gesperrte oder abgelehnte Kontakte werden übersprungen. Wiederholtes Absenden verschickt keine doppelten Zugangsmails. Fehlgeschlagene Zugangsmails werden in den Freigaben angezeigt und können dort erneut angefordert werden. Das Update selbst verschickt keine Mails und nimmt keine Personen automatisch auf.
- **Abmelden und sperren betreffen den gesamten Gästekreis:** Der Abmeldelink in Konzertnachrichten und im Gästeportal beendet Nachrichten und Gästezugang gemeinsam. Auch eine Sperrung im Backend stoppt den Versand und entzieht aktiven Sitzungen den Zugang. Bereits vorgemerkte private Konzertmails werden dann übersprungen. Neue Anmeldungen werden ausschließlich durch den gemeinsamen Ablauf aufgenommen. Vor Version 2.1 ausdrücklich ohne Nachrichten freigegebene Konten werden nicht nachträglich ungefragt für E-Mails angemeldet.
- Unbestätigte Gästeanfragen werden nach sieben Tagen bereinigt, abgelaufene Empfehlungen nach weiteren sieben Tagen. Bestätigte Anfragen bleiben zur Bearbeitung bzw. als Freigabenachweis erhalten. Datenschutzexport und -löschung sind über die WordPress-Werkzeuge integriert.

## Blogbeiträge und Anmelde-Benachrichtigungen ab 2.4

Normale WordPress-Blogbeiträge und Blogarchive auf der Konzertwebsite verwenden jetzt dieselbe Gestaltung wie die Konzertseiten: Logo, Navigation, Farben, Schrift, Beitragsbild und Fußbereich. Bestehende Datums-Permalinks bleiben erhalten. Unbeteiligte Blogs einer Multisite behalten ihr eigenes Theme.

Unter **Beiträge → Beitrag bearbeiten → Konzertzuordnung und öffentliche Rückblicke** entweder das zugehörige Konzert wählen oder **„Öffentlicher Rückblick / allgemeiner Beitrag ohne Konzertzuordnung“** aktivieren. Mit Konzertzuordnung wird ein veröffentlichter Blogbeitrag erst öffentlich, wenn das zugeordnete veröffentlichte Konzert in der Vergangenheit liegt. Ein zukünftiges Konzert bleibt auch bei gesetztem Öffentlich-Häkchen geschützt. Ohne Konzertzuordnung wird ein Beitrag nur durch die ausdrückliche öffentliche Freigabe ohne Anmeldung sichtbar; ein altes Veröffentlichungsdatum allein genügt nicht. Zugeordnete Medien folgen diesen Regeln und werden vom vorhandenen Dateiprüfer berücksichtigt. Rückblicke vor der öffentlichen Freigabe auf vertrauliche zukünftige Informationen prüfen.

Für einen bisherigen Blogbeitrag wie **„Toby Beard und Band“** nach dem Update den Beitrag öffnen, das vergangene Konzert zuordnen oder den öffentlichen Rückblick aktivieren und **Aktualisieren** klicken. So bleibt derselbe Link bestehen und der Rückblick erscheint im Konzertdesign.

**E-Mails an die Veranstalter bleiben aktiv:** Unter **Konzerte → Gästekreis → Admin-Benachrichtigung bei neuen Anmeldungen** Aktivierung und Empfängeradresse einstellen; dieselben Einstellungen stehen auch unter **Benachrichtigungen**. Nach Bestätigung einer Gästeanmeldung wird einmalig die eingestellte Adresse benachrichtigt (leer = Website-Adminadresse). Das gilt auch bei automatischer Freigabe einer Empfehlung. Die Mail nennt Namen, Adresse, Bekanntheitsverhältnis, gegebenenfalls Empfehlende und den Freigabestatus. Wiederholte Bestätigungen verschicken keine doppelten Hinweise. Der Status steht bei der Anfrage als **Admin-Mail**; `sent` bedeutet Annahme durch den Mailweg, nicht garantierte Postfachzustellung. Fehlgeschlagene Übergaben werden als `failed` angezeigt. Es werden keine rückwirkenden Anmeldemails für Altbestände verschickt.

## Öffentliche Rückblicke und Anmeldung im Website-Design ab 2.3

Das ausgewählte Haupt-/Footerlogo und Website-Icon sind öffentlich. Veröffentlichte Konzerte mit einem gültigen Beginn in der Vergangenheit können ohne Anmeldung gelesen werden, einschließlich ihrer zugeordneten Bilder, Galerien und Videos. Zukünftige Konzerte, Entwürfe und Konzerte ohne gültigen Beginn bleiben geschützt. Bilder werden anhand von Konzertbild, Designvarianten, Galerie, Videovorschau, Medienzuordnung und eingebetteten Bild-IDs klassifiziert. Ein gleichzeitig für einen zukünftigen Abend verwendetes Bild bleibt vorsichtshalber geschützt; Logos bleiben ausdrücklich öffentlich. Für öffentliche Rückblicke und vertrauliche Vorankündigungen getrennte Dateien verwenden. Nicht zugeordnete Uploads werden nicht automatisch veröffentlicht. Die operative private Adresse bleibt auch bei vergangenen Konzerten geschützt; öffentliche Rückblicktexte separat prüfen.

Anmeldung, Passwortvergabe, Zurücksetzung, Fehlerhinweise und Bestätigungsseiten verwenden Logo, Farben, Schriften und Gestaltung der Konzertwebsite. Die Formulare laufen weiter über den originalen WordPress-Anmeldecontroller und seine üblichen URLs (`wp-login.php`); dadurch bleiben die Passwort-/Cookie-Prüfungen, Einmal-Links und Authentifizierungshooks erhalten. Es gibt keinen zweiten, selbst implementierten Passwortmechanismus. Bestehende Sicherheits-/2FA-Erweiterungen bleiben eingebunden und sollten wie üblich nach einem Update auf dem tatsächlichen System mitgeprüft werden.

**Gezielte WP-2FA-Ausnahme ab 2.4.2:** Freigeschaltete Abonnenten und Kunden ohne zusätzliche Rechte benötigen auf der Konzertwebsite nur E-Mail und Passwort. Die Ausnahme wird bei jeder Anmeldung anhand der aktuellen Freigabe und Netzwerkrechte geprüft; sie gilt nicht für unbestätigte, ausstehende, gesperrte oder abgelehnte Anfragen. Administratoren, Redaktion, Shop-Verwaltung, Superadmins und Gäste mit erweiterten Rechten auf einer anderen Netzwerkwebsite behalten 2FA. Es werden weder Netzwerk-Rollen aus den 2FA-Richtlinien ausgeschlossen noch gespeicherte 2FA-Geheimnisse oder Verfahren gelöscht. Die Integration ist für **WP 2FA 4.3.0** geprüft; andere 2FA-Erweiterungen werden nicht verändert. Nach dem Update eine eventuell bereits offene 2FA-Abfrage schließen und die Anmeldung neu beginnen.

**Verständliche Passwortmeldungen:** Die normale Passwortbenachrichtigung an die Website-Verwaltung bleibt erhalten. Bei freigeschalteten Gästen nennt sie Name, E-Mail und Website sowie einen Link zur Gästeverwaltung. Sie beschreibt ausdrücklich eine Passwortsetzung oder -änderung und keine neue Anmeldung. Empfänger und bestehende Benachrichtigungen bei bestätigten Gästeanmeldungen bleiben unverändert.

**Multisite und Passwortlinks ab 2.4.1:** Formulare und Wiederherstellungsmails verwenden die aktuelle Konzertdomain, auch wenn WordPress sonst die Hauptdomain des Netzwerks verwendet oder WooCommerce auf die geschützte Kontoseite verlinkt. Bereits verschickte fehlerhafte Links werden nicht repariert: nach dem Update einen frischen Link über **Passwortlink erneut senden** verschicken. Beim bekannten Setup ist `COOKIE_DOMAIN` bereits leer; dafür ist keine Änderung erforderlich. Das Passwort gilt wie bisher für das gesamte WordPress-Benutzerkonto im Netzwerk. Das Update verschickt selbst keine Mails. Die bisherigen Standardanweisungen in gespeicherten Mailvorlagen werden gezielt korrigiert; eigene Texte bleiben erhalten.

**Bestehenden Nginx-Uploadschutz ergänzen:** Im internen `location = /_rl_member_auth` den unten gezeigten dedizierten `SCRIPT_FILENAME`/`SCRIPT_NAME` verwenden und `fastcgi_param HTTP_X_RL_MEDIA_URI $request_uri;` ergänzen. Danach Nginx nach erfolgreichem `nginx -t` neu laden. Erst damit kann WordPress die tatsächlich angefragte Datei prüfen und öffentliche Logos/Rückblickmedien ohne Anmeldung freigeben. Die vollständige Konfiguration weiter unten enthält diese Zeile bereits. Den Header immer aus `$request_uri` setzen; keinen vom Browser angelieferten Header übernehmen. Geschützte Dateien erfordern weiterhin eine freigeschaltete Sitzung. Alternative Domains und Caches weiterhin nach Anleitung absichern. Unbekannte Dateivarianten bleiben gesperrt.

## Zugangsmail und Anmeldung ab Version 2.2

Unter **Konzerte → Gästekreis → Zugangsmail bearbeiten** lassen sich Betreff, Button und drei Textvorlagen bearbeiten: neue Konten mit Passwortsetzung, vorhandene Konten mit optionaler Passwortsetzung und erneuter Versand mit direktem Passwortlink. Die Standardtexte erläutern den privaten Veranstaltungsrahmen, persönlich bekannte und eingeladene Gäste sowie Empfehlungen. Eine Freischaltung wird ausdrücklich von der persönlichen Einladung zu einem konkreten Abend unterschieden.

Die Vorlagen unterstützen `{Anrede}`, `{Vorname}`, `{Name}`, `{Email}`, `{Website}`, `{Gaestezugang}` und `{Zugangslink}`. Absätze bleiben erhalten; HTML wird entfernt. Der passende Zugangsbutton samt Textlink wird immer automatisch ergänzt. Leere Felder verwenden den Standardtext. Änderungen an den Vorlagen versenden keine Nachrichten und ändern keine bestehenden Passwörter. Die Einstellungen gelten je Multisite-Website getrennt.

Neue Gäste erhalten die Rolle **Abonnent**, keine Verwaltungsrechte. Nach Anmeldung gelangen sie zur Konzertwebsite bzw. einem gültigen Frontend-Ziel wie ihrem Warenkorb. Auf der Konzertwebsite werden Dashboard und WordPress-Werkzeugleiste für normale Gäste gesperrt/ausgeblendet. Notwendige Formular- und AJAX-Endpunkte bleiben erreichbar. Bestehende Administrator-, Redaktions- und Shop-Verwaltungsrechte werden nicht entzogen. Passwortsetzung und Anmeldung verwenden den WordPress-Anmeldecontroller, ab Version 2.3 im Design der Konzertwebsite.

Bei einer persönlichen Empfehlung fragt das Formular zusätzlich **„Woher kennst du diese Person?“** ab. Das Bekanntheitsverhältnis und die empfehlende Person werden in der Gästeanfrage gespeichert und bei der Freigabe angezeigt; die Angabe bleibt auch nach Ablauf/Bereinigung des Empfehlungslinks nachvollziehbar. Sie erscheint nicht öffentlich. Die Angaben sind im Datenschutzexport enthalten.

## Welche Inhalte schützt das Plugin?

Im geschützten Modus sehen nur freigegebene, angemeldete Gäste sowie Website-Administratoren/Shop-Verwalter:

- zukünftige Konzertdetails mit Ort, Datum, Konzertbildern und Galerien (veröffentlichte vergangene Konzerte und ihre zugeordneten Medien sind öffentlich);
- Beiträge/Stories und Gästestimmen, damit Rückblicke keine Orts- oder Veranstaltungsdetails verraten;
- Ticketshop, Produkte, Warenkorb, Kasse, WooCommerce-Kontoseiten/Bestellansichten, Wartelistenanmeldung und Kalenderdownloads;
- entsprechende WordPress-REST-Abfragen, Suchergebnisse, Feeds, oEmbed und WooCommerce-Store-API-Anfragen.

Die Startseite zeigt Gästen einen Zugangshinweis sowie freigegebene allgemeine Text-/Über-uns-/FAQ-Bereiche und das Anfrageformular. Künftige Konzerte, Stories ohne sichere Zuordnung, Gutschein- und Ticketbereiche sind ausgeblendet. Vergangene Konzerte können als Highlight und Rückblicke erscheinen. Nicht freigegebene Bilder verwenden eine Bühnenillustration als Ersatz. Normale **Seiten** bleiben öffentlich: dort nur ausdrücklich öffentliche Inhalte pflegen. Eingebettete externe Videos, fremde Plugins und eigene HTML-Links benötigen eine gesonderte Prüfung.

Der Kauf erfordert Anmeldung und Freigabe. Als Rechnungs-E-Mail muss die freigeschaltete Konto-Adresse verwendet werden, damit Buchungsinformationen nicht an beliebige Dritte gesendet werden. Mehrere Konzerte können weiterhin gemeinsam im Warenkorb gekauft werden. Zahlungsrückmeldungen von PayPal werden durch diese Seitensperre nicht blockiert.

## Nginx: hochgeladene Dateien schützen

Für deine bestätigte **Blog-ID 8** gibt es eine [direkt passende Anleitung mit vollständigen Befehlen](NGINX-ROMMELFANGEN.md).

**Dieser Schritt ist zwingend, wenn Uploads vertrauliche Informationen enthalten.** WordPress allein kann direkte Dateien unter `/wp-content/uploads/…` nicht sperren. Das gilt auch für Vorschaubilder, PDFs, Videos und auf anderen Domains erreichbare Kopien. Bereits öffentlich heruntergeladene Dateien lassen sich nachträglich nicht zurückholen.

### 1. Upload-Verzeichnis der richtigen Multisite-Website feststellen

Auf deinem Server:

```sh
cd /var/www/html
wp eval '$u=wp_upload_dir(); echo "Blog-ID: ".get_current_blog_id().PHP_EOL."Upload-Pfad: ".$u["basedir"].PHP_EOL."Upload-URL: ".$u["baseurl"].PHP_EOL;' --url=https://rommelfangen.de --allow-root
nginx -V 2>&1 | grep -- --with-http_auth_request_module
```

Für eine Unterwebsite ist der Pfad normalerweise `/wp-content/uploads/sites/ID/`. Bei der Hauptwebsite kann es das gemeinsame `/wp-content/uploads/` sein; ältere Multisites können `/files/` bzw. `blogs.dir` verwenden. **Die tatsächliche Ausgabe verwenden.** Nicht versehentlich das gemeinsame Upload-Verzeichnis aller anderen Websites sperren. Wenn öffentliche und private Dateien dasselbe Verzeichnis verwenden, zunächst einen getrennten privaten Ablageort bzw. eine genaue Schutzregel einrichten.

### 2. Beispiel für Nginx mit PHP 8.4-FPM

Beide `location`-Blöcke in die zuständigen HTTPS-`server`-Blöcke aufnehmen. `ID` durch die tatsächliche numerische Blog-ID ersetzen. Root-Pfad und FPM-Socket müssen zu deiner Installation passen. Der `/sites/ID/`-Block muss **auf allen virtuellen Hosts stehen, die dasselbe Dateiverzeichnis ausliefern**; sonst könnte eine andere Domain den Zugriff umgehen. Die interne Autorisierung wird immer auf die Konzertwebsite gerichtet.

```nginx
# Beispiel: ID durch echte Blog-ID ersetzen; ggf. Legacy-Pfade ebenfalls absichern.
location ^~ /wp-content/uploads/sites/ID/ {
    root /var/www/html;
    satisfy all;
    auth_request /_rl_member_auth;
    expires off;
    add_header Cache-Control "private, no-store" always;
    add_header X-Content-Type-Options nosniff always;
    # Uploads ausschließlich als Daten ausliefern, niemals als PHP ausführen.
    types {
        image/jpeg jpg jpeg;
        image/png png;
        image/svg+xml svg;
        image/gif gif;
        image/webp webp;
        image/avif avif;
        video/mp4 mp4;
        video/webm webm;
        audio/mpeg mp3;
        application/pdf pdf;
    }
    default_type application/octet-stream;
    add_header Content-Disposition "inline" always;
    try_files $uri =404;
}

location = /_rl_member_auth {
    internal;
    auth_request off;
    include fastcgi_params;
    fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    fastcgi_pass_request_body off;
    fastcgi_cache off;
    fastcgi_intercept_errors off;
    fastcgi_param CONTENT_LENGTH "";
    fastcgi_param SCRIPT_FILENAME /var/www/html/wp-content/plugins/wohnzimmerkonzerte/includes/media-authorize.php;
    fastcgi_param SCRIPT_NAME /wp-content/plugins/wohnzimmerkonzerte/includes/media-authorize.php;
    fastcgi_param REQUEST_URI /?rl_media_auth=1;
    fastcgi_param QUERY_STRING rl_media_auth=1;
    fastcgi_param HTTP_HOST rommelfangen.de;
    fastcgi_param SERVER_NAME rommelfangen.de;
    fastcgi_param HTTPS on;
    fastcgi_param HTTP_COOKIE $http_cookie;
    fastcgi_param HTTP_X_RL_MEDIA_URI $request_uri;
}
```

Das Beispiel erlaubt als eingebettete Inhalte nur die aufgeführten Bild-/Audio-/Video-/PDF-Endungen. Weitere benötigte Formate ausdrücklich ergänzen; ausführbare Uploads weiterhin niemals an PHP weiterreichen. HTML-Dateien werden nicht als aktive Dokumente ausgeliefert; SVG-Logos nur aus vertrauenswürdigen Quellen verwenden. Den Autorisierungsblock in einer gemeinsamen Include-Datei zu halten vermeidet Unterschiede zwischen Domains. Bei einem vorhandenen FPM-Rollback den Socket auch hier anpassen.

Vorher Nginx-Konfiguration sichern, dann prüfen und laden:

```sh
nginx -t && systemctl reload nginx
```

Der dedizierte PHP-Einstieg verweigert den Zugriff auch dann, wenn das Plugin deaktiviert ist. Die WordPress-PHP-Endpunkte müssen weiterhin erreichbar sein; `/_rl_member_auth` selbst darf nur intern aufgerufen werden. Der WordPress-Endpunkt `?rl_media_auth=1` antwortet für geschützte Dateien ohne freigeschaltete Sitzung mit **401**, mit Sitzung **204**; für gezielt freigegebene öffentliche Medien ist **204** auch ohne Anmeldung erlaubt. Er gibt keine personenbezogenen Daten zurück. Fällt WordPress oder das Plugin aus, muss die Upload-Auslieferung gesperrt bleiben.

### 3. Cache, alternative URLs und bestehende Veröffentlichungen

- Nginx `fastcgi_cache`/`proxy_cache`, WordPress-Seitencache und CDN für die gesamte Konzertwebsite und die privaten Upload-Pfade **deaktivieren bzw. umgehen**. `DONOTCACHEPAGE`, `Cache-Control` und `Vary: Cookie` im Plugin helfen, ersetzen aber keine vorgelagerten Regeln. Private Seiten oder Dateien dürfen nicht allein nach URL gecacht werden.
- Alle bisherigen Seiten-, REST-, Sitemap-, Bild- und CDN-Caches leeren. SEO-Plugins mit eigenen gespeicherten XML-Sitemaps anschließend neu erzeugen; geschützte Posttypen und Taxonomien dort zusätzlich ausdrücklich ausschließen. Eigene SEO-/Such-/GraphQL-Erweiterungen sind nicht pauschal abgesichert und müssen geprüft oder deaktiviert werden.
- Auch alternative Domains, HTTP, `www`, direkte Origin-Adressen, Bildoptimierer/WebP-/AVIF-Kopien, Offload-/S3-Buckets, `/files/`-Legacy-Weiterleitungen und Backups prüfen. Kein ungeschützter alternativer Dateipfad darf bestehen.
- Extern eingebettete Videos oder Bilder behalten die Zugriffsregeln ihres Anbieters. Für vertrauliche Medien geschützte eigene Uploads oder einen tatsächlich privaten Videodienst verwenden.
- Bereits veröffentlichte Suchmaschinen-Treffer, Social-Media-Vorschauen und heruntergeladene Kopien erfordern separate Bereinigung. Eine Passwortsperre löscht diese Kopien nicht.

## Abnahme vor dem Einsatz

Mit einem privaten Browserfenster ohne Anmeldung prüfen:

1. Startseite zeigt allgemeine Texte und Zugangshinweis, keine zukünftigen Künstlernamen, Termine oder Ortsdetails; vergangene Konzerte und ihre Bilder sind öffentlich. Normale Seiten gezielt prüfen.
2. Direkter Konzertlink, Produktlink, Shop, Warenkorb und Kalenderlink zeigen keine Details. `/wp-json/wp/v2/rl_concert`, `/wp-json/wp/v2/media`, `/wp-json/wp/v2/search?search=…` sowie `/wp-json/wc/store/v1/products` und `/wp-json/wc/store/v1/cart` liefern keine privaten Daten.
3. Eine vollständige Bild-/PDF-/Video-URL direkt aufrufen: Zugriff auf zukünftige/geschützte Medien ohne Anmeldung verweigert, auch auf anderen Domains und mit angehängten Parametern. Öffentliches Logo und Rückblickbilder dagegen auch ohne Anmeldung abrufbar. Nach Anmeldung derselbe Link erreichbar; nach Sperrung erneut verweigert. Browsercache zuvor leeren.
4. Ein normales bestehendes WordPress-Konto ohne Freigabe erhält ebenfalls keine Informationen.
5. Eigene Testperson anfragen, E-Mail bestätigen und manuell freigeben: vorher kein Zugang, nach Passwortsetzung Zugang. Auf einer anderen Multisite-Unterwebsite entsteht dadurch keine Freigabe.
6. Empfehlung nur für passende Adresse verwenden, zweiten Aufruf und abgelaufenen Link prüfen. Ohne aktivierte Automatik bleibt die Anfrage offen.
7. Ein bisheriger Newsletterkontakt ohne Freigabe bekommt keine privaten Ankündigungen; nach direkter Übernahme ist kein zweiter Bestätigungslink nötig. Nach Sperrung eines freigegebenen Kontakts werden auch bereits vorgemerkte Nachrichten übersprungen.
8. Eine Testbuchung mit Konto-Adresse und mehreren Konzerten einschließlich Überweisung/PayPal prüfen; keine echten Belastungen für Tests auslösen.

Die automatisierten Prüfungen in `tests/access.php` ergänzen die bestehenden Multisite-/Shoptests. Die Nginx-/CDN-Abnahme muss auf dem tatsächlichen Server erfolgen.

## Rücknahme

Ein Rückwechsel auf eine Plugin-Version vor 2.0 entfernt die Anwendungssperre. Daher bei einem technischen Problem die Website zunächst serverseitig auf Wartung oder einen zusätzlichen Zugangsschutz setzen. Das gezielte Ausschalten unter **Konzerte → Gästekreis** macht Konzertseiten und Shop wieder öffentlich. Weder Plugin-Deaktivierung noch ein altes Git-Checkout sind ein datenschutzneutraler Rollback. Daten und Freigaben werden beim Update nicht gelöscht.
