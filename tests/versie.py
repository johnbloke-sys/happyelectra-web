"""Alleen voor Claude. Voorbeeld: python3 tests/versie.py 0.500 2027-01-03T14:30 [--schrijf]"""
import argparse
from datetime import datetime
import json
from pathlib import Path
import re

ROOT = Path(__file__).resolve().parents[1]
MAAND = {
    'nl': 'januari februari maart april mei juni juli augustus september oktober november december',
    'en': 'January February March April May June July August September October November December',
    'fr': 'janv. févr. mars avr. mai juin juil. août sept. oct. nov. déc.',
    'es': 'ene. feb. mar. abr. may. jun. jul. ago. sept. oct. nov. dic.',
    'sw': 'Jan Feb Mac Apr Mei Jun Jul Ago Sep Okt Nov Des',
    'tw': 'Ɔpɛpɔn Ogyefuo Ɔbɛnem Oforisuo Kotonimma Ayɛwohomumɔ Kitawonsa Ɔsannaa Ɛbɔ Ahinime Obubuo Ɔpɛnimma',
    'su': 'Zanwiye Fevuriye Marisi Awirili Me Zuwen Zuye Ut Sɛtanburu Ɔkutoburu Nowanburu Desanburu',
}


def eenmaal(tekst, patroon, nieuw, pad):
    uit, aantal = re.subn(patroon, lambda _: nieuw, tekst)
    if aantal != 1:
        raise SystemExit(f'{pad} verwacht één keer {patroon}, vond {aantal}')
    return uit


def wijzigingen(versie, datum):
    oud = re.search(r"var VNUM='(\d+\.\d+)'", (ROOT/'index.html').read_text())[1]
    dag = {t: f'{datum.day} {m.split()[datum.month-1]} {datum.year}' for t,m in MAAND.items()}
    tijden = [t+':'+json.dumps(datum.strftime('%H:%M')+(', ' if t in ('nl','en') else ' ')+d,
                              ensure_ascii=False) for t,d in dag.items()]
    plan = {}
    for pad in ROOT.rglob('*'):
        if pad.suffix not in ('.html', '.js', '.php') or pad.is_symlink() or 'tests' in pad.parts:
            continue
        naam = pad.relative_to(ROOT).as_posix()
        bron = pad.read_bytes().decode()
        # Alleen cacheparameters, nooit voedingswaarden of historische opmerkingen.
        uit = re.sub(r'([?&]v(?:er)?=)' + re.escape(oud) + r'(?![\d.])',
                     lambda m: m[1]+versie, bron)
        if naam == 'index.html':
            uit = uit.replace(f"var VNUM='{oud}'", f"var VNUM='{versie}'")
            uit = eenmaal(uit, r'var DT=\{[^\n]+?\};', 'var DT={'+','.join(tijden)+'};', pad)
        elif naam == 'sw.js':
            uit = eenmaal(uit, 'zonton-pwa-v2-'+oud.replace('.','')+r"(?=')",
                          'zonton-pwa-v2-'+versie.replace('.',''), pad)
        elif naam == 'lifestyle/index.html':
            uit = eenmaal(uit, re.escape(f'var LSVER="{oud}"'), f'var LSVER="{versie}"', pad)
        elif naam == 'wash/werklijst.php':
            uit = eenmaal(uit, r"'op' => '[^']+', 'v' => '"+re.escape(oud)+"'",
                          f"'op' => '{dag['nl']}', 'v' => '{versie}'", pad)
        if uit != bron:
            plan[pad] = uit
    return plan


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('versie')
    parser.add_argument('datum', type=lambda s: datetime.strptime(s, '%Y-%m-%dT%H:%M'))
    parser.add_argument('--schrijf', action='store_true')
    args = parser.parse_args()
    if not re.fullmatch(r'\d+\.\d+', args.versie):
        parser.error('Gebruik cijfers met één punt')
    plan = wijzigingen(args.versie, args.datum)
    for pad, inhoud in plan.items():
        print(pad.relative_to(ROOT))
        if args.schrijf:
            pad.write_bytes(inhoud.encode())
    print(len(plan), 'bestanden', 'gewijzigd' if args.schrijf else 'voorzien (proef)')
