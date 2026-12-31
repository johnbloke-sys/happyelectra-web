"""Gebruik: python3 stappen/maak.py doseren.csv JJJJ-MM-DD
Leest een CSV-export van het tabblad Doseren en maakt stappen/data.js.
"""
import csv
import json
import re
import sys
from datetime import date
from pathlib import Path


def bedrag(waarde):
    s = str(waarde).replace('€', '').replace('~', '').strip()
    if not re.fullmatch(r'\d+(?:\.\d+)?', s):
        raise ValueError(f'Geen geldig bedrag: {waarde!r}')
    return round(float(s), 2)


def hoofd(argv=None):
    args = sys.argv[1:] if argv is None else argv
    if len(args) != 2:
        raise SystemExit('Gebruik: python3 stappen/maak.py doseren.csv JJJJ-MM-DD')
    bestand, datum_str = args
    datum = date.fromisoformat(datum_str).isoformat()

    with open(bestand, encoding='utf-8-sig', newline='') as f:
        rows = [[cel.strip() for cel in rij] for rij in csv.reader(f)]

    stappen = []
    totaal_rij = None
    pers_samen = None

    for rij in rows:
        if not rij or not rij[0]:
            continue
        if len(rij) >= 9 and re.fullmatch(r'[0-6]', rij[0]):
            nr = int(rij[0])
            if any(s['nr'] == nr for s in stappen):
                continue
            mensen = bedrag(rij[3])
            materiaal = bedrag(rij[4])
            vervoer = bedrag(rij[5])
            samen = bedrag(rij[6])
            open_posten = int(bedrag(rij[8]))
            if abs((mensen + materiaal + vervoer) - samen) > 0.02:
                raise ValueError(f'Som klopt niet bij stap {nr}: {mensen}+{materiaal}+{vervoer} != {samen}')
            stappen.append({
                'nr': nr,
                'naam': rij[1],
                'mensen': mensen,
                'materiaal': materiaal,
                'vervoer': vervoer,
                'samen': samen,
                'open': open_posten,
            })
        elif len(rij) >= 9 and rij[0] == 'TOTAAL':
            totaal_rij = {
                'mensen': bedrag(rij[3]),
                'materiaal': bedrag(rij[4]),
                'vervoer': bedrag(rij[5]),
                'samen': bedrag(rij[6]),
                'open': int(bedrag(rij[8])),
            }
        elif rij[0].startswith('Pers'):
            m = re.search(r'€\s*(\d+(?:\.\d+)?)', rij[0])
            if m:
                pers_samen = round(float(m.group(1)), 2)

    stappen.sort(key=lambda s: s['nr'])
    if len(stappen) != 7 or [s['nr'] for s in stappen] != list(range(7)):
        raise ValueError(f'Verwacht 7 stappen (0..6), gevonden: {[s["nr"] for s in stappen]}')

    som_samen = round(sum(s['samen'] for s in stappen), 2)
    som_open = sum(s['open'] for s in stappen)
    if totaal_rij is None:
        totaal_rij = {
            'mensen': round(sum(s['mensen'] for s in stappen), 2),
            'materiaal': round(sum(s['materiaal'] for s in stappen), 2),
            'vervoer': round(sum(s['vervoer'] for s in stappen), 2),
            'samen': som_samen,
            'open': som_open,
        }
    elif abs(totaal_rij['samen'] - som_samen) > 0.02 or totaal_rij['open'] != som_open:
        raise ValueError(f'Totaalrij wijkt af van som der stappen: {totaal_rij} vs {som_samen}/{som_open}')

    if pers_samen is None:
        raise ValueError('Pers-regel niet gevonden in CSV-export')

    data = {
        'datum': datum,
        'stad': 'Lagos',
        'ontwerp': 'C',
        'stappen': stappen,
        'totaal': totaal_rij,
        'pers': {
            'samen': pers_samen,
            'grof': True,
        },
    }

    uit = Path(__file__).with_name('data.js')
    uit.write_text(
        '// Bron: tabblad Doseren (ontwerp C, Lagos), gegenereerd met stappen/maak.py. Bedragen in euro.\n'
        'window.STAPPEN_DATA = ' + json.dumps(data, ensure_ascii=False, indent=2) + ';\n',
        encoding='utf-8',
    )


if __name__ == '__main__':
    hoofd()
