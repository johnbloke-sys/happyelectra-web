#!/bin/sh
# 0.138: vul /etc/happyelectra/wash-config.php in zonder nano en zonder dat de
# sleutel ooit in een chat of in git komt.
#
# Gebruik op de Hetzner-server, als root:
#   A. sh /opt/happyelectra-web/wash/sleutel-instellen.sh
#      -> maakt (eenmalig) een geheime sleutel en toont die. Kopieer hem naar
#         SCRIPT_SLEUTEL bovenaan in Apps Script (INSTELLEN.md stap 1).
#   B. sh /opt/happyelectra-web/wash/sleutel-instellen.sh https://script.google.com/macros/s/.../exec
#      -> zet het web-app-adres uit stap 2 in de instellingen en test.
# Er staan geen sleutels in dit bestand.
set -e
CFG=/etc/happyelectra/wash-config.php
if [ "$(id -u)" != "0" ]; then echo "Start dit als root (of met sudo)."; exit 1; fi
if [ ! -f "$CFG" ]; then echo "$CFG ontbreekt; draai eerst php-aanzetten.sh."; exit 1; fi

if [ -z "$1" ]; then
  if grep -q "VUL_HIER_EEN_ZELFGEKOZEN_SLEUTEL_IN" "$CFG"; then
    KEY=$(head -c 600 /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 24)
    sed -i "s|VUL_HIER_EEN_ZELFGEKOZEN_SLEUTEL_IN|$KEY|" "$CFG"
    echo "Nieuwe sleutel gemaakt en opgeslagen in $CFG."
  else
    echo "Er staat al een sleutel in $CFG (niet veranderd)."
  fi
  KEY=$(sed -n "s/^\$SCRIPT_SLEUTEL = '\(.*\)';/\1/p" "$CFG")
  echo
  echo "Kopieer deze sleutel naar Apps Script, regel: const SCRIPT_SLEUTEL = '...';"
  echo
  echo "    $KEY"
  echo
  echo "Deel hem met niemand (ook niet in een chat). Daarna: INSTELLEN.md stap 2, en dan dit script opnieuw met het /exec-adres."
  exit 0
fi

URL="$1"
case "$URL" in
  https://script.google.com/macros/s/*/exec) ;;
  *) echo "Dit lijkt geen web-app-adres (moet beginnen met https://script.google.com/macros/s/ en eindigen op /exec). Er is niets veranderd."; exit 1;;
esac
cp "$CFG" "/root/happyelectra-reservekopie/wash-config.php.$(date +%Y%m%d-%H%M%S)" 2>/dev/null || true
sed -i "s|^\$GOOGLE_SCRIPT_URL = .*|\$GOOGLE_SCRIPT_URL = '$URL';|" "$CFG"
echo "Web-app-adres opgeslagen."
echo "Controle:"
if command -v docker >/dev/null 2>&1 && docker inspect happyelectra-web >/dev/null 2>&1; then
  docker exec happyelectra-web wget -qO- "http://127.0.0.1/wash/ontvang.php?controle=1" || true
else
  curl -s "http://127.0.0.1/wash/ontvang.php?controle=1" -H "Host: happyelectra.africa" || true
fi
echo
echo "Staat alles op true? Dan INSTELLEN.md stap 4: vul één testvragenlijst in en kijk in de Sheet."
