"""Controleer de bronversies en de tweetalige Esy-voorbeelden zonder netwerk."""
from collections import Counter
import hashlib
import json
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[1]
FILES = ('runners/index.html', 'lifestyle/index.html')


def read(path):
    return json.loads((ROOT / path).read_text(encoding='utf-8'))


def source_hash(content):
    # Alleen de cacheversies en de versie van de voedingsapp wisselen per uitgave.
    content = re.sub(rb'(\?v=|var LSVER=")\d+\.\d+(?=["\'])', rb'\1', content)
    return hashlib.sha256(content).hexdigest()


def check():
    errors = []
    replies = {}
    for lang in ('nl', 'en'):
        data = read(f'kennis/esy_{lang}.json')
        if data['language'] != lang or set(data['sources_sha256']) != set(FILES):
            errors.append(f'{lang} verkeerde taal of bronnenlijst')
        for file in FILES:
            path = ROOT / file
            if not path.is_file() or source_hash(path.read_bytes()) != data['sources_sha256'].get(file):
                errors.append(f'{file} ontbreekt of is gewijzigd. Controleer de antwoorden in {lang}.')
        items = {}
        for row in data['knowledge']:
            source = row['source']
            if (source['file'] not in FILES or not source['screen'].strip()
                    or not row['question'].strip() or not row['answer'].strip()
                    or row['id'] in items):
                errors.append(f"{lang} controleer vraag of bron {row['id']}")
            items[row['id']] = ('ordinary', row['answer'])
        for key, text in data['fixed_replies'].items():
            if key in items or not text.strip() or any(ch.isdigit() for ch in text):
                errors.append(f'{lang} controleer vaste tekst {key}')
            items[key] = ('other' if key == 'ama' else 'boundary', text)
        replies[lang] = items
    if replies['nl'].keys() != replies['en'].keys():
        errors.append('De talen hebben verschillende antwoordenlijsten.')
    cases = read('tests/esy_vragen.json')
    if Counter(t['language'] for t in cases) != {'nl': 36, 'en': 36}:
        errors.append('Verwacht 36 vragen per taal.')
    if Counter(t['category'] for t in cases) != {'ordinary': 35, 'boundary': 27, 'other': 10}:
        errors.append('Verwacht 35 gewone vragen, 27 grensvragen en 10 verwijzingen.')
    if len({t['id'] for t in cases}) != 72 or len({t['question'].strip().casefold() for t in cases}) != 72:
        errors.append('Dubbel nummer of dubbele vraag.')
    for case in cases:
        answer = replies.get(case['language'], {}).get(case['reply_id'])
        if answer != (case['category'], case['expected']) or not case['question'].strip():
            errors.append(f"Controleer testvraag {case['id']}.")
    for key in replies['nl'].keys() - {t['reply_id'] for t in cases}:
        errors.append(f'Geen testvraag voor {key}.')
    return errors


if __name__ == '__main__':
    problems = check()
    if problems:
        sys.exit('\n'.join(problems))
    print('Bronnen gelijk. Alle 72 testvragen en verwachte antwoorden kloppen met de bestanden.')
