<?php
/* Voorbeeldconfiguratie voor /etc/happyelectra/wash-config.php
 * Kopieer dit bestand op de Hetzner-server naar /etc/happyelectra/wash-config.php
 * en vul de echte waarden in. Zet dit bestand met echte waarden NOOIT in git.
 */

// Web-app adres van jouw Google Apps Script (eindigt op /exec)
$GOOGLE_SCRIPT_URL = 'https://script.google.com/macros/s/VUL_HIER_IN/exec';

// Zelfde sleutel als bovenaan in wash/google-script.gs (mag je zelf kiezen, bijv. 24 willekeurige tekens)
$SCRIPT_SLEUTEL = 'VUL_HIER_EEN_ZELFGEKOZEN_SLEUTEL_IN';

// Optioneel: zelfde sleutel als WASH_SLEUTEL in index.html (leeg laten = geen sleutel in browser nodig)
$WASH_SLEUTEL = '';

// Optioneel: reservekopie op de server zelf (map /var/lib/happyelectra schrijfbaar voor www-data)
$BACKUP_FILE = '/var/lib/happyelectra/antwoorden.jsonl';
