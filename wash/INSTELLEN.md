# Antwoorden automatisch naar Google Sheets (4 korte stappen)

Met deze setup gaan ingevulde vragenlijsten automatisch van de telefoon naar `happyelectra.africa/wash/ontvang.php`, en vandaar direct als nieuwe rij in jouw Google Sheet **Antwoorden**.

## Stap 0 — Controleren of de server PHP uitvoert (nieuw in 0.136)
Open op je telefoon: `https://happyelectra.africa/wash/ontvang.php?controle=1`

- Zie je een korte regel die begint met `{"php_draait":true`? Dan draait PHP. De andere waarden laten zien wat nog ontbreekt (er staat nooit een adres of sleutel in).
- Downloadt je telefoon een bestand, of zie je PHP-code? Dan voert de server PHP nog niet uit. Typ dan in de console van de Hetzner-server (als root) één regel (nieuw in 0.137):
  `sh /opt/happyelectra-web/wash/php-aanzetten.sh`
  Op onze server draait de site in docker-container `happyelectra-web` (nginx:alpine achter traefik), zonder PHP. Het script (0.138) zet daarom een kleine tweede container `happyelectra-php` (php-fpm, met curl en mbstring) in hetzelfde netwerk, die de webmap alleen kan lezen, en voegt in de nginx-container één blok toe: alleen `/wash/<naam>.php` gaat naar PHP. Eerst een reservekopie (in `/root/happyelectra-reservekopie/`), dan een test; faalt die, dan gaat de oude instelling terug. Het maakt ook de mappen van stap 3 klaar en toont aan het eind het controle-adres. Er staan geen sleutels in. Zonder docker werkt het ook (gewone nginx of apache2).
  Let op: wordt de container `happyelectra-web` ooit opnieuw aangemaakt (niet alleen herstart), draai het script dan nog een keer; de aangepaste instelling staat ook in `/etc/happyelectra/nginx-default.conf`.
  Werkt het script niet? Stuur de laatste regels van de uitvoer naar Claude (zonder wachtwoorden).

## Stap 1 — Google Sheet maken
1. Maak in Google Drive een nieuwe Google Sheet, bijvoorbeeld **Antwoorden Hi Happy Electra**.
2. Open in het menu: **Uitbreidingen → Apps Script**.
3. Vervang de standaardcode door de inhoud van `wash/google-script.gs`.
4. Kies bovenaan in het script een eigen geheime sleutel bij `SCRIPT_SLEUTEL` (bijv. 20 willekeurige letters en cijfers) en sla op.

## Stap 2 — Script publiceren als web-app
1. Klik rechtsboven op **Implementeren → Nieuwe implementatie**.
2. Kies bij type (tandwiel): **Web-app**.
3. Zet:
   - Uitvoeren als: **Ik**
   - Wie heeft toegang: **Iedereen**
4. Klik op **Implementeren**, geef toestemming, en kopieer het **Web-app-adres** (eindigt op `/exec`).

## Stap 3 — 1 bestand op de Hetzner-server zetten
Log in op de Hetzner-server en maak de map + het configuratiebestand aan (buiten `/var/www/html`, zodat de automatische git-sync het nooit overschrijft):

```sh
mkdir -p /etc/happyelectra /var/lib/happyelectra
chown www-data:www-data /var/lib/happyelectra
cp /var/www/html/wash/config.voorbeeld.php /etc/happyelectra/wash-config.php
chmod 640 /etc/happyelectra/wash-config.php
chown root:www-data /etc/happyelectra/wash-config.php
nano /etc/happyelectra/wash-config.php
```

Vul in `/etc/happyelectra/wash-config.php` twee dingen in:
- `$GOOGLE_SCRIPT_URL`: het `/exec`-adres uit stap 2
- `$SCRIPT_SLEUTEL`: dezelfde geheime sleutel als in stap 1

*(Controleer ook even of PHP en php-curl op de server aan staan: `php -v` en `php -m | grep curl`.)*

## Stap 4 — Testen
Open eerst weer `https://happyelectra.africa/wash/ontvang.php?controle=1`: alle waarden moeten `true` zijn.

Vul op je telefoon op `happyelectra.africa` één vragenlijst in. Binnen een paar seconden verschijnt er vanzelf een nieuw tabblad **Antwoorden** met de ingevulde rij in jouw Google Sheet (en een reservekopie in `/var/lib/happyelectra/antwoorden.jsonl` op de server).
