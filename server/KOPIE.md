# Versleutelde kopie van de server (buiten Hetzner)

Met `server/kopie.sh` maak je een volledige, versleutelde reservekopie van de server. Het bestand staat buiten de webmap in `/var/backups/happyelectra-kopie/` met rechten `0600`. Er blijven hooguit 3 kopieën op de server staan.

## 1. Een kopie maken op de server

Log in op de server via SSH en plak deze ene regel:

```bash
sudo bash /opt/happyelectra-web/server/kopie.sh
```

Het script vraagt twee keer om een sterk wachtwoord (minstens 12 tekens). Dat wachtwoord wordt nergens opgeslagen. Bewaar het wachtwoord zelf op een veilige plek (bijvoorbeeld in je wachtwoordkluis op je telefoon en op papier).

Controleer daarna direct of de kopie echt te openen is:

```bash
sudo bash /opt/happyelectra-web/server/kopie-test.sh
```

## 2. Downloaden op je Samsung-telefoon met DeX (zonder laptop)

Zet het kopiebestand nooit op de website en stuur het nooit via WhatsApp of e-mail. Haal het direct op met SSH/SCP via de gratis app **Termux** (uit F-Droid of Google Play):

1. Open **Termux** op je Samsung-telefoon (werkt ook op een groot scherm in DeX).
2. Geef Termux toegang tot je map Downloads (alleen de eerste keer):
   ```bash
   termux-setup-storage
   pkg update && pkg install openssh
   ```
3. Kijk op de server hoe het nieuwste bestand heet, of haal direct alle kopieën uit de map op naar je map Downloads:
   ```bash
   scp root@<JOUW_SERVER_IP>:/var/backups/happyelectra-kopie/happyelectra-kopie-*.tar.gz.enc ~/storage/downloads/
   ```
   (Vervang `<JOUW_SERVER_IP>` door het IP-adres van je server.)
4. Controleer in de Samsung-app **Mijn Bestanden** -> **Downloads** dat het `.tar.gz.enc`-bestand er staat en niet 0 bytes is.

### Daarna op een tweede plek bewaren
Een kopie op alleen je telefoon is nog niet genoeg als je telefoon stuk gaat of kwijtraakt. Kies een van deze twee (of allebei):

- **USB-stick via DeX**: steek een USB-stick in je DeX-hub, open **Mijn Bestanden**, kies het `.tar.gz.enc`-bestand in Downloads en kopieer het naar de USB-stick. Bewaar de USB-stick op een veilige plek.
- **Tweede cloud**: upload het `.tar.gz.enc`-bestand naar een eigen opslag buiten Hetzner (bijvoorbeeld Google Drive of Proton Drive). Omdat het bestand al sterk versleuteld is met AES-256, kan niemand het openen zonder jouw wachtwoord.

## 3. Alles terugzetten op een nieuwe Ubuntu-server

Volg deze stappen op een schone Ubuntu-server als de oude server ooit weg is:

1. Installeer Docker, Docker Compose en OpenSSL op de nieuwe server.
2. Kopieer het `.tar.gz.enc`-bestand naar de nieuwe server (bijvoorbeeld naar `/root/`):
   ```bash
   scp ~/storage/downloads/happyelectra-kopie-DATUM.tar.gz.enc root@<NIEUW_SERVER_IP>:/root/
   ```
3. Ontsleutel en pak uit in een veilige tijdelijke map:
   ```bash
   mkdir -p /root/herstel && chmod 700 /root/herstel
   openssl enc -d -aes-256-cbc -pbkdf2 -iter 600000 -in /root/happyelectra-kopie-DATUM.tar.gz.enc | tar -xzf - -C /root/herstel
   ```
4. Controleer of alle bestanden heel zijn:
   ```bash
   cd /root/herstel/kopie && sha256sum -c sha256sums.txt
   ```
5. Zet de instellingen en bestanden terug:
   - `/etc/happyelectra`:
     ```bash
     mkdir -p /etc/happyelectra
     cp -a /root/herstel/kopie/etc_happyelectra/. /etc/happyelectra/
     ```
   - `docker-compose.yml` en `.env`: kopieer `compose/docker-compose.yml` en `compose/.env` naar de map waar je Docker-project staat (bijvoorbeeld `/opt/happyelectra/`). Controleer dat `N8N_ENCRYPTION_KEY` uit `n8n/encryption_key.env` in `.env` staat.
   - nginx en traefik: kopieer de mappen uit `nginx/` en `traefik/` terug naar hun plek op de host of in het volume.
   - antwoorden, foto's en `he_*.json`: kopieer de inhoud van `data/` terug naar de map van `$BACKUP_FILE` uit `/etc/happyelectra/wash-config.php` (buiten de webmap).
6. Start de database-container en zet de database terug:
   ```bash
   docker compose up -d postgres
   # Wacht een paar seconden tot Postgres klaar is, dan:
   docker exec -i <POSTGRES_CONTAINER> psql -U postgres < /root/herstel/kopie/database/pg_dumpall.sql
   ```
7. Zet de n8n-map terug in het n8n-volume en start daarna alle containers:
   ```bash
   docker compose up -d
   docker cp /root/herstel/kopie/n8n/data/. <N8N_CONTAINER>:/home/node/.n8n/
   docker compose restart n8n
   ```
8. Verwijder de onversleutelde herstelmap zodra alles werkt:
   ```bash
   rm -rf /root/herstel
   ```
