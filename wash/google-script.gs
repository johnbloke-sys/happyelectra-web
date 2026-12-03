/**
 * Google Apps Script voor de Google Sheet "Antwoorden" van Hi Happy Electra.
 * Plak deze code in Uitbreidingen -> Apps Script in jouw Google Sheet.
 * Zie wash/INSTELLEN.md voor de 4 korte stappen.
 */

// Kies hier een eigen geheime sleutel en zet precies dezelfde in /etc/happyelectra/wash-config.php ($SCRIPT_SLEUTEL).
const SCRIPT_SLEUTEL = 'VUL_HIER_EEN_ZELFGEKOZEN_SLEUTEL_IN';
const TAB_NAAM = 'Antwoorden';

function doPost(e) {
  try {
    const raw = (e && e.postData && e.postData.contents) ? e.postData.contents : '';
    const data = JSON.parse(raw || '{}');

    if (SCRIPT_SLEUTEL && SCRIPT_SLEUTEL !== 'VUL_HIER_EEN_ZELFGEKOZEN_SLEUTEL_IN') {
      if (String(data.sleutel || '') !== String(SCRIPT_SLEUTEL)) {
        return jsonUit({ ok: false, fout: 'Ongeldige sleutel' });
      }
    }

    const items = Array.isArray(data.items) ? data.items : [];
    if (!items.length) return jsonUit({ ok: true, toegevoegd: 0 });

    const ss = SpreadsheetApp.getActiveSpreadsheet();
    let sheet = ss.getSheetByName(TAB_NAAM);
    if (!sheet) {
      sheet = ss.insertSheet(TAB_NAAM);
      sheet.appendRow([
        'Ontvangen (UTC)',
        'Inzending-ID',
        'Bezoekerscode',
        'DC-code',
        'Rol',
        'Blok',
        'Ticket',
        'Onderdeel',
        'Stad',
        'Wijk',
        'Status',
        'Antwoorden (JSON)'
      ]);
      sheet.setFrozenRows(1);
    }

    // Bestaande ID's ophalen zodat dubbel versturen geen dubbele rijen maakt
    const lastRow = sheet.getLastRow();
    const bekend = new Set();
    if (lastRow > 1) {
      const ids = sheet.getRange(2, 2, lastRow - 1, 1).getValues();
      for (let i = 0; i < ids.length; i++) {
        if (ids[i][0]) bekend.add(String(ids[i][0]));
      }
    }

    const ontvangen = data.ontvangen || new Date().toISOString();
    let nieuweRijen = [];
    for (let i = 0; i < items.length; i++) {
      const rec = items[i] || {};
      const id = String(rec.id || ('ID-' + Date.now() + '-' + i));
      if (bekend.has(id)) continue;
      bekend.add(id);
      nieuweRijen.push([
        ontvangen,
        id,
        rec.code || rec.respondentcode || '',
        rec.scoutcode || rec.interviewercode || '',
        rec.rol || '',
        rec.blok || '',
        rec.ticket || '',
        rec.onderdeel || '',
        rec.stad || '',
        rec.wijk || '',
        rec.status || 'klaar',
        JSON.stringify(rec)
      ]);
    }

    /* 0.122: tekst die met = + - @ begint wordt gewone tekst (geen formule), en maximaal 5000 tekens */
    nieuweRijen = nieuweRijen.map(function (rij) {
      return rij.map(function (w) {
        var t = String(w == null ? '' : w).slice(0, 5000);
        return /^[=+\-@\t\r]/.test(t) ? "'" + t : t;
      });
    });

    if (nieuweRijen.length) {
      sheet.getRange(sheet.getLastRow() + 1, 1, nieuweRijen.length, nieuweRijen[0].length)
        .setValues(nieuweRijen);
    }

    return jsonUit({ ok: true, toegevoegd: nieuweRijen.length });
  } catch (err) {
    return jsonUit({ ok: false, fout: 'Opslaan mislukt' });
  }
}

function jsonUit(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}
