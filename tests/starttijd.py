"""Meet de eerste taakvraag met een lege cache. Draai python3 tests/starttijd.py.
Gebruik --snel voor één stad. Gebruik dezelfde pc en belasting bij vergelijken.
De bytekolom telt ontvangen inhoud tot de eerste vraag, na eventuele decompressie.
"""
import argparse
import csv
import itertools
import re
import shutil
import sys
import time

from alles import FOUTEN, pagina, server, sync_playwright

STEDEN = ('kumasi', 'kitale', 'nairobi', 'kampala', 'kigali', 'lagos', 'dakar', 'conakry')


def meet_taak(browser, basis, stad, taak, breed):
    with pagina(browser, basis, (breed, 'en', 'light', True), [stad], taak=True) as p:
        p.set_default_timeout(45000)
        p.set_default_navigation_timeout(55000)
        cdp = p.context.new_cdp_session(p)
        cdp.send('Network.enable')
        cdp.send('Network.emulateNetworkConditions', dict(
            offline=False, latency=150, downloadThroughput=200000, uploadThroughput=200000))
        cdp.send('Emulation.setCPUThrottlingRate', {'rate': 4})
        ontvangen = []
        cdp.on('Network.dataReceived', lambda e: ontvangen.append(e['dataLength']))
        start = time.monotonic()
        p.goto(f'{basis}/?lang=en#i-am-data-collector/{stad}', wait_until='commit')
        p.locator('#rdgo').click()
        bord = p.locator('#washwrap')
        code = p.locator('.tcode', has_text=re.compile(taak + '$'))
        bord.locator('.trow').filter(has=code).click()
        bord.locator('.tstart').click()
        vraag = bord.locator('.knob').first
        vraag.wait_for()
        duur = round(time.monotonic() - start, 2)
        inhoud = sum(ontvangen)
        # Later geladen onderdelen mogen de al geopende taak niet sluiten.
        p.wait_for_load_state('load')
        p.wait_for_timeout(700)
        if not vraag.is_visible():
            raise RuntimeError(f'{stad} {taak} {breed} vraag verdwenen')
        return duur, inhoud


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--snel', action='store_true')
    args = parser.parse_args()
    steden = STEDEN[:1] if args.snel else STEDEN
    tabel = csv.writer(sys.stdout)
    tabel.writerow(['stad', 'taak', 'breedte', 'seconden', 'bytes_tot_vraag'])
    with server() as basis, sync_playwright() as pw:
        browser = pw.chromium.launch(executable_path=shutil.which('chromium'),
            args=['--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1',
                  '--disable-background-networking', '--proxy-server=http://127.0.0.1',
                  '--proxy-bypass-list=127.0.0.1'])
        for geval in itertools.product(steden, ('DC-T0', 'DC-T0b', 'DC-T2'), (320, 390)):
            tabel.writerow([*geval, *meet_taak(browser, basis, *geval)])
            sys.stdout.flush()
        browser.close()
    if FOUTEN:
        raise RuntimeError(dict(FOUTEN))


if __name__ == '__main__':
    main()
