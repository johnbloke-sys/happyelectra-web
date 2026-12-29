# Server beveiligen (opdracht 69)

## Wat doet `server/beveilig.sh`
1. Maakt eerst een reservekopie in `/var/backups/happyelectra-beveilig/<tijd>` (en koppelt `/var/backups/happyelectra-beveilig/laatste`).
2. Zet in `happyelectra-web` (nginx):
   - `server_tokens off;` (verbergt de nginx-versie)
   - `Strict-Transport-Security: max-age=86400` (1 dag, zonder `includeSubDomains` en zonder `preload`, zodat `n8n.happyelectra.africa` en `img.happyelectra.africa` niet geraakt worden)
   - `X-Frame-Options: SAMEORIGIN` (eigen site mag zichzelf laden voor 3D en films)
   - `X-Content-Type-Options: nosniff`
   - `Referrer-Policy: strict-origin-when-cross-origin`
   - `Content-Security-Policy-Report-Only` bij de eerste installatie zonder optie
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

## Vreemde code blokkeren
Met `--blokkeer` gebruikt nginx `Content-Security-Policy`. Met `--meld` meldt de browser overtredingen alleen in de console. Zonder optie blijft de bestaande stand behouden. Controleer de kop na het herladen.

Bij blokkeren weigert de browser scripts van andere sites. **`'unsafe-inline'` staat nog aan** voor scripts en stijlen. Code die in onze eigen pagina zelf terechtkomt kan dus nog steeds draaien, ook in een gebeurtenis zoals `onclick`.

## Terugzetten
```sh
sh /opt/happyelectra-web/server/beveilig.sh --terug
```
