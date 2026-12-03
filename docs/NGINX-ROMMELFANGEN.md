# Nginx für rommelfangen.de: öffentliche Rückblicke und private kommende Konzerte

Für die bestätigte Installation: WordPress `/var/www/html`, Konzertwebsite **Blog-ID 8**, Uploads `/wp-content/uploads/sites/8/`, PHP 8.4-FPM. Die Regeln ersetzen ältere Upload-Schutzregeln dieser Website. Andere Upload-Verzeichnisse werden nicht gesperrt.

## 1. Update und Sicherung

```bash
cd /var/www/html/wp-content/plugins/wohnzimmerkonzerte
git pull --ff-only

test -f includes/media-authorize.php
ls -l /run/php/php8.4-fpm.sock
nginx -V 2>&1 | grep -- --with-http_auth_request_module
cp -a /etc/nginx "/root/nginx-backup-$(date +%Y%m%d-%H%M%S)"
```

Das Update muss `includes/media-authorize.php` enthalten. Der FPM-Socket und das Nginx-Modul müssen vorhanden sein. Das Plugin muss auf rommelfangen.de aktiv bleiben.

## 2. Gemeinsame Regeln anlegen

```bash
mkdir -p /etc/nginx/snippets
cat > /etc/nginx/snippets/rommelfangen-media.conf <<'NGINX'
location ^~ /wp-content/uploads/sites/8/ {
    root /var/www/html;
    satisfy all;
    auth_request /_rl_member_auth;
    expires off;
    add_header Cache-Control "private, no-store" always;
    add_header X-Content-Type-Options nosniff always;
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
NGINX
```

Die abschließenden Anführungszeichen bei `<<'NGINX'` bewusst beibehalten: `$uri`, `$request_uri` und `$http_cookie` müssen unverändert in der Nginx-Datei stehen.

## 3. In die virtuellen Hosts einbinden

Konfigurationsdateien und Hostnamen anzeigen:

```bash
nginx -T 2>/dev/null | grep -nE '# configuration file|server_name|root '
```

Innerhalb des bestehenden HTTPS-`server { ... }`-Blocks für rommelfangen.de einfügen, außerhalb anderer `location`-Blöcke:

```nginx
include /etc/nginx/snippets/rommelfangen-media.conf;
```

**Auch auf allen anderen Hosts einbinden, die `/var/www/html` und damit diese Dateien ausliefern**, beispielsweise kan.so. Sonst könnten private Medien über eine andere Domain erreichbar bleiben. Reine HTTP→HTTPS-Weiterleitungen dürfen bestehen bleiben; jeder Host, der Dateien tatsächlich ausliefert, braucht den Schutz. Bestehende PHP-/WordPress-Regeln beibehalten.

Ältere `location`-Blöcke für `/wp-content/uploads/sites/8/` und `/_rl_member_auth` durch den Include ersetzen, nicht doppelt eintragen. Der dedizierte PHP-Dateiprüfer und der URI-Header sind beide notwendig. Der Prüfer verweigert den Zugriff auch bei deaktiviertem Plugin; ein allgemeiner `index.php`-Aufruf wäre dafür ungeeignet.

## 4. Prüfen und laden

```bash
nginx -t && systemctl reload nginx
```

Nur bei erfolgreicher Prüfung wird neu geladen. Vorhandene WordPress-, Nginx- und CDN-Caches anschließend leeren. Für die Konzertwebsite und ihre privaten Medien darf kein vorgelagerter Cache angemeldete Inhalte öffentlich wiederverwenden. Die Dateiregel setzt deshalb auch bei öffentlichen Rückblicken bewusst `no-store`.

## 5. Verhalten prüfen

In einem privaten Browserfenster ohne Anmeldung:

- Logo und Bilder veröffentlichter vergangener Konzerte laden.
- Zukünftige Konzerte erscheinen nicht, auch nicht unter direkten Konzertlinks.
- Eine kopierte direkte URL eines zukünftigen Bildes liefert keinen Dateiinhalt.
- Dieselbe geschützte Datei wird nach Anmeldung mit einem freigeschalteten Gastkonto erreichbar.
- Die geschützte Datei bleibt auf anderen Domains desselben Servers ohne Anmeldung gesperrt.

WordPress entscheidet anhand der Logoauswahl und Konzertzuordnung. Unbekannte bzw. gleichzeitig für ein zukünftiges Konzert verwendete Dateien bleiben geschützt; das ausdrücklich ausgewählte Logo ist öffentlich. Originale und von WordPress registrierte Bildgrößen werden berücksichtigt. Eigene Bildoptimierer-/CDN-Kopien brauchen dieselben Zugriffsregeln.

`/_rl_member_auth` ist nur intern erreichbar; ein direkter Aufruf darf daher 404 liefern. Öffentlich freigegebene Mediendateien dagegen müssen tatsächlich ohne Anmeldung laden.
