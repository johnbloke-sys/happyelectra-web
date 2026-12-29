"""Test de leeftijdsgrens met lokale fictieve gegevens, zonder webserver of alarmen."""
import json
from datetime import datetime, timezone
from pathlib import Path
import shutil
import subprocess
import tempfile

WASH = Path(__file__).resolve().parents[1] / 'wash'


def controle(mapnaam):
    # Gebruik alleen de tijdelijke opslag, ook op een machine met productieconfiguratie.
    bron = (WASH / 'runners.php').read_text()
    bron = bron.replace('/etc/happyelectra/wash-config.php', 'geen-config.php')
    bron = bron.replace('php://input', 'php://stdin')
    (mapnaam / 'test.php').write_text(bron)
    shutil.copy(WASH / 'maan.php', mapnaam)
    bestand = mapnaam / 'he_runners/he_runners.json'

    def vraag(act, **data):
        invoer = dict(sec='s' * 24, act=act, **data)
        antwoord = subprocess.run(
            ['php', '-d', f'sys_temp_dir={mapnaam}', '-r',
             '$_SERVER["REQUEST_METHOD"]="POST"; require "test.php";'],
            input=json.dumps(invoer), text=True, capture_output=True, check=True, cwd=mapnaam)
        assert not antwoord.stderr, antwoord.stderr
        return json.loads(antwoord.stdout)

    dag = datetime.now(timezone.utc).date().isoformat()
    profiel = dict(n='Tempo', c='GH', runs=[dict(i='testloop1', d=dag, k=3, m=0)])
    for fout in [dict(lf=1, oud=True), dict(lf=0), dict(a=2), dict(lf='2')]:
        assert vraag('opslaan', **profiel, **fout)['fout'] == 'leeftijd'
    assert vraag('opslaan', **profiel, lf=2)['n'] == 1
    tk = 't' * 32

    def team(wat, **data):
        return vraag('team', wat=wat, tk=tk, **data)

    assert team('maak', lf=2, n='Groep', c='GH')['ok']
    assert not team('erbij', namen=['Test'], lft=True, jong=[0], oud=True, lf=2)['ok']
    lid = team('erbij', namen=['Test'], lft=True, lf=2)['leden'][0]['id']
    assert not team('lidlft', id=lid, lf=1, oud=True)['ok']
    assert team('training', b='training1', d=dag, r=[[lid, 3]])['leden'][0]['nu'] == 3

    # Boots twee bestaande profielen na, met en zonder telefoon.
    db = json.loads(bestand.read_text())
    for loper in db['p'].values():
        loper.update(lf=1, jo=loper['s'])
    bestand.write_text(json.dumps(db))
    assert vraag('opslaan', **profiel, lf=2)['fout'] == 'jong'
    for opties in [{}, dict(maand=True), dict(plaatje=True)]:
        bord = vraag('bord', **opties)
        assert bord['n'] == 0 and not bord['rows'] and not bord.get('mijn')
    assert not team('lidlft', id=lid, lf=2)['ok']
    assert not team('code', id=lid)['ok']
    assert team('training', b='training2', d=dag, r=[[lid, 5]])['nee']
    assert json.loads(bestand.read_text())['p'] == db['p']


if __name__ == '__main__':
    with tempfile.TemporaryDirectory() as pad:
        controle(Path(pad))
    print('Leeftijd, trainer, scorebord en gegevensbehoud in orde.')
