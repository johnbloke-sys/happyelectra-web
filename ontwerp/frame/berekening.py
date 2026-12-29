"""Frameonderzoek. Python 3, zonder netwerk. Uitvoer is de rekenbijlage van uitleg.md.
Bronnummers zijn rijen in werkboek 3 (3). Alle berekende waarden zijn aannames.
Zie uitleg.md voor eenheden, grenzen en herkomst van de scenario's.
"""

from math import pi, sin, cos, radians, hypot, sqrt, ceil, dist
from itertools import combinations, product
from collections import defaultdict

# Bron 02.26 r27-165: nummers, lengte, vlak, langs, dwars, diameter (mm).
BOOR = """237 2953 A 2060 22.5 9
237 2953 A 2443,2877 25.5 9
237 2953 A 2933 20 9
237 2953 B 1050 22 9
237 2953 B 1450 20 9
237 2953 B 1652,2648 26 9
239 2953 A 1050 22 9
239 2953 A 1450 20 9
239 2953 A 1652,2648 26 9
239 2953 B 2060 22.5 9
239 2953 B 2443,2877 25.5 9
239 2953 B 2933 20 9
241 960 A 92,868 20 9
242 2803 A 1050 22 9
242 2803 A 1450 20 9
242 2803 A 1652,2648 26 9
242 2803 B 950,2783 20 9
242 2803 B 2060 22.5 9
242 2803 B 2293,2727 25.5 9
244 2803 A 950,2783 20 9
244 2803 A 2060 22.5 9
244 2803 A 2293,2727 25.5 9
244 2803 B 1050 22 9
244 2803 B 1450 20 9
244 2803 B 1652,2648 26 9
246 960 B 92,868 20 9
247 840 B 20,419,521,820 20 9
247 840 B 470 20 13
248 840 A 22,54,147,481,531,693,786,818 20 9
249 840 A 20,419,521,820 20 9
249 840 A 470 20 13
250 840 B 22,54,147,481,531,693,786,818 20 9
251 816 B 20,796 20 9
252,253,254,255 1300 vlak 15,650,1285 20 9
256,258 40 vlak 27 28 9
257,259 40 vlak 13 32 9
260,261,264,265 910 vlak 15,455,895 20 9
262,266 60 vlak 33 25.5 9
263,267 60 vlak 27 14.5 9
268 468 A 16,66,407,452 20 9
269 424 A 16,76,356,408 20 9
270,277 180 vlak 12 43 9
270,277 180 vlak 39,141 120 9
270,277 180 vlak 44,135 75 9
270,277 180 vlak 90 120 20.5
270,277 180 vlak 167 34 9
271,278 125 vlak 14,107 20 9
271,278 125 vlak 76 65 9
271,278 125 vlak 112 101 9
272,279 162 vlak 19,52,144 20 9
272,279 162 vlak 113 65 9
272,279 162 vlak 148 101 9
273,280 125 vlak 18,110 20 9
273,280 125 vlak 43 112 9
273,280 125 vlak 80 65 9
274,281 162 vlak 18,110,143 20 9
274,281 162 vlak 43 112 9
274,281 162 vlak 80 65 9
275 468 B 16,66,407,452 20 9
276 424 B 16,76,356,408 20 9
282 806 A 18,788 20 9
282 806 B 190,616 22 9
283 806 A 190,616 22 9
283 806 B 18,788 20 9
284 826 B 18,808 20 9
284 826 B 99 18.5 9
284 826 B 417 24.5 9
285 826 A 18,808 20 9
285 826 A 99 18.5 9
285 826 A 417 24.5 9
300 840 A 15,65,767,817 20 9
300 840 A 465 23.5 13
301 840 A 162,244,596,678 20 9
301 840 B 15,65,424,494,767,817 20 9
301 840 B 655 20 13
302 465 A 20,90,445 20 9
302 465 B 60,130,304,374 20 9
303 394 A 20,90,264,334 20 9
303 394 B 304,374 20 9
311,329 240 B 220 14 9
313,332 465 A 72 15 9
313,332 465 B 20,445 14 9
314,331 465 A 20,445 14 9
314,331 465 B 72 15 9
317 111 A 20,70 20 9
317 111 B 91 20 9
318 840 B 15,65,767,817 20 9
318 840 B 465 23.5 13
319 840 A 15,65,424,494,767,817 20 9
319 840 A 655 20 13
319 840 B 162,244,596,678 20 9
320 465 A 60,130,304,374 20 9
320 465 B 20,90,445 20 9
321 394 A 304,374 20 9
321 394 B 20,90,264,334 20 9
335 111 A 91 20 9
335 111 B 20,70 20 9
336,338 660 A 180,480 20 13
336,338 660 B 20,640 20 9
337,339 660 A 20,640 20 9
337,339 660 B 180,480 20 13
340 660 B 63,113,232,432,547,597 20 9
341 660 B 63,113,156,204,456,504,547,597 20 9
342 580 A 220,360 20 9
342 580 B 23,116,164,416,464,557 20 9
343 580 A 23,557 20 9
343 580 B 220,360 22 9
344 198 vlak 109 30 9
344 198 vlak 109 170 9
345 200 vlak 58 30 9
345 200 vlak 58 170 9
362 100 B 20 20 9
364 100 B 80 20 9
363 110 A 90 20 9
363 110 B 20,85 20 9
363 110 B 50 20 13
365 110 A 20,85 20 9
365 110 A 50 20 13
365 110 B 90 20 9
484,493 90 vlak 20 20 9
484,493 90 vlak 20,70 90 9
485,494 90 vlak 20,70 90 9
485,494 90 vlak 70 20 9
486,495 90 vlak 20,70 20 9
486,495 90 vlak 20 90 9
487,496 90 vlak 20,70 20 9
487,496 90 vlak 70 90 9
488,490,497 110 vlak 20,90 20 9
488,490,497 110 vlak 20 70 9
489 110 vlak 20,90 20 9
489 110 vlak 90 70 9
498 110 vlak 20,90 70 9
498 110 vlak 90 20 9
499 110 vlak 20 20 9
499 110 vlak 20,90 70 9
491,500 40 vlak 20 20 9
492,501 130 vlak 28 76 9
492,501 130 vlak 43 50 13
492,501 130 vlak 60,110 20 9"""
# Bron 02.04 r244-372: nummer 02.26, x en hoogte in mm.
PLAATS = """237 950 726.5
239 950 726.5
241 990 2183
242 150 651.5
244 150 651.5
246 110 2033
247 550 700
248 550 300
249 550 700
250 550 300
251 110 200
252 550 1400
253 550 1400
254 550 1400
255 550 1400
256 150 1900
258 150 1900
257 950 900
259 950 900
260 971.5 1910
261 974.5 1910
264 128.5 1760
265 125.5 1760
262 971.5 1690
266 128.5 1540
263 971.5 2130
267 128.5 1980
268 400 500
269 765 500
270 600 700
277 600 700
271 232.5 350
278 232.5 350
272 867.5 350
279 867.5 350
273 214 350
280 214 350
274 886 350
281 886 350
275 400 500
276 765 500
282 153 1310
283 947 1310
284 550 1350
285 550 1350
300 640.5 719.4
301 797.5 447.47
302 380.34 370.01
303 1082.34 770.12
311 1127.33 707.18
329 1127.33 707.18
313 381.84 352.41
332 381.84 352.41
314 381.84 352.41
331 381.84 352.41
317 811.79 414.73
318 640.5 719.4
319 797.5 447.47
320 380.34 370.01
321 1082.34 770.12
335 811.79 414.73
336 554.07 353.11
338 929.92 570.11
337 625.08 394.11
339 1000.93 611.11
340 1205.48 636.83
341 239.45 534.04
342 451.95 165.98
343 864.18 403.98
344 449.86 189.6
345 818.79 402.6
362 510.06 235.33
364 510.06 235.33
363 529.7 281.31
365 529.7 281.31"""
# Bron 02.01 rijnummer en I:K herschikt naar laag, basis, hoog in GHS.
BOM = {
    15: (40, 60, 90),
    16: (388, 472, 556),
    17: (61, 74, 88),
    27: (51, 63, 76),
    32: (10, 12, 14),
    34: (72, 100, 145),
    35: (72, 100, 145),
    38: (21, 26, 36),
    39: (8, 10, 14),
    40: (3, 4, 5),
    41: (3, 4, 5),
    42: (80, 120, 200),
    45: (9, 16, 18),
    46: (6, 8, 12),
    48: (2.8, 4, 6.8),
    49: (0.8, 1.2, 2),
    50: (0.4, 0.8, 1.2),
    51: (5, 8, 14),
    53: (3, 4.5, 7.5),
    54: (1, 1.5, 2.5),
    59: (15, 24, 36),
    60: (30, 48, 72),
    62: (5, 8, 12),
    66: (60, 90, 132),
    67: (24, 36, 52.8),
    68: (16, 24, 35.2),
    88: (550, 750, 900),
    90: (48, 72, 108),
    91: (16, 6, 36),
    92: (8, 2.4, 18),
    93: (8, 12, 18),
    171: (145, 195, 265),
}
# Aannames in N, mm, kg, s, MPa. Wind en momenten ook in m en Nm.
G, E, RHO, DOEL = 9.81, 210000, 7.85e-6, 1.5
# Bron 02.12 r9,20,127-132,138,461 en 07.37 r55. Tussenwaarden aannames.
# water, was, ton, motor per stuk, wielen, paneel, stootfactor, km/h
GEVALLEN = dict(
    L=(15, 5, 6, 5, 4, 14, 1.2, 43),
    B=(20, 10, 8, 6.5, 5, 15, 1.5, 65),
    H=(35, 15, 10, 8, 6, 16.5, 2, 90),
)
STIJL = {237, 239, 242, 244}
KLEIN = {311, 329, 313, 332, 314, 331}
GAT = defaultdict(list)
MAAT = {}
XY = {}
for regel in PLAATS.splitlines():
    nr, x, y = map(float, regel.split())
    XY[int(nr)] = x, y
for regel in BOOR.splitlines():
    ids, L, vlak, xs, y, d = regel.split()
    for i in map(int, ids.split(",")):
        MAAT[i] = int(L), vlak == "vlak"
        for x in map(float, xs.split(",")):
            GAT[i].append((vlak, x, float(y), float(d)))


def breedte(i, b):
    L, plat = MAAT[i]
    if not plat:
        return 25 if i in KLEIN else b
    if i in (270, 277):
        return 190
    if 271 <= i <= 281:
        return 130
    if i in (344, 345):
        return 200
    if i in (492, 501):
        return 100
    if i in (491, 500):
        return 40
    if i >= 484:
        return 200 - L
    if i in (256, 257, 258, 259):
        return 60
    return 40


def staal(b, t):
    # Bron 02.26, 02.05 r25-28, 02.04. Nieuwe plaatjes bij benadering op knoop.
    for i, (L, plat) in MAAT.items():
        w = breedte(i, b)
        dik = t * (2 if i in (270, 277) else 1)
        A = (w if plat else 2 * w - dik) * dik
        verlies = sum(pi * d * d / 4 * dik for _, x, y, d in GAT[i])
        beweegt = 300 <= i <= 345 or (i >= 484 and i not in (492, 501))
        groep = (
            "stijl"
            if i in STIJL
            else (
                "klein"
                if i in KLEIN
                else (
                    "kruis"
                    if 252 <= i <= 267
                    else "plaat" if plat else "wieg" if beweegt else "vast"
                )
            )
        )
        x, y = XY.get(i, (530, 280) if not beweegt else (700, 500))
        yield groep, (A * L - verlies) * RHO, x, y, beweegt
    yield "buis", 2 * 120 * (40**2 - (40 - 2 * t) ** 2) * RHO, 600, 700, True


def profiel(b, t, d, a):
    # Rechthoeken minus gatstrook in staand been, inclusief scheve buiging.
    delen = [
        (b, t, b / 2, t / 2, 1),
        (t, b - t, t / 2, (b + t) / 2, 1),
        (t, d, t / 2, a, -1),
    ]
    A = sum(w * h * s for w, h, x, y, s in delen)
    X, Y = (sum(w * h * s * p[j] for w, h, *p, s in delen) / A for j in (0, 1))
    I = J = K = 0
    for w, h, x, y, s in delen:
        I += w * h * s * ((y - Y) ** 2 + h * h / 12)
        J += w * h * s * ((x - X) ** 2 + w * w / 12)
        K += w * h * s * (x - X) * (y - Y)
    klein = (I + J - hypot(I - J, 2 * K)) / 2
    eff = I - K * K / J
    W = eff / max(
        abs(y - Y - K / J * (x - X))
        for x, y in [(0, 0), (b, 0), (b, t), (t, b), (0, b)]
    )
    return A, klein, eff, W


def massa(b, n, k, t=3, water=None, leeg=False):
    v, was, ton, motor, wiel, p, schok, snel = GEVALLEN[k]
    if water is not None:
        v = water
    if leeg:
        v = was = 0
    # Bron 00.06 r797, 02.04 r45,49,293-296,353,356. Aannames voor losse delen.
    return list(staal(b, t)) + [
        ("paneel", p * n, 550, 2153.5, False),
        ("ton", ton, 639, 722.5, True),
        ("inhoud", v + was, 639, 722.5, True),
        ("wielen", wiel, 700, 500, True),
        ("motor", motor, 425, 235, True),
        ("motor", motor, 793, 447, True),
        ("accu", 5, 270, 1382, False),
        ("kast", 520000 * RHO, 395, 1453, False),
        ("beslag", 7.5, 600, 600, False),
        ("beton", pi * 0.1**2 * 0.75 * 4 * 2400, 550, -375, False),
    ]


def stand(delen, hoek):
    c, s = cos(radians(hoek)), sin(radians(hoek))
    M = X = Y = D = T = 0
    for _, m, x, y, los in delen:
        if los:
            u, v = x - 600, y - 700
            x, y = 600 + c * u + s * v, 700 - s * u + c * v
            D += m
            T += m * G * (x - 600) / 1000
        M += m
        X += m * x
        Y += m * y
    return M, X / M, Y / M, D, T


def wind(n, v):
    # Bron 02.12 r145-148, aangepast aan 02.04 r49. Extra rompvlak is aanname.
    q = 0.56 * (v / 3.6) ** 2
    a = radians(10)
    F = q * 1.58 * 0.808 * n
    U = 1.4 * F * cos(a)
    H = 1.4 * F * sin(a)
    Z = q * 1.8 * 1.58 * 0.035 * n
    R = q * 1.2 * 0.6
    return q, 0.58 * F * cos(a), U, H, Z, R


def storm(b, n, k, v, t=3, verlies=0):
    q, druk, U, H, Z, R = wind(n, v)
    M, x, _, _, _ = stand(massa(b, n, k, t, leeg=True), 0)
    # Beide kantelrichtingen, verschoven drukpunt. Slechtste verhouding telt.
    uit = []
    for arm, offset, h, e in [
        (0.4, abs(x - 550) / 1000, H, 0.395),
        (0.388, 0, Z, 0.202 * n),
    ]:
        windmoment = (arm + e) * U + h * 2.1535 + R * 0.9
        rust = M * G * (arm - offset) - verlies * G * arm
        factor = rust / windmoment
        trek = max(0, (DOEL * windmoment - rust) / (4 * arm))
        drukvoet = (
            (M * G + DOEL * druk) / 4
            + DOEL * (h * 2.1535 + R * 0.9 + druk * e) / (4 * arm)
            + M * G * offset / (4 * arm)
        )
        uit.append(
            (factor, v * sqrt(factor / DOEL), trek, drukvoet / (pi * 0.1**2) / 1000)
        )
    return (
        min(a[0] for a in uit),
        min(a[1] for a in uit),
        max(a[2] for a in uit),
        max(a[3] for a in uit),
    )


def tabel(kop):
    print("\n|" + kop + "|")
    print("|" + "---|" * (kop.count("|") + 1))


def rij(*waarden):
    print(
        "|"
        + "|".join(f"{v:.2f}" if isinstance(v, float) else str(v) for v in waarden)
        + "|"
    )


def rapport():
    print("## Rekenbijlage A · alle uitkomsten zijn aannames, berekend uit B en A")
    print(
        "\nL, B en H in de kolom geval betekenen laag, basis en hoog. Maat in mm, n in panelen."
    )
    print("\n### Massa in kg en zwaartepunt met beton")
    tabel(
        "maat|n|geval|stijlen|vast L|wieg L|klein L|plat incl. vul|platen|buis|staal|panelen|ton leeg|ton vol|motoren|wielen|beslag|accu’s|kast|beton|zonder beton|totaal"
    )
    for b, n, k in product((40, 50), (1, 2), GEVALLEN):
        delen = massa(b, n, k)
        m = defaultdict(float)
        for naam, kg, *_ in delen:
            m[naam] += kg
        st = [m[a] for a in "stijl vast wieg klein kruis plaat buis".split()]
        rij(
            b,
            n,
            k,
            *st,
            sum(st),
            m["paneel"],
            m["ton"],
            m["ton"] + m["inhoud"],
            *(m[a] for a in "motor wielen beslag accu kast beton".split()),
            sum(m.values()) - m["beton"],
            sum(m.values()),
        )
    tabel(
        "maat|n|geval|draai °|x mm|hoogte mm|bewegend kg|as samen N statisch|moment Nm|met schok en verschuiving Nm|zwaarste lager N|voetpaar links/rechts N"
    )
    for b, n, k, h in product((40, 50), (1, 2), GEVALLEN, (0, 30, 60)):
        M, x, y, D, T = stand(massa(b, n, k), h)
        v, w, *_, f, snel = GEVALLEN[k]
        piek = f * (abs(T) + (v + w) * G * 0.24)
        rij(
            b,
            n,
            k,
            h,
            x,
            y,
            D,
            D * G,
            T,
            piek,
            0.75 * f * D * G,
            f"{M*G*(950-x)/800:.0f} / {M*G*(x-150)/800:.0f}",
        )
    print("\n### Wind, ook bij stilstand")
    tabel(
        "n|km/h|Pa|neer N|op N|duw N|zij N|romp N|trek per klem N bij gelijke verdeling"
    )
    for n, v in product((1, 2), (43, 65, 90, 110)):
        w = wind(n, v)
        rij(n, v, *w, w[2] / (4 * n))
    tabel(
        "maat|n|geval leeg|km/h|kantelfactor|grens bij doel km/h|trek per voet N|druk kPa|wrijving vereist bij opwaartse wind"
    )
    for b, n, k in product((40, 50), (1, 2), GEVALLEN):
        for v in ([90, 110] if k == "H" else [GEVALLEN[k][-1]]):
            q, druk, U, H, Z, R = wind(n, v)
            N = stand(massa(b, n, k, leeg=True), 0)[0] * G - DOEL * U
            rij(
                b,
                n,
                k,
                v,
                *storm(b, n, k, v),
                DOEL * (max(H, Z) + R) / N if N > 0 else "los",
            )

    print(
        "\n### Ondergrond · lichtste lege machine, 2,5 mm · grens km/h en extra trek per voet N"
    )
    tabel("maat|n|km/h|droog grens|trek|nat grens|trek|ophoging grens|trek")
    for b, n, v in product((40, 50), (1, 2), (43, 65, 90, 110)):
        rij(
            b,
            n,
            v,
            *(
                z
                for verlies in (0, pi * 0.1**2 * 3 * 1000, pi * 0.1**2 * 3 * 2400)
                for z in storm(b, n, "L", v, 2.5, verlies)[1:3]
            ),
        )
    print("\n### Extra waterproef bij hoge waslast · zonder wind")
    tabel("maat|liter|bewegend kg|lagerpiek N|piekmoment bij 0 / 30 / 60 graden Nm")
    for b, v in product((40, 50), (15, 20, 30, 35)):
        delen = massa(b, 1, "H", water=v)
        D = stand(delen, 0)[3]
        rij(
            b,
            v,
            D,
            0.75 * 2 * D * G,
            " / ".join(
                f"{2*(abs(stand(delen,h)[4])+(v+15)*G*.24):.1f}" for h in (0, 30, 60)
            ),
        )
    print("\n### Staal bij gelijktijdige belasting")
    tabel(
        "maat|t|n|geval|km/h|lager N|balk MPa|balk mm|wieg MPa|wieg mm|stijl MPa|stijl mm|knik N|kruis N|kruis MPa|Hz|factor 235|factor 180"
    )
    for b, t, n, k in product((40, 50), (3, 2.5), (1, 2), GEVALLEN):
        water, was, ton, motor, wiel, p, f, v = GEVALLEN[k]
        for snel in ([90, 110] if k == "H" else [v]):
            M, x, y, D, T = stand(massa(b, n, k, t), 0)
            q, druk, U, H, Z, R = wind(n, snel)
            P = 0.75 * f * D * G
            _, _, I, W = profiel(b, t, 13, 20)
            _, _, Iw, Ww = profiel(b, t, 13, 23.5)
            balk = P * 800 / 4 / W
            wieg = P * 802 / 4 / Ww
            A, J, Is, Ws = profiel(b, t, 9, 26)
            L = 1310
            knik = pi**2 * E * J / L**2
            onbalans = was * 0.24 * (22 * pi / 30) ** 2
            F = (max(H, Z) + R + onbalans) / 4
            N = ((M - pi * 0.1**2 * 3 * 2400 - D) * G + f * D * G + druk) / 4 + (
                F * 2153.5 + U * 395 / 4
            ) / 388
            stijl = F * L / Ws + N / A
            kruis = 2 * F / cos(radians(51.7))
            trek = kruis / ((40 - 9) * t)
            hz = sqrt(
                4 * 3 * E * J / L**3 * 1000 / (M - pi * 0.1**2 * 3 * 2400)
            ) / (2 * pi)

            def marge(fy):
                return min(fy / max(balk, wieg, trek), 1 / (stijl / fy + N / knik))

            rij(
                b,
                t,
                n,
                k,
                snel,
                P,
                balk,
                P * 800**3 / (48 * E * I),
                wieg,
                P * 802**3 / (48 * E * Iw),
                stijl,
                F * L**3 / (3 * E * Is),
                knik,
                kruis,
                trek,
                hz,
                marge(235),
                marge(180),
            )
    print("\n### Boorcontrole per groep")
    tabel(
        "maat|groep|gaten|kleinste eindafstand mm|dwars tot rand mm|rug mm|steek mm|onder randfilter, nummers|onder steekfilter, nummers"
    )
    for b in (40, 50):
        for groep in ("hoek", "klein", "plat"):
            eind, rand, rug, steek = [], [], [], []
            fout, dicht = set(), set()
            for i, g in GAT.items():
                L, plat = MAAT[i]
                if groep != ("plat" if plat else "klein" if i in KLEIN else "hoek"):
                    continue
                for a, x, y, d in g:
                    eind.append(min(x, L - x))
                    rand.append(
                        min(y, breedte(i, b) - y) if plat else breedte(i, b) - y
                    )
                    if not plat:
                        rug.append(y)
                    if min(eind[-1], rand[-1]) < 1.2 * d:
                        fout.add(i)
                for u, v in combinations(g, 2):
                    if u[0] == v[0]:
                        steek.append(dist(u[1:3], v[1:3]))
                        if steek[-1] < 2.4 * max(u[3], v[3]):
                            dicht.add(i)
            rij(
                b,
                groep,
                len(rand),
                min(eind),
                min(rand),
                min(rug, default="–"),
                min(steek),
                sorted(fout),
                sorted(dicht),
            )
    tabel("t|bout|afschuiven kN|stuik 180 kN|stuik 235 kN|dubbel ideaal 180 kN")
    for t, (d, As) in product((3, 2.5), ((8, 36.6), (12, 84.3))):
        V = 0.6 * 800 * As / 1250
        rij(
            t,
            d,
            V,
            180 * t * d / 1000,
            235 * t * d / 1000,
            2 * min(V, 180 * t * d / 1000),
        )
    print("\n### Beton en afvoer")
    tabel(
        "voeten|liter|liter incl. verlies|cement kg laag|basis|hoog|zakken laag/basis/hoog"
    )
    V = 4 * pi * 0.1**2 * 0.75
    zes = V + pi * (0.125**2 * 0.9 + 0.08**2 * 0.7)
    for label, vol in [
        ("machine", V),
        ("met pers en lijn", zes),
        ("ook beide schoren", zes + pi * 0.125**2),
    ]:
        kg = [vol * 1.1 * r for r in (250, 300, 350)]
        rij(label, vol * 1000, vol * 1100, *kg, [ceil(a / 50) for a in kg])
    print("\n### Onafhankelijke rekencontroles")
    tabel("maat|n|grootheid|direct|controle|absoluut verschil")
    for b, n in product((40, 50), (1, 2)):

        def check(naam, a, c):
            assert abs(a - c) < 1e-6, (naam, a, c)
            rij(b, n, naam, a, c, f"{abs(a-c):.2e}")

        # Massabalans met omhullend vierkant minus uitsparing.
        direct = sum(
            m for naam, m, *_ in staal(b, 3) if naam in ("stijl", "vast", "wieg")
        )
        gaten = sum(
            pi * d * d / 4
            for i, g in GAT.items()
            if not MAAT[i][1] and i not in KLEIN
            for *_, d in g
        )
        check("hoeken kg", direct, ((b * b - (b - 3) ** 2) * 33496 - 3 * gaten) * RHO)
        # Rechter steun uit elke puntlast afzonderlijk.
        delen = massa(b, n, "H", leeg=True)
        M, x, *_ = stand(delen, 0)
        check(
            "rechter paar N",
            M * G * (x - 150) / 800,
            sum(m * G * (u - 150) / 800 for _, m, u, _, _ in delen),
        )
        # Nulreactie vinden via halveren, zonder wortelformule.
        lo, hi = 0, 300
        for _ in range(60):
            v = (lo + hi) / 2
            _, _, U, H, Z, R = wind(n, v)
            reacties = []
            for arm, off, h, e in [
                (0.4, abs(x - 550) / 1000, H, 0.395),
                (0.388, 0, Z, 0.202 * n),
            ]:
                reacties.append(
                    (M * G - DOEL * U) / 2
                    - (M * G * off + DOEL * (h * 2.1535 + R * 0.9 + U * e)) / (2 * arm)
                )
            if min(reacties) > 0:
                lo = v
            else:
                hi = v
        check("grens km/h", storm(b, n, "H", 90)[1], lo)
        # Virtuele arbeid per segment, Simpson exact voor kwadratische integrand.
        P = 0.75 * 2 * stand(massa(b, n, "H"), 0)[3] * G
        I = profiel(b, 3, 13, 20)[2]
        check(
            "balk mm",
            P * 800**3 / (48 * E * I),
            2 * 400 / 6 * (4 * 200**2 + 400**2) * P / (4 * E * I),
        )
    tabel("maat|controle|direct|andere methode|verschil %")
    for b in (40, 50):
        # Kwadratuur met vierkantjes van een halve mm, zonder rechthoekformules.
        punten = [
            (x / 2 + 0.25, y / 2 + 0.25)
            for x, y in product(range(2 * b), repeat=2)
            if y < 6 or (x < 6 and not 27 <= y < 53)
        ]
        X, Y = (sum(p[j] for p in punten) / len(punten) for j in (0, 1))
        I = sum((y - Y) ** 2 for x, y in punten) / 4
        J = sum((x - X) ** 2 for x, y in punten) / 4
        K = sum((x - X) * (y - Y) for x, y in punten) / 4
        direct = profiel(b, 3, 13, 20)[2]
        verschil = 100 * abs(I - K * K / J - direct) / direct
        assert verschil < 0.1
        rij(b, "buigstijfheid zonder E, mm⁴", direct, I - K * K / J, f"{verschil:.4f}")
    print("\n### Controle van lokale versterking · hoge stoot, 3 mm")
    tabel(
        "maat|vrije lengte balk bij doel mm|wieg idem mm|balk tussen V-bouten MPa|wielbalk MPa|max. vrije arm as mm|knik V N|druk V MPa"
    )
    for b in (40, 50):
        P = 0.75 * 2 * stand(massa(b, 1, "H"), 0)[3] * G
        W = profiel(b, 3, 13, 20)[3]
        Ww = profiel(b, 3, 13, 23.5)[3]
        A, J, _, _ = profiel(b, 3, 9, 20)
        rij(
            b,
            4 * W * 235 / DOEL / P,
            4 * Ww * 235 / DOEL / P,
            P * 102 / 4 / W,
            P * 620 / 4 / W,
            pi * 12**3 / 32 * 640 / DOEL / P,
            pi**2 * E * J / 468**2,
            P / (2 * sin(radians(45)) * A),
        )
    print("\n### Versterkingen · alleen extra materiaal per ingreep, basis")
    tabel("optie|GHS|EUR")
    for naam, geld in [
        ("extra plat 1300 met twee sets", 1.3 / 6 * 63 + 5),
        ("extra boutset", 2.5),
        ("plaat 90 × 110 en drie sets", 90 * 110 * 3 * RHO * 13 + 7.5),
        ("tweede hoek 840 zonder koppeling", 0.84 / 6 * 118),
        ("alleen stijlen groter", 2 * 118 * (291 / 231 - 1)),
    ]:
        rij(naam, geld, geld / 13)
    kosten()


def kosten():
    print("\n### Kosten per frame met paneelmontage · per cel GHS / EUR")
    for n in (1, 2):
        print(f"\n#### Aantal panelen {n}")
        tabel("post|40 L|50 L|Δ L|40 B|50 B|Δ B|40 H|50 H|Δ H")
        totaal = [0.0] * 9

        def toon(naam, waarden):
            rij(naam, *(f"{g:.2f} / {g/13:.2f}" for g in waarden))

        def post(naam, a, c=None):
            waarden = []
            for u, v in zip(a, a if c is None else c):
                waarden.extend([u, v, v - u])
            toon(naam, waarden)
            for i, g in enumerate(waarden):
                totaal[i] += g

        def maal(q, prijzen):
            return [q * p for p in prijzen]

        for naam, tijden, tarief in [
            ("Boren staal", [366 * i for i in (3, 6, 9)], 20),
            ("Zagen en afwerken", (120, 240, 360), 20),
            ("Hulp", (180, 360, 540), 10),
            ("Voeten en montage", (240, 480, 720), 17.5),
            ("Paneel plaatsen", maal(n, (30, 60, 90)), 18.75),
        ]:
            post(
                naam + " · " + "/".join(map(str, tijden)) + " min",
                maal(tarief / 60, tijden),
            )
        toon("Werk samen", totaal)
        kgprijs = (10, 13, 18)
        post(
            "Hoek hoofdmaat, volle staven",
            maal(1.5, BOM[16]),
            maal(1.5 * 291 / 231, BOM[16]),
        )
        for i, naam in [
            (17, "Hoek klein"),
            (27, "Plat"),
            (32, "Koker"),
            (34, "Grondverf"),
            (35, "Lak"),
            (38, "Wielas"),
            (39, "Wielbus"),
            (40, "Asring"),
            (41, "Asmoer"),
            (42, "Lagers"),
            (48, "Veerbout"),
            (49, "Veermoer"),
            (50, "Veerring"),
            (51, "Drukveer"),
            (53, "Borgpen"),
            (54, "Vleugelmoer"),
            (59, "Dop klein"),
            (62, "Kokerdop"),
            (66, "Framebout"),
            (67, "Framemoer"),
            (68, "Framering"),
            (15, "Zand"),
            (171, "Cement"),
            (88, "Paneel"),
            (90, "Klem"),
            (91, "Klembout"),
            (92, "Klemmoer"),
            (93, "Klemrubber"),
        ]:
            factor = (
                2
                if i == 27
                else 146 / 60 if i in (66, 67, 68) else n if 88 <= i <= 93 else 1
            )
            post(f"{naam} B{i}", maal(factor, BOM[i]))
        post(
            "Platen op gewicht",
            maal(sum(m for g, m, *_ in staal(40, 3) if g == "plaat"), kgprijs),
        )
        post("Kastplaat", maal(520000 * RHO, kgprijs))
        toon("Werk en bekende materialen", totaal)
        post("Deelvracht lange staven", maal(9, (30, 45, 60)))
        toon("Deelsom inclusief deelvracht", totaal)


if __name__ == "__main__":
    rapport()
