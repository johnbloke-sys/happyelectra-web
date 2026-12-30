"""Gebruik python3 scenarios/maak.py tabblad.csv JJJJ-MM-DD met de wijzigingsdatum van 02.32."""
import csv
import json
import re
import sys
from datetime import date
from pathlib import Path

bestand, datum = sys.argv[1:]
datum = date.fromisoformat(datum).isoformat()
with open(bestand, encoding='utf-8-sig', newline='') as f:
    rows = [[x.strip() for x in r] for r in csv.reader(f)]
    rows = [r for r in rows if len(r) >= 2]


def uniek(keuzes, naam):
    if len(keuzes) != 1:
        raise ValueError(f'Ontbrekend of dubbel: {naam}')
    return keuzes[0]


def vanaf(titel):
    begin = uniek([i for i, r in enumerate(rows) if titel in r[1]], titel)
    return rows[begin+1:]


def regel(naam, deel):
    return uniek([r for r in deel if r[0] == naam], naam)


def bedrag(s):
    s = s.replace('€', '').strip()
    if not re.fullmatch(r'(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d+)?', s):
        raise ValueError(f'Geen bedrag in het formaat van 02.32: {s!r}')
    return float(s.replace(',', ''))


# Koppen met een plaatsnaam kunnen ook de toevoeging '• schatting' hebben.
steden = 'Kumasi Kitale Nairobi Conakry Dakar Lagos Kampala Kigali Gemiddeld'.split()
motoren = ['nieuwe wissermotor', 'gebruikte wissermotor', 'reductiemotor', 'borstelloze motor']
data = dict(datum=datum, motoren=motoren, plaatsen={s: {} for s in steden})


def waarden(r):
    kop = next(k for k in reversed(rows[:rows.index(r)])
               if k[0] == 'Onderdeel' and 'Gemiddeld' in k)
    namen = [x.split('•')[0].strip() for x in kop]
    return {s: bedrag(r[uniek([i for i, x in enumerate(namen) if x == s], s)]) for s in steden}


scenario = vanaf('Drie scenario’s per stad · euro’s exclusief open prijzen')
open_prijzen = vanaf('Open prijzen en meerkosten bij directe bouw')
inzicht = vanaf('Inzicht voor het gezamenlijke besluit')
tweede = waarden(regel("Motor twee later kopen", inzicht))
keuzes = [r for r in rows if len(r) >= 4 and all(r[1:4]) and r[1].startswith('Basis (')]
aandrijving = regel('M7 • Aantal motoren (test!)', keuzes)
wielen = regel('M12 • Steunwielen & lagers', keuzes)
for i, (letter, label) in enumerate(zip('ABC', ['Basis', 'Slim', 'Extreem']), 1):
    naam = f'{letter} · {label}'
    kop = uniek([j for j, r in enumerate(scenario) if r[1].startswith(naam) and '•' in r[1]], naam)
    einde = next(j for j in range(kop+1, len(scenario)) if not scenario[j][0] and scenario[j][1])
    blok = scenario[kop+1:einde]
    kosten = {f'{soort}{niveau}': waarden(regel(f'{soort} · {niveau}', blok))
              for soort in ['Eerste', 'Volgende'] for niveau in ['laag', 'gewoon', 'hoog']}
    openstaand = waarden(regel(naam+' · open', open_prijzen))
    types = [waarden(regel(f'{letter} • {m}', inzicht)) for m in motoren]
    for stad in steden:
        if not openstaand[stad].is_integer():
            raise ValueError(stad)
        d = {k: v[stad] for k, v in kosten.items()}
        for soort in ['Eerste', 'Volgende']:
            if not 0 < d[soort+'laag'] <= d[soort+'gewoon'] <= d[soort+'hoog']:
                raise ValueError(stad+' '+naam)
        d.update(open=int(openstaand[stad]), motorprijzen=[m[stad] for m in types],
                 aantal=int(re.search(r'(\d+) motor', aandrijving[i])[1]),
                 wielen=int(re.search(r'(\d+) (?:gelagerde steunwielen|wielen)', wielen[i])[1]))
        if letter == "C":
            d["tweede"] = tweede[stad]
        data['plaatsen'][stad][letter] = d

kantel = vanaf('D · Kantelbare ton    •')
extra = {n: waarden(regel('Verschil D t.o.v. A · '+n, rows))
         for n in ('laag', 'gewoon', 'hoog')}
open_d = waarden(regel('D · Kantelbare ton · open', kantel))
for stad, ontwerpen in data['plaatsen'].items():
    a = ontwerpen['A']
    d = a.copy()
    for niveau, verschil in extra.items():
        for soort in ('Eerste', 'Volgende'):
            k = soort+niveau
            d[k] = waarden(regel(soort+' · '+niveau, kantel))[stad]
            if abs(d[k]-a[k]-verschil[stad]) > 0.011:
                raise ValueError(f'Verschil D-A klopt niet: {stad} {k}')
    if open_d[stad] != a['open']+6:
        raise ValueError(f'Controleer open posten D: {stad}')
    d['open'] = int(open_d[stad])
    # Dezelfde aandrijving als A. De bron rondt motorvarianten af op hele euro’s.
    d['motorprijzen'] = [round(v+extra['gewoon'][stad]) for v in a['motorprijzen']]
    d['motorprijzen'][0] = round(d['Eerstegewoon'])
    ontwerpen['D'] = d

Path(__file__).with_name('data.js').write_text(
    '// Bron 02.32, gegenereerd met maak.py. Bedragen in euro.\nwindow.ONTWERPEN = ' +
    json.dumps(data, ensure_ascii=False, indent=2) + ';\n', encoding='utf-8')
