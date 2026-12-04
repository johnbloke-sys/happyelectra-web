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

## Stap 1 — Sleutel maken en Apps Script plakken
1. De Google Sheet **Antwoorden Hi Happy Electra** bestaat al (aangemaakt door Claude op 04-12, in de Drive van happy.electra.africa). Open hem.
2. Typ op de server: `sh /opt/happyelectra-web/wash/sleutel-instellen.sh` — die maakt een geheime sleutel en toont hem. Deel de sleutel met niemand, ook niet in een chat.
3. Open in de Sheet: **Uitbreidingen → Apps Script**. Vervang alle code door de inhoud van `wash/google-script.gs` (op github: johnbloke-sys/happyelectra-web, map wash, knop Raw).
4. Plak de sleutel op regel 8: `const SCRIPT_SLEUTEL = 'hier de sleutel';` en sla op.

## Stap 2 — Script publiceren als web-app
1. Klik rechtsboven op **Implementeren → Nieuwe implementatie**.
2. Kies bij type (tandwiel): **Web-app**.
3. Zet: Uitvoeren als **Ik**; Wie heeft toegang **Iedereen**.
4. Klik op **Implementeren**, geef toestemming, en kopieer het **Web-app-adres** (eindigt op `/exec`).

## Stap 3 — Adres op de server zetten
Typ op de server (met jouw adres):
`sh /opt/happyelectra-web/wash/sleutel-instellen.sh https://script.google.com/macros/s/.../exec`
Het script zet het adres in `/etc/happyelectra/wash-config.php` (buiten de webmap, nooit in git) en toont meteen de controle. Alles `true`? Ga door.

## Stap 4 — Testen
Open eerst weer `https://happyelectra.africa/wash/ontvang.php?controle=1`: alle waarden moeten `true` zijn.

Vul op je telefoon op `happyelectra.africa` één vragenlijst in. Binnen een paar seconden verschijnt er vanzelf een nieuw tabblad **Antwoorden** met de ingevulde rij in jouw Google Sheet (en een reservekopie in `/var/lib/happyelectra/antwoorden.jsonl` op de server).
