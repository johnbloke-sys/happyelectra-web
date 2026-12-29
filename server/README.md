# Server beveiligen (opdracht 69)

## Wat doet `server/beveilig.sh`
1. Maakt eerst een reservekopie in `/var/backups/happyelectra-beveilig/<tijd>` (en koppelt `/var/backups/happyelectra-beveilig/laatste`).
2. Zet in `happyelectra-web` (nginx):
   - `server_tokens off;` (verbergt de nginx-versie)
   - `Strict-Transport-Security: max-age=86400` (1 dag, zonder `includeSubDomains` en zonder `preload`, zodat `n8n.happyelectra.africa` en `img.happyelectra.africa` niet geraakt worden)
   - `X-Frame-Options: SAMEORIGIN` (eigen site mag zichzelf laden voor 3D en films)
   - `X-Content-Type-Options: nosniff`
   - `Referrer-Policy: strict-origin-when-cross-origin`
   - `Content-Security-Policy-Report-Only` (eerst alleen meten, niets blokkeren)
   - Neemt het koppen-snippet ook op in `location`-blokken met `add_header` of `fastcgi_pass`, zodat PHP-antwoorden en statische pagina's allemaal dezelfde koppen krijgen.
3. Zet in `happyelectra-php`:
   - `display_errors = Off`, `display_startup_errors = Off`, `log_errors = On`, `expose_php = Off`
4. Test met `nginx -t`. Gaat iets fout, dan zet het script alles vanzelf terug.
5. Zet `/etc/cron.d/happyelectra-klok` klaar (elke 5 minuten `wash/klok.php`, alleen als dat bestand bestaat).

## Welke adressen gebruikt de site echt (voor CSP)
- Eigen domein (`'self'`): alle HTML, JS, CSS, SVG, plaatjes, films, 3D, spellen, voedingsapp, hardloop-app en `/wash/*.php`.
- `data:` en `blob:`: inline afbeeldingen, 3D-canvas en service worker.
- `https://raw.githubusercontent.com`: alleen in de werkplaats (`beheer/index.html`) bij de knop *Is de site dezelfde als onze code?*.
- Inline scripts en styles (`'unsafe-inline'`): `index.html` en `beheer/index.html` bevatten inline `<script>`- en `<style>`-blokken.

## Wat is later nodig om CSP echt te blokkeren
1. Kijk 1 tot 2 weken in de browserconsole op telefoon en computer (startscherm, 3D, films, spellen, voedingsapp, hardloop-app, werkplaats) of er `Content-Security-Policy-Report-Only`-meldingen verschijnen.
2. Verschijnen er geen meldingen meer? Vervang dan in `/etc/nginx/snippets/happyelectra-koppen.conf` de kopnaam `Content-Security-Policy-Report-Only` door `Content-Security-Policy` en herlaad nginx (`docker exec happyelectra-web nginx -s reload`). Pas daarna wordt het oranje punt *Vreemde code blokkeren* in de werkplaats groen.
3. Als op termijn ook `'unsafe-inline'` weg moet, moeten inline scripts en event-handlers (`onclick=...`) eerst naar losse `.js`-bestanden verplaatst worden.

## Terugzetten
```sh
sh /opt/happyelectra-web/server/beveilig.sh --terug
```
