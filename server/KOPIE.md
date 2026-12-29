# Reservekopie van de server (opdracht 79)

## Wat zit er in de kopie
`server/kopie.sh` maakt één versleuteld bestand met alles wat nodig is om de server opnieuw op te bouwen:
1. De hele database-export (`pg_dumpall`, zonder `-t`).
2. `n8n` met zijn encryptiesleutel.
3. `docker-compose` en `.env`.
4. `/etc/happyelectra`.
5. De map met antwoorden, foto's en alle `he_*.json`-bestanden.

Op de server blijven hooguit 3 kopieën staan in `/var/backups/happyelectra-kopie/`. Oudere kopieën worden vanzelf verwijderd zodra een nieuwe kopie gelukt is.

## Wachtwoord
- Je kiest zelf een sterk wachtwoord (minstens 12 tekens) op het moment dat je het script draait.
- Het wachtwoord komt nooit in code, niet in een logboek en niet in een chat.
- Bewaar het wachtwoord apart van de kopie (bijvoorbeeld in je wachtwoordkluis op je telefoon of op papier op een veilige plek). Zonder dit wachtwoord is de kopie niet meer te openen.

## 1. Een kopie maken op de server
Log in op de server via SSH en draai:
```sh
sh /opt/happyelectra-web/server/kopie.sh
```
Typ twee keer het wachtwoord in dat je zelf kiest. Aan het einde zie je de naam van het nieuwe bestand, bijvoorbeeld:
```text
/var/backups/happyelectra-kopie/happyelectra-kopie-20261229-094500.tar.gz.enc
```

## 2. Het bestand downloaden met alleen een Samsung-telefoon met DeX
Je hebt geen laptop nodig. Met Samsung DeX kun je het bestand op twee manieren binnenhalen.

### Manier A: met Termux (aanbevolen, werkt met je gewone SSH-toegang)
1. Installeer **Termux** (via F-Droid of de Play Store) en open het in Samsung DeX.
2. Geef Termux toegang tot je Downloads-map (eenmalig):
   ```sh
   termux-setup-storage
   ```
3. Installeer `openssh` als dat nog niet is gebeurd (eenmalig):
   ```sh
   pkg update && pkg install openssh
   ```
4. Haal de nieuwste kopie op naar je Downloads-map (vervang `<server-adres>` en de bestandsnaam door jouw eigen gegevens):
   ```sh
   scp root@<server-adres>:/var/backups/happyelectra-kopie/happyelectra-kopie-JJJJMMDD-UUMMSS.tar.gz.enc ~/storage/downloads/
   ```
5. Het bestand staat nu in de app **Mijn bestanden** -> **Downloads**.
6. Kopieer het bestand daarvandaan naar een USB-stick (via de USB-C hub van DeX) of naar een veilige cloud-map. Omdat het bestand al versleuteld is, kan niemand het zonder jouw wachtwoord lezen.

### Manier B: met een SFTP-app in Samsung DeX (zonder commando's typen)
1. Open in Samsung DeX de app **Mijn bestanden** (of een SFTP-app zoals **Material Files** of **Cx File Explorer**).
2. Kies **Netwerkopslag** -> **Netwerkopslag toevoegen** -> **SFTP**.
3. Vul het adres van je server, poort `22`, gebruikersnaam `root` en je SSH-sleutel of wachtwoord in.
4. Blader naar `/var/backups/happyelectra-kopie/`.
5. Klik rechts op het nieuwste `.tar.gz.enc`-bestand en kies **Kopiëren** naar **Downloads** of rechtstreeks naar je USB-stick.

## 3. Het terugzetten testen
Test elke kopie meteen nadat je hem gemaakt hebt. Dit raakt de draaiende server niet aan: het script pakt de kopie alleen uit in een tijdelijke map, controleert alle onderdelen en wist de tijdelijke map daarna weer.

Op de server (test vanzelf de nieuwste kopie):
```sh
sh /opt/happyelectra-web/server/test-herstel.sh
```
Of voor een specifiek bestand:
```sh
sh /opt/happyelectra-web/server/test-herstel.sh /var/backups/happyelectra-kopie/happyelectra-kopie-JJJJMMDD-UUMMSS.tar.gz.enc
```

## 4. Handmatig uitpakken bij echt herstel
Wil je de bestanden later echt terugzetten op een nieuwe server, pak het bestand dan uit in een lege map:
```sh
mkdir -p /root/herstel && chmod 700 /root/herstel
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -in happyelectra-kopie-JJJJMMDD-UUMMSS.tar.gz.enc | tar -xzf - -C /root/herstel
```
Je vindt daarna in `/root/herstel`:
- `db/pg_dumpall.sql` (terugzetten met `psql` in PostgreSQL)
- `n8n/dot-n8n/` en eventueel `n8n/encryption-key.env`
- `compose/` (`docker-compose` en `.env`)
- `etc/happyelectra/`
- `data/` (antwoorden, `fotos/` en `he_*.json`)
