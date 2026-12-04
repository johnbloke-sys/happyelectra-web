#!/bin/sh
# 0.138: laat de website PHP uitvoeren, zodat /wash/ontvang.php werkt
# (nu downloadt de telefoon het bestand: de webserver voert PHP niet uit).
#
# Eenmalig op de Hetzner-server, als root:
#   sh /opt/happyelectra-web/wash/php-aanzetten.sh
#
# Situatie op de server (04-12): de site draait in docker-container
# 'happyelectra-web' (nginx:alpine, achter traefik). nginx:alpine heeft geen PHP.
#
# Wat dit script doet:
#   1. zet de map wash/ in de webmap als die ontbreekt;
#   2. maakt de mappen voor de instellingen en de reservekopie (overschrijft
#      nooit een bestaand instellingenbestand);
#   3. start een kleine tweede container 'happyelectra-php' (php-fpm) in hetzelfde
#      docker-netwerk; die leest de webmap alleen (read-only);
#   4. zet in de nginx-container één extra blok: alleen /wash/<naam>.php gaat naar
#      PHP, al het andere blijft zoals het was. Eerst een reservekopie, dan een test;
#      faalt de test, dan gaat de oude instelling terug;
#   5. toont het controle-adres.
# Er staan geen sleutels of wachtwoorden in dit bestand.
# Zonder docker (gewone nginx of apache2 op de server) werkt het ook.
set -e

if [ "$(id -u)" != "0" ]; then echo "Start dit als root (of met sudo)."; exit 1; fi
STAMP=$(date +%Y%m%d-%H%M%S)
BACKUPDIR=/root/happyelectra-reservekopie
mkdir -p "$BACKUPDIR"

mappen_klaarzetten() {
  # $1 = gebruiker/groep die PHP draait (www-data op Ubuntu, 82 in php-alpine)
  mkdir -p /etc/happyelectra /var/lib/happyelectra
  chown "$1:$1" /var/lib/happyelectra
  if [ ! -f /etc/happyelectra/wash-config.php ]; then
    cp /opt/happyelectra-web/wash/config.voorbeeld.php /etc/happyelectra/wash-config.php
    echo "Leeg instellingenbestand gemaakt: /etc/happyelectra/wash-config.php (vul het in volgens INSTELLEN.md stap 3)."
  fi
  chown "root:$1" /etc/happyelectra/wash-config.php
  chmod 640 /etc/happyelectra/wash-config.php
}

# ---------------------------------------------------------------- docker
if command -v docker >/dev/null 2>&1 && docker inspect happyelectra-web >/dev/null 2>&1; then
  echo "== Site draait in docker-container happyelectra-web"
  WEB=happyelectra-web
  PHPC=happyelectra-php
  NET=$(docker inspect -f '{{range $k,$v := .NetworkSettings.Networks}}{{$k}} {{end}}' "$WEB" | awk '{print $1}')
  SRC=$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/usr/share/nginx/html"}}{{.Source}}{{end}}{{end}}' "$WEB")
  if [ -z "$NET" ] || [ -z "$SRC" ]; then echo "Netwerk of webmap niet gevonden. Er is niets veranderd."; exit 1; fi
  echo "Netwerk: $NET  Webmap: $SRC"

  echo "== 1. Map wash/ in de webmap"
  if [ ! -f "$SRC/wash/ontvang.php" ]; then
    cp -af /opt/happyelectra-web/wash "$SRC/"
    echo "wash/ ontbrak en is nu gekopieerd uit /opt/happyelectra-web."
  else
    echo "wash/ is er al."
  fi

  echo "== 2. Mappen voor instellingen en reservekopie"
  mappen_klaarzetten 82

  echo "== 3. PHP-container"
  docker pull -q php:8.3-fpm-alpine
  if docker inspect "$PHPC" >/dev/null 2>&1; then docker rm -f "$PHPC" >/dev/null; fi
  docker run -d --name "$PHPC" --restart unless-stopped --network "$NET" \
    -v "$SRC":/usr/share/nginx/html:ro \
    -v /etc/happyelectra:/etc/happyelectra:ro \
    -v /var/lib/happyelectra:/var/lib/happyelectra \
    php:8.3-fpm-alpine >/dev/null
  sleep 3
  docker exec "$PHPC" php -m | grep -iE '^(curl|mbstring)$' || echo "Let op: curl of mbstring ontbreekt."

  echo "== 4. nginx: alleen /wash/*.php naar PHP"
  CONF="$BACKUPDIR/nginx-default.conf.$STAMP"
  docker cp "$WEB":/etc/nginx/conf.d/default.conf "$CONF"
  if grep -q 'he-wash-php' "$CONF"; then
    echo "Het blok staat er al."
  else
    awk '
      /server_name/ && !done {
        print
        print "    # he-wash-php (0.138): alleen /wash/<naam>.php naar de PHP-container"
        print "    location ~ ^/wash/[a-z0-9_-]+\\.php$ {"
        print "        root /usr/share/nginx/html;"
        print "        try_files $uri =404;"
        print "        fastcgi_pass happyelectra-php:9000;"
        print "        include fastcgi_params;"
        print "        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;"
        print "    }"
        done=1; next
      }
      { print }' "$CONF" > "$CONF.nieuw"
    docker cp "$CONF.nieuw" "$WEB":/etc/nginx/conf.d/default.conf
    if docker exec "$WEB" nginx -t; then
      docker exec "$WEB" nginx -s reload
      cp "$CONF.nieuw" /etc/happyelectra/nginx-default.conf
      echo "nginx aangepast (reservekopie: $CONF; nieuwe versie ook in /etc/happyelectra/nginx-default.conf)."
    else
      echo "nginx-test faalt: oude instelling gaat terug."
      docker cp "$CONF" "$WEB":/etc/nginx/conf.d/default.conf
      docker exec "$WEB" nginx -s reload
      exit 1
    fi
  fi

  echo "== 5. Controle"
  sleep 1
  docker exec "$WEB" wget -qO- "http://127.0.0.1/wash/ontvang.php?controle=1" || true
  echo
  echo "Begint de regel hierboven met {\"php_draait\":true? Dan werkt PHP. Open ook op je telefoon:"
  echo "https://happyelectra.africa/wash/ontvang.php?controle=1"
  exit 0
fi

# ---------------------------------------------------------------- zonder docker
echo "== Welke webserver draait er?"
SERVER=""
if systemctl is-active --quiet nginx 2>/dev/null; then SERVER=nginx; fi
if [ -z "$SERVER" ] && systemctl is-active --quiet apache2 2>/dev/null; then SERVER=apache2; fi
if [ -z "$SERVER" ]; then
  echo "Geen docker-container happyelectra-web, nginx of apache2 gevonden. Dit draait er op poort 80/443:"
  ss -ltnp 2>/dev/null | grep -E ':(80|443) ' || true
  echo "Stuur deze uitvoer naar Claude; er is niets veranderd."
  exit 1
fi
echo "Webserver: $SERVER"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
if [ "$SERVER" = "apache2" ]; then
  apt-get install -y -q libapache2-mod-php php-curl php-mbstring
  systemctl restart apache2
else
  apt-get install -y -q php-fpm php-curl php-mbstring
  V=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
  SOCK="/run/php/php$V-fpm.sock"
  systemctl enable --now "php$V-fpm"
  SITES=$(grep -lE '^[[:space:]]*root[[:space:]]+/var/www/html[[:space:]]*;' /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*.conf 2>/dev/null || true)
  if [ -z "$SITES" ]; then echo "Geen nginx-instelling met 'root /var/www/html;' gevonden. Er is niets veranderd."; exit 1; fi
  for F in $SITES; do
    REAL=$(readlink -f "$F")
    if grep -q 'he-wash-php' "$REAL"; then continue; fi
    cp "$REAL" "$BACKUPDIR/$(basename "$REAL").$STAMP"
    sed -i -E "s#^([[:space:]]*)root[[:space:]]+/var/www/html[[:space:]]*;#&\n\1location ~ ^/wash/[a-z0-9_-]+\\\\.php\$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:$SOCK; } \# he-wash-php#" "$REAL"
  done
  if nginx -t; then systemctl reload nginx; else
    for F in $SITES; do REAL=$(readlink -f "$F"); B="$BACKUPDIR/$(basename "$REAL").$STAMP"; [ -f "$B" ] && cp "$B" "$REAL"; done
    nginx -t && systemctl reload nginx; echo "nginx-test faalde: oude instelling teruggezet."; exit 1
  fi
fi
mappen_klaarzetten www-data
curl -s "http://127.0.0.1/wash/ontvang.php?controle=1" -H "Host: happyelectra.africa" || true
echo
echo "Open op je telefoon: https://happyelectra.africa/wash/ontvang.php?controle=1"
