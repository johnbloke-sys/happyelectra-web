"""Opdracht 67. Draai naast berekening.py uit opdracht 66. Alleen tekstuitvoer.
B = bronwaarden uit opdracht 66 en 67. A = alle proefmaten en uitkomsten.
Zie ontwerp-2.md voor de aannames. Eenheden mm, N, kg, s, MPa tenzij aangegeven.
"""

import sys

sys.dont_write_bytecode = True
from collections import Counter
from itertools import combinations
from math import acos, hypot, sin, cos, radians, pi, sqrt, dist, ceil
from contextlib import redirect_stdout
from io import StringIO
import berekening as oud
from berekening import GAT, MAAT, RHO, G, DOEL, profiel, tabel, rij


# A. De hele wieg, ook de korte steunen, krijgt dezelfde maat.
def groot(i):
    return 300 <= i <= 345 or i in (247, 249)


def zaagplan():
    for breed in (False, True):
        stukken = [
            l + 3 for i, (l, plat) in MAAT.items() if not plat and groot(i) == breed
        ]
        if breed:
            stukken += [503] * 4
        staven = []
        for l in sorted(stukken, reverse=True):
            for j, s in enumerate(staven):
                if s + l <= 6000:
                    staven[j] += l
                    break
            else:
                staven.append(l)
        assert len(staven) == (3 if breed else 4)
        rij(50 if breed else 40, len(staven), staven)


def bewegend(t, water, breed=True, steun=True):
    # B hoge belading inclusief 15 kg nat wasgoed. A toevoegingen op oude hartlijnen.
    delen = [(m, x, y) for _, m, x, y, los in oud.massa(40, 1, "H", t, water) if los]
    if breed:
        for i, (l, plat) in MAAT.items():
            if 300 <= i <= 345 and not plat:
                delen.append((2 * (50 - oud.breedte(i, 40)) * t * l * RHO, *oud.XY[i]))
    if steun:
        delen.append((4 * 500 * t * (2 * (50 if breed else 40) - t) * RHO, 700, 550))
    # A voorlopige gezamenlijke reserve voor kraan, koppelingen en bewegend beslag.
    delen.append((5, 600, 700))
    m = sum(a for a, x, y in delen)
    return m, sum(a * x for a, x, y in delen) / m, sum(a * y for a, x, y in delen) / m


def buiging():
    print("\n### A · Sterkte bij volle hoge schok, vereiste factor 1,50")
    tabel(
        "variant|t|kg draaiend|lager N|rail MPa|balk MPa|factor 235|factor 180|max. rail mm bij 180|verschil moment %"
    )
    for letter, breed, steun in [
        ("a", False, True),
        ("b", True, False),
        ("c", True, True),
    ]:
        for t in (3, 2.5):
            m, *_ = bewegend(t, 35, breed, steun)
            P = 0.75 * 2 * m * G
            b = 50 if breed else 40
            L = 200 if steun else 802
            W = profiel(b, t, 13, 23.5)[3]
            S = P * L / 4 / W
            B = P * 102 / 4 / profiel(b, t, 13, 20)[3]
            # A tweede methode: snedemomenten uit de linker reactie en werkelijke excentriciteit.
            a = 100 if steun else 465 - 15
            links = P * (L - a) / L
            controle = max(links * x - P * max(0, x - a) for x in range(L + 1))
            assert abs(controle - P * a * (L - a) / L) < 1e-6
            rij(
                letter,
                t,
                m,
                P,
                S,
                B,
                235 / max(S, B),
                180 / max(S, B),
                4 * 180 * W / (P * DOEL),
                100 * (controle / (P * L / 4) - 1),
            )
    print("\n### A · Lokale belasting, dun staal, variant c")
    P = 0.75 * 2 * bewegend(2.5, 35)[0] * G
    tabel("onderdeel|vraag N|spanning MPa|factor 180")
    for naam, F, arm, d, y in [
        ("wielbalk halve last", P / 2, 160 * 460 / 620, 13, 20),
        ("wielbalk alle last", P, 160 * 460 / 620, 13, 20),
        ("onderrail tussen steunpunten, 200 mm", P, 50, 13, 20),
        ("onderrail last op 594", P, 394 * 101 / 495, 13, 20),
        ("onderrail last in midden", P, 495 / 4, 13, 20),
    ]:
        S = F * arm / profiel(50, 2.5, d, y)[3]
        rij(naam, F, S, 180 / S)
    A, J, *_ = profiel(50, 2.5, 9, 25)
    F = P / (2 * sin(radians(45)))
    rij("druk per schoor bij 45°", F, F / A, 180 * A / F)
    print(
        f"\nA Ideale kniklast schoor van 500 mm {pi**2*oud.E*J/500**2:.0f} N. Eén M8 in stuik bij deze kracht {F/(8*2.5):.1f} MPa."
    )


def kantel():
    print("\n### A · Zwaartepunt van bewegende delen en kantelmoment")
    tabel(
        "water l|kg|x mm|y mm|statisch 0 / 30 / 60° Nm|piek oude as Nm|piek proefas Nm|piek proefas ruime grens Nm"
    )
    piek = 0
    for water in (35, 30, 20, 15, 2, 0):
        m, x, y = bewegend(3, water)

        def moment(h, X, Y):
            a = radians(h)
            return m * G * ((x - X) * cos(a) + (y - Y) * sin(a)) / 1000

        def maximum(X, Y, r):
            return 2 * (
                max(abs(moment(h / 10, X, Y)) for h in range(601))
                + (water + 15) * G * r
            )

        ruim = maximum(657, 620, hypot(0.375, 0.24))
        piek = max(piek, ruim)
        rij(
            water,
            m,
            x,
            y,
            " / ".join(f"{moment(h,600,700):.1f}" for h in (0, 30, 60)),
            maximum(600, 700, 0.24),
            maximum(657, 620, 0.24),
            ruim,
        )
    # A ook oorspronkelijke as en beide diktes meenemen bij dimensionering.
    piek = max(
        piek,
        max(
            2 * G * (m * hypot(x - X, y - Y) / 1000 + (v + 15) * hypot(0.375, 0.24))
            for v in (0, 35)
            for t in (2.5, 3)
            for X, Y in [(600, 700), (657, 620)]
            for m, x, y in [bewegend(t, v)]
        ),
    )
    T = ceil(piek * DOEL / 50) * 50
    print(f"\nA Bovengrens {piek:.1f} Nm, met reserve naar boven afgerond {T} Nm.")
    tabel("onderdeel|arm m|N bij gelijke verdeling|N alleen")
    for naam, r in [("borgpen", 0.4), ("eindstop", 0.35), ("remreactie op steun", 0.3)]:
        rij(naam, r, T / (2 * r), T / r)
    print(
        f"\nA Krukkracht {T/(60*.5*.30):.1f} N. Penafschuiving {T/.4/(2*pi*6**2):.1f} MPa, stuik middenoor {T/.4/(12*6):.1f} MPa."
    )
    return T


def gaten():
    # A maten per bestaand onderdeel vanaf hetzelfde referentie-uiteinde, behalve verlengde platen.
    nieuw = {}

    def voeg(i, a, x, y, d, u, v):
        nieuw.setdefault(i, []).append((a, x, y, d, u, v))

    for i, groep in GAT.items():
        for a, x, y, d in groep:
            u, v = x, y
            if i in (313, 314, 331, 332, 311, 329):
                v = 20
            if i in (363, 365) and x == 20:
                u = 15
            if i in (492, 501) and x == 28:
                u = 18
            if i in (270, 277):
                u = x + 10
            if 336 <= i <= 339 and d == 9:
                u, v = (18 if x == 20 else 642), 18
                voeg(i, a, None, None, d, 38 if x == 20 else 622, 38)
            if i in (301, 319) and (i, a) in [(301, "A"), (319, "B")]:
                # A plaatselijke assen van de overlappende benen, positief naar de teen
                teken = 1 if x in (162, 596) else -1
                u, v = x - 2 * teken, 18
                voeg(i, a, None, None, d, x + 18 * teken, 38)
            voeg(i, a, x, y, d, u, v)
    for i, a in [(300, "A"), (318, "B"), (301, "B"), (319, "A")]:
        for x in ((365, 565) if i in (300, 318) else (200, 695)):
            voeg(i, a, None, None, 9, x, 25)
    print("\n### B oude gaten en A voorstel · alle maten in mm")
    tabel("nr B|vlak B|Ø|oud x,y|nieuw x,y")
    groepen = Counter()
    for i, regels in nieuw.items():
        vlakgaten = {}
        for a, x, y, d, u, v in regels:
            vlakgaten.setdefault(a, []).append((u, v, d))
            if i in (
                313,
                314,
                331,
                332,
                311,
                329,
                363,
                365,
                492,
                501,
                270,
                277,
                336,
                337,
                338,
                339,
                301,
                319,
                300,
                318,
            ):
                rij(i, a, d, "extra" if x is None else f"{x:g}, {y:g}", f"{u:g}, {v:g}")
        for a, g in vlakgaten.items():
            lengte = 200 if i in (270, 277) else MAAT[i][0]
            breedte = 50 if groot(i) and not MAAT[i][1] else oud.breedte(i, 40)
            for x, y, d in g:
                assert min(x, lengte - x, y, breedte - y) >= 1.2 * d, (i, x, y)
            for p, q in combinations(g, 2):
                assert dist(p[:2], q[:2]) >= 2.4 * max(p[2], q[2]), (i, p, q)
            groepen[(lengte, breedte, MAAT[i][1], tuple(sorted(g)))] += 1
    aantal = sum(map(len, nieuw.values())) + 8
    paren = sum(len(key[-1]) * (n // 2) for key, n in groepen.items()) + 4
    print(
        f"\nA Inclusief nieuwe schoren {aantal} posities. Maximaal {paren} dubbele boorgangen bij identieke vlakpatronen."
    )
    return aantal, paren


def aftap():
    # A ronde binnenvorm zonder was of ribben, sneden haaks op de tonas.
    def liters(h, stappen):
        R = 0.24
        ds = 0.75 / stappen
        som = 0
        for i in range(stappen):
            z = (h - (i + 0.5) * ds * 0.5) / cos(pi / 6)
            if z <= 0:
                break
            a = R - z
            som += R * R * acos(a / R) - a * sqrt(R * R - a * a)
        return som * ds * 1000

    print("\n### A · Water onder de onderrand van de open kraan")
    tabel(
        "hoogte boven diepste punt mm|rest liter|verschil met half zoveel sneden in ml"
    )
    for h in (0.02, 0.04, 0.06, 0.08, 0.10):
        v = liters(h, 2000)
        rij(h * 1000, v, f"{1000*abs(v-liters(h,1000)):.4f}")
    print("\nA Proef zonder verstopping, vrije doorlaat 20 mm, uitstroomfactor 0,6.")
    tabel("waterhoogte boven kraan mm|liter per minuut")
    for h in (0.05, 0.15):
        rij(h * 1000, 0.6 * pi * 0.01**2 * sqrt(2 * G * h) * 60000)


def fundering():
    print("\n### A · Eén paneel, windproef bij 110 km/h")
    _, neer, U, H, Z, R = oud.wind(1, 110)
    # A omhullende bij kortste halve voetafstand, ongunstige drukarm
    r = 0.388
    M = max(H, Z) * 2.1535 + R * 0.9 + U * 0.395
    trek = DOEL * (U / 4 + M / (4 * r))
    print(
        f"\nA Windtrek zonder eigen gewicht per stijl {trek:.0f} N. Horizontaal totaal {DOEL*(max(H,Z)+R):.0f} N."
    )
    tabel(
        "grond|liter netto|liter bestellen|cement kg 250/300/350|zakken|factor ballast|drukindicatie kPa"
    )
    zakken = []
    for naam, V, rho, oppervlak in [
        ("hard", 4 * 0.4 * 0.4 * 0.75, 2400, 4 * 0.4 * 0.4),
        ("nat of ophoging", 1.8 * 1.8 * 0.25, 1400, 1.8 * 1.8),
    ]:
        kg = [V * 1.1 * c for c in (250, 300, 350)]
        n = [ceil(g / 50) for g in kg]
        zakken.append(n)
        factor = V * rho * G * r / (M + U * r)
        # A druk bij gelijke verdeling van het gewicht en een windkoppel tussen de voetparen
        druk = ((2400 * V + 300) * G + DOEL * neer + DOEL * M / r) / oppervlak / 1000
        rij(
            naam,
            1000 * V,
            1100 * V,
            " / ".join(f"{g:.1f}" for g in kg),
            n,
            factor,
            druk,
        )
    return zakken


def kosten(aantal, paren, zakken):
    # B hergebruik de gevalideerde oude prijsregels zonder kopie van de prijslijst.
    f = StringIO()
    with redirect_stdout(f):
        oud.kosten()
    regels = {}
    for l in (
        f.getvalue().split("#### Aantal panelen 1")[1].split("####")[0].splitlines()
    ):
        if " / " in l and l.startswith("|"):
            velden = l.split("|")
            regels[velden[1]] = [float(velden[i].split(" / ")[0]) for i in [2, 5, 8]]

    def zoek(prefix):
        return next(v for k, v in regels.items() if k.startswith(prefix))

    print("\n### A · Werk, materialen en vervoer, GHS / EUR per cel")
    tabel("post|oud laag|nieuw laag|oud basis|nieuw basis|oud hoog|nieuw hoog")
    nul = [0] * 3
    totaal = [0] * 3

    def post(naam, oudprijs, nieuw, meetellen=True):
        rij(
            naam,
            *(f"{x:.2f} / {x/13:.2f}" for paar in zip(oudprijs, nieuw) for x in paar),
        )
        if meetellen:
            for j, x in enumerate(nieuw):
                totaal[j] += x

    # A alleen een deel van de theoretische paren. Tijdwinst per paar na opspannen.
    minuten = [
        aantal * d - min(paren, p) * w + mal
        for d, p, w, mal in [(3, 140, 2, 60), (6, 120, 4, 90), (9, 80, 5, 120)]
    ]
    post("Boren met mal", zoek("Boren"), [m * 20 / 60 for m in minuten])
    for prefix in ["Zagen", "Hulp", "Voeten", "Paneel plaatsen"]:
        post(prefix, zoek(prefix), zoek(prefix))
    post("Extra staalwerk en passing", nul, [2 * 20, 4 * 20, 8 * 20])
    post("Extra grondwerk hard", nul, [2 * 17.5, 4 * 17.5, 8 * 17.5])
    post("Werk samen", zoek("Werk samen"), totaal, False)
    post("Hoek 40, vier staven", zoek("Hoek hoofd"), oud.BOM[16])
    post("Hoek 50, drie staven", nul, [v * 0.75 * 291 / 231 for v in oud.BOM[16]])
    post("Oude kleine hoek", zoek("Hoek klein"), nul)
    start = False
    for k, v in regels.items():
        if k.startswith("Plat B"):
            start = True
        if k == "Werk en bekende materialen":
            break
        if not start or k.startswith("Cement"):
            continue
        nieuw = v
        if k.startswith(("Framebout", "Framemoer", "Framering")):
            nieuw = [x * 162 / 146 for x in v]
        if k == "Platen op gewicht":
            nieuw = [
                x + 2 * 20 * 190 * 6 * RHO * prijs for x, prijs in zip(v, (10, 13, 18))
            ]
        if k.startswith("Dop klein"):
            nieuw = nul
        if k.startswith("Zand"):
            nieuw = [x * 0.48 / (0.03 * pi) for x in v]
        post(k, v, nieuw)
    cement = zoek("Cement")
    post("Cement hard", cement, [a * b for a, b in zip(zakken[0], cement)])
    post("Werk en bekende materialen", zoek("Werk en bekende"), totaal, False)
    post("Deelvracht", zoek("Deelvracht"), [300, 450, 600])
    oudprijs = zoek("Deelsom")
    post("Deelsom hard", oudprijs, totaal, False)
    post("Verschil hard", nul, [a - b for a, b in zip(totaal, oudprijs)], False)
    nat = [
        x + (v - u) * c + extra * 17.5 + z * 0.33 / (0.03 * pi)
        for x, u, v, c, extra, z in zip(
            totaal, *zakken, cement, (4, 8, 16), oud.BOM[15]
        )
    ]
    post("Deelsom nat incl. extra werk, zand en cement", oudprijs, nat, False)
    site = [2323, 3082, 4623]
    post("B site alleen frame", site, site, False)
    vergelijk = [
        x
        - w
        - v
        - sum(
            zoek(p)[i]
            for p in [
                "Paneel B88",
                "Klem B90",
                "Klembout",
                "Klemmoer",
                "Klemrubber",
                "Kastplaat",
            ]
        )
        for i, (x, w, v) in enumerate(
            zip(oudprijs, zoek("Werk samen"), zoek("Deelvracht"))
        )
    ]
    print("\nA Vergelijking na weglaten van werk, vracht, paneelset en kastplaat")
    tabel("scenario|oud geschoond GHS|site GHS|onverklaard verschil GHS|verschil EUR")
    for k, a, b in zip(["laag", "basis", "hoog"], vergelijk, site):
        rij(k, a, b, a - b, (a - b) / 13)


def rapport():
    print(
        "## Rekenbijlage · A voor alle uitkomsten en proefmaten, B voor broncodes en oude gatmaten"
    )
    print("\n### A · Staven met zaagverlies in mm")
    tabel("maat|aantal|benutting")
    zaagplan()
    buiging()
    kantel()
    aftap()
    aantal, paren = gaten()
    zakken = fundering()
    kosten(aantal, paren, zakken)


if __name__ == "__main__":
    rapport()
