#!/bin/sh
# Test het terugzetten van een versleutelde kopie uit server/kopie.sh.
# Raakt de draaiende server NIET aan: pakt alleen uit in een tijdelijke map en wist die daarna weer.
#
# Gebruik:
#   sh server/test-herstel.sh                          (test de nieuwste kopie in /var/backups/happyelectra-kopie)
#   sh server/test-herstel.sh /pad/naar/kopie.tar.gz.enc
#   sh server/test-herstel.sh --zelftest               (draait een volledige proef zonder echte server)
set -eu
umask 077

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
BACKUP_DIR="${BACKUP_DIR:-/var/backups/happyelectra-kopie}"
PW_FILE="${KOPIE_WACHTWOORD_BESTAND:-}"

fout() {
  echo "FOUT: $*" >&2
  exit 1
}

controleer_kopie() {
  archief="$1"
  pw_bestand="$2"

  [ -f "$archief" ] || fout "Bestand niet gevonden: $archief"

  TMP_TEST=$(mktemp -d)
  trap 'rm -rf "$TMP_TEST"' EXIT INT TERM

  mkdir -p "$TMP_TEST/uit"
  echo "Ontsleutelen en uitpakken in tijdelijke map ..."
  if ! openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass "file:$pw_bestand" -in "$archief" \
      | tar -xzf - -C "$TMP_TEST/uit" 2>/dev/null; then
    fout "Ontsleutelen of uitpakken mislukt (verkeerd wachtwoord of beschadigd bestand)."
  fi

  UIT="$TMP_TEST/uit"

  # 1. Database-export
  [ -s "$UIT/db/pg_dumpall.sql" ] || fout "db/pg_dumpall.sql ontbreekt of is leeg."
  if ! grep -qE 'PostgreSQL|CREATE |SET ' "$UIT/db/pg_dumpall.sql"; then
    fout "db/pg_dumpall.sql lijkt geen geldige PostgreSQL-export."
  fi
  if LC_ALL=C grep -q "$(printf '\r')" "$UIT/db/pg_dumpall.sql"; then
    fout "db/pg_dumpall.sql bevat CR-tekens (mogelijk met -t gedraaid)."
  fi

  # 2. n8n + encryptiesleutel
  [ -d "$UIT/n8n/dot-n8n" ] || fout "n8n/dot-n8n ontbreekt."
  if [ ! -s "$UIT/n8n/encryption-key.env" ] && ! grep -rq "encryptionKey" "$UIT/n8n/dot-n8n" 2>/dev/null; then
    fout "Geen n8n encryptiesleutel gevonden in de kopie."
  fi

  # 3. docker-compose en .env
  comp_ok=0
  for f in "$UIT"/compose/docker-compose*.yml "$UIT"/compose/docker-compose*.yaml "$UIT"/compose/compose*.yml "$UIT"/compose/compose*.yaml; do
    [ -f "$f" ] && comp_ok=1
  done
  [ "$comp_ok" -eq 1 ] || fout "Geen docker-compose bestand gevonden in de kopie."
  [ -f "$UIT/compose/.env" ] || fout "compose/.env ontbreekt in de kopie."

  # 4. /etc/happyelectra
  [ -d "$UIT/etc/happyelectra" ] || fout "etc/happyelectra ontbreekt."
  [ -n "$(ls -A "$UIT/etc/happyelectra" 2>/dev/null)" ] || fout "etc/happyelectra is leeg."

  # 5. Map met antwoorden, foto's en he_*.json
  [ -d "$UIT/data" ] || fout "data-map ontbreekt."
  [ -n "$(ls -A "$UIT/data" 2>/dev/null)" ] || fout "data-map is leeg."

  # 6. SHA-256 controlegetallen uit MANIFEST.txt
  [ -f "$UIT/MANIFEST.txt" ] || fout "MANIFEST.txt ontbreekt."
  sed -n '/^--- sha256 ---$/,$p' "$UIT/MANIFEST.txt" | tail -n +2 > "$TMP_TEST/sums.txt"
  [ -s "$TMP_TEST/sums.txt" ] || fout "MANIFEST.txt bevat geen controlegetallen."
  (cd "$UIT" && sha256sum -c "$TMP_TEST/sums.txt" >/dev/null) || fout "SHA-256 controlegetallen kloppen niet."

  aantal=$(wc -l < "$TMP_TEST/sums.txt" | tr -d ' ')
  rm -rf "$TMP_TEST"
  trap - EXIT INT TERM

  echo "OK: terugzet-test geslaagd voor $archief ($aantal bestanden gecontroleerd)."
  echo "- Database-export (pg_dumpall zonder -t): aanwezig en geldig"
  echo "- n8n met encryptiesleutel: aanwezig"
  echo "- docker-compose en .env: aanwezig"
  echo "- /etc/happyelectra: aanwezig"
  echo "- Antwoorden, foto's en he_*.json: aanwezig"
  echo "- Alle SHA-256 controlegetallen: goed"
}

draai_zelftest() {
  echo "Zelftest starten (volledig in tijdelijke map, zonder echte server) ..."
  ZTMP=$(mktemp -d)
  trap 'rm -rf "$ZTMP"' EXIT INT TERM

  mkdir -p "$ZTMP/bin" "$ZTMP/backups" "$ZTMP/compose" "$ZTMP/etc/happyelectra" \
           "$ZTMP/data/fotos" "$ZTMP/n8n-data"

  # Nep-bestanden aanmaken (geen echte sleutels of privégegevens)
  cat <<'EOF' > "$ZTMP/compose/docker-compose.yml"
services:
  postgres:
    image: postgres:16
  n8n:
    image: n8nio/n8n:latest
EOF
  printf 'POSTGRES_USER=testgebruiker\nN8N_ENCRYPTION_KEY=voorbeeld-sleutel-alleen-voor-zelftest\n' > "$ZTMP/compose/.env"
  printf '<?php\n$BACKUP_FILE = "%s/data/antwoorden.csv";\n' "$ZTMP" > "$ZTMP/etc/happyelectra/wash-config.php"
  printf 'server_tokens off;\n' > "$ZTMP/etc/happyelectra/nginx-default.conf"
  printf 'id,antwoord\n1,test\n' > "$ZTMP/data/antwoorden.csv"
  printf 'nep-foto-inhoud' > "$ZTMP/data/fotos/0123456789abcdef0123456789abcdef01234567.jpg"
  printf '{"ok":true}\n' > "$ZTMP/data/he_beheer.json"
  printf '{"v":1}\n' > "$ZTMP/data/he_teller.json"
  printf '{"encryptionKey":"voorbeeld-sleutel-alleen-voor-zelftest"}\n' > "$ZTMP/n8n-data/config"

  # Nep-docker script zodat we kopie.sh zonder echte server kunnen testen
  cat <<EOF > "$ZTMP/bin/docker"
#!/bin/sh
cmd="\${1:-}"
shift || true
case "\$cmd" in
  ps)
    echo "he-postgres postgres:16"
    echo "he-n8n n8nio/n8n:latest"
    ;;
  exec)
    for arg in "\$@"; do
      if [ "\$arg" = "-t" ] || [ "\$arg" = "-it" ] || [ "\$arg" = "-ti" ]; then
        echo "FOUT: docker exec mag geen -t gebruiken!" >&2
        exit 99
      fi
    done
    cat <<'SQL'
-- PostgreSQL database cluster dump
SET default_transaction_read_only = off;
CREATE TABLE test_kopie (id int);
SQL
    ;;
  inspect)
    case "\$*" in
      *Mounts*)
        echo "$ZTMP/n8n-data"
        ;;
      *Config.Env*)
        echo "N8N_ENCRYPTION_KEY=voorbeeld-sleutel-alleen-voor-zelftest"
        ;;
      *working_dir*)
        echo "$ZTMP/compose"
        ;;
      *State.Running*)
        echo "true"
        ;;
    esac
    ;;
  *)
    exit 0
    ;;
esac
EOF
  chmod +x "$ZTMP/bin/docker"

  printf 'zelftest-wachtwoord-alleen-tijdelijk' > "$ZTMP/pw.txt"
  printf 'verkeerd-wachtwoord-voor-test' > "$ZTMP/pw-fout.txt"

  # Draai kopie.sh 4 keer om te bewijzen dat hooguit 3 kopieën bewaard blijven
  i=1
  while [ "$i" -le 4 ]; do
    PATH="$ZTMP/bin:$PATH" \
      BACKUP_DIR="$ZTMP/backups" \
      ETC_DIR="$ZTMP/etc/happyelectra" \
      KOPIE_WACHTWOORD_BESTAND="$ZTMP/pw.txt" \
      MAX_KOPIEEEN=3 \
      sh "$SCRIPT_DIR/kopie.sh" >/dev/null
    if [ "$i" -lt 4 ]; then
      sleep 1
    fi
    i=$((i + 1))
  done

  aantal_kopieen=$(ls -1 "$ZTMP/backups"/happyelectra-kopie-*.tar.gz.enc 2>/dev/null | wc -l | tr -d ' ')
  [ "$aantal_kopieen" -eq 3 ] || fout "Verwachtte precies 3 kopieën, maar vond $aantal_kopieen."

  nieuwste=$(ls -1t "$ZTMP/backups"/happyelectra-kopie-*.tar.gz.enc | head -n 1)

  # Bewijs dat het bestand echt versleuteld is (geen leesbare geheime tekst)
  if LC_ALL=C grep -q "voorbeeld-sleutel-alleen-voor-zelftest" "$nieuwste"; then
    fout "Kopiebestand bevat onversleutelde tekst!"
  fi

  # Bewijs dat een fout wachtwoord wordt geweigerd
  if (controleer_kopie "$nieuwste" "$ZTMP/pw-fout.txt") >/dev/null 2>&1; then
    fout "Fout wachtwoord werd ten onrechte geaccepteerd!"
  fi

  # Volledige herstelcontrole met het juiste wachtwoord
  controleer_kopie "$nieuwste" "$ZTMP/pw.txt"

  rm -rf "$ZTMP"
  trap - EXIT INT TERM
  echo "ZELFTEST OK: versleuteling, fout-wachtwoord-weigeren, limiet van 3 kopieën en terugzet-controle werken."
}

if [ "${1:-}" = "--zelftest" ]; then
  draai_zelftest
  exit 0
fi

ARCHIEF="${1:-}"
if [ -z "$ARCHIEF" ]; then
  ARCHIEF=$(ls -1t "$BACKUP_DIR"/happyelectra-kopie-*.tar.gz.enc 2>/dev/null | head -n 1 || true)
  [ -n "$ARCHIEF" ] || fout "Geen kopie gevonden in $BACKUP_DIR."
fi

if [ -n "$PW_FILE" ]; then
  controleer_kopie "$ARCHIEF" "$PW_FILE"
else
  [ -t 0 ] || fout "Start dit script interactief zodat je het wachtwoord kunt intypen."
  PW_TMP_DIR=$(mktemp -d)
  trap 'rm -rf "$PW_TMP_DIR"' EXIT INT TERM
  printf 'Typ het wachtwoord van de kopie: ' >&2
  stty -echo
  IFS= read -r PASS
  stty echo
  printf '\n' >&2
  printf '%s' "$PASS" > "$PW_TMP_DIR/.pw"
  unset PASS
  controleer_kopie "$ARCHIEF" "$PW_TMP_DIR/.pw"
  rm -rf "$PW_TMP_DIR"
  trap - EXIT INT TERM
fi
