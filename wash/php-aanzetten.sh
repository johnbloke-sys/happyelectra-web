#!/bin/sh
# 0.137: laat de webserver PHP uitvoeren, zodat /wash/ontvang.php werkt
# (nu downloadt de telefoon het bestand: de server voert PHP nog niet uit).
#
# Eenmalig op de Hetzner-server, als root:
#   sh /opt/happyelectra-web/wash/php-aanzetten.sh
#
# Wat het doet:
#   1. kijkt welke webserver draait (nginx of apache2);
#   2. installeert PHP met curl en mbstring;
#   3. nginx: zet PHP alleen aan voor de map /wash/ (maakt eerst een reservekopie
#      van de instelling, test die, en zet de oude terug als de test faalt);
#   4. maakt de mappen voor de instellingen en de reservekopie van de antwoorden
#      (overschrijft nooit een bestaand instellingenbestand);
#   5. toont het resultaat van het controle-adres.
# Er staan geen sleutels of wachtwoorden in dit bestand.
set -e

if [ "$(id -u)" != "0" ]; then echo "Start dit als root (of met sudo)."; exit 1; fi

echo "== 1. Welke webserver draait er?"
SERVER=""
if systemctl is-active --quiet nginx 2>/dev/null; then SERVER=nginx; fi
if [ -z "$SERVER" ] && systemctl is-active --quiet apache2 2>/dev/null; then SERVER=apache2; fi
if [ -z "$SERVER" ]; then
  echo "Geen nginx of apache2 gevonden. Dit draait er op poort 80/443:"
  ss -ltnp 2>/dev/null | grep -E ':(80|443) ' || true
  echo "Stuur deze uitvoer naar Claude; er is niets veranderd."
  exit 1
fi
echo "Webserver: $SERVER"

echo "== 2. PHP installeren"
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

  echo "== 3. nginx: PHP alleen voor /wash/"
  SITES=$(grep -lE '^[[:space:]]*root[[:space:]]+/var/www/html[[:space:]]*;' /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*.conf 2>/dev/null || true)
  if [ -z "$SITES" ]; then
    echo "Geen nginx-instelling met 'root /var/www/html;' gevonden. Er is niets veranderd."
    exit 1
  fi
  STAMP=$(date +%Y%m%d-%H%M%S)
  for F in $SITES; do
    REAL=$(readlink -f "$F")
    if grep -q 'he-wash-php' "$REAL"; then echo "$REAL heeft het al."; continue; fi
    mkdir -p /root/nginx-reservekopie
    cp "$REAL" "/root/nginx-reservekopie/$(basename "$REAL").$STAMP"
    # direct na elke regel 'root /var/www/html;' (dus in elk server-blok, ook https)
    sed -i -E "s#^([[:space:]]*)root[[:space:]]+/var/www/html[[:space:]]*;#&\n\1location ~ ^/wash/[a-z0-9_-]+\\\\.php\$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:$SOCK; } \# he-wash-php#" "$REAL"
    echo "Aangepast: $REAL (reservekopie in /root/nginx-reservekopie/)"
  done
  if nginx -t; then
    systemctl reload nginx
  else
    echo "nginx-test faalt: oude instelling wordt teruggezet."
    for F in $SITES; do
      REAL=$(readlink -f "$F"); B="/root/nginx-reservekopie/$(basename "$REAL").$STAMP"
      [ -f "$B" ] && cp "$B" "$REAL"
    done
    nginx -t && systemctl reload nginx
    exit 1
  fi
fi

echo "== 4. Mappen voor instellingen en reservekopie"
mkdir -p /etc/happyelectra /var/lib/happyelectra
chown www-data:www-data /var/lib/happyelectra
if [ ! -f /etc/happyelectra/wash-config.php ]; then
  cp /var/www/html/wash/config.voorbeeld.php /etc/happyelectra/wash-config.php
  echo "Leeg instellingenbestand gemaakt: /etc/happyelectra/wash-config.php (vul het in volgens INSTELLEN.md stap 3)."
fi
chown root:www-data /etc/happyelectra/wash-config.php
chmod 640 /etc/happyelectra/wash-config.php

echo "== 5. Controle"
sleep 1
curl -s "http://127.0.0.1/wash/ontvang.php?controle=1" -H "Host: happyelectra.africa" || true
echo
echo "Begint de regel hierboven met {\"php_draait\":true? Dan is PHP aan. Open ook op je telefoon:"
echo "https://happyelectra.africa/wash/ontvang.php?controle=1"
