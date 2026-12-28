#!/usr/bin/env python3
"""
Meetscript voor knoppen en kaders op happyelectra.africa (Opdracht 49).
Veilig: blokkeert /wash/*.php, wa.me, t.me en alle externe adressen.
Gebruik:
  python3 kennis/meet_kaders.py --out /pad/naar/rapport.json --shots /pad/naar/map
"""
import argparse
import json
import os
import subprocess
import sys
import time
from playwright.sync_api import sync_playwright

VIEWPORTS = [
    (320, 640),
    (360, 740),
    (390, 844),
    (960, 900),
    (1280, 640),
    (1460, 800),
    (1536, 730),
    (1920, 950),
]
LANGS = ["nl", "en", "fr", "es", "sw"]
SCREENS = ["", "#earn", "#prices", "#rules", "#faq", "#organisations", "#look-around", "#my-workspace", "#site-overview"]
STANDEN = ["rustig", "gewoon", "vol"]

MEASURE_JS = r"""
() => {
  const issues = [];
  const winW = window.innerWidth;
  const winH = window.innerHeight;

  function vis(el) {
    if (!el) return false;
    const closedDetails = el.closest('details:not([open])');
    if (closedDetails && !(el.tagName === 'SUMMARY' && el.parentElement === closedDetails)) return false;
    const s = getComputedStyle(el);
    if (s.display === 'none' || s.visibility === 'hidden' || parseFloat(s.opacity) === 0) return false;
    const r = el.getBoundingClientRect();
    return r.width > 1 && r.height > 1;
  }
  function label(el) {
    const t = (el.innerText || el.getAttribute('aria-label') || el.id || el.className || el.tagName).toString().trim().replace(/\s+/g, ' ');
    return t.slice(0, 55);
  }
  function sel(el) {
    let s = el.tagName.toLowerCase();
    if (el.id) s += '#' + el.id;
    else if (el.className && typeof el.className === 'string') {
      const c = el.className.trim().split(/\s+/).slice(0, 2).join('.');
      if (c) s += '.' + c;
    }
    return s;
  }

  // 7. Overloop pagina
  if (document.documentElement.scrollWidth > winW + 1) {
    issues.push({
      soort: 'overloop',
      el: 'document',
      detail: `scrollWidth ${document.documentElement.scrollWidth}px > viewport ${winW}px`
    });
  }

  // Als een focusscherm open staat, meet dan alleen dat zichtbare scherm
  const overlays = ['#panelfocus', '#sitekaart', '#earncity', '#d3ov'];
  let scope = document;
  for (const oid of overlays) {
    const oel = document.querySelector(oid);
    if (oel && vis(oel)) { scope = oel; break; }
  }

  // Verzamel zichtbare knoppen
  const btns = [...scope.querySelectorAll('button, a.btn, a.advbtn, a.r2btn, a.pil, [role="button"], summary')]
    .filter(vis);

  // 6. Knop lager dan 44 px
  for (const b of btns) {
    const r = b.getBoundingClientRect();
    if (r.height < 43.5) {
      issues.push({
        soort: 'knop_laag',
        el: `${sel(b)} (${label(b)})`,
        detail: `hoogte ${Math.round(r.height)}px (< 44px)`
      });
    }
    if (r.right > winW + 2 || r.left < -2) {
      issues.push({
        soort: 'overloop',
        el: `${sel(b)} (${label(b)})`,
        detail: `valt buiten schermrand (left=${Math.round(r.left)}, right=${Math.round(r.right)}, winW=${winW})`
      });
    }
  }

  // 3 & 4. Afstand < 8px tussen knoppen en overlap tussen knoppen
  for (let i = 0; i < btns.length; i++) {
    const a = btns[i];
    const ra = a.getBoundingClientRect();
    for (let j = i + 1; j < btns.length; j++) {
      const b = btns[j];
      if (a.contains(b) || b.contains(a)) continue;
      const rb = b.getBoundingClientRect();
      // Alleen nabije knoppen vergelijken
      const dx = Math.max(0, Math.max(ra.left - rb.right, rb.left - ra.right));
      const dy = Math.max(0, Math.max(ra.top - rb.bottom, rb.top - ra.bottom));
      const ovX = Math.min(ra.right, rb.right) - Math.max(ra.left, rb.left);
      const ovY = Math.min(ra.bottom, rb.bottom) - Math.max(ra.top, rb.top);
      if (ovX > 2 && ovY > 2) {
        issues.push({
          soort: 'overlap',
          el: `${sel(a)} vs ${sel(b)}`,
          detail: `overlappen ${Math.round(ovX)}x${Math.round(ovY)}px (${label(a)} / ${label(b)})`
        });
      } else if ((ovY > 6 && dx > 0 && dx < 7.5) || (ovX > 6 && dy > 0 && dy < 7.5)) {
        const gap = ovY > 6 ? dx : dy;
        issues.push({
          soort: 'knop_gap',
          el: `${sel(a)} / ${sel(b)}`,
          detail: `afstand ${gap.toFixed(1)}px (< 8px) tussen '${label(a)}' en '${label(b)}'`
        });
      }
    }
  }

  // Kaders verzamelen (alleen kaders die echt een zichtbare rand hebben)
  const frames = [...scope.querySelectorAll('.rbox, .card, .bpanel, section.part, #regio2step, #stijlkaart, #voorjou, #pasaan, .adblok.rbox')]
    .filter(el => {
      if (!vis(el)) return false;
      const s = getComputedStyle(el);
      return (parseFloat(s.borderTopWidth) || 0) > 0.5 || (parseFloat(s.borderLeftWidth) || 0) > 0.5;
    });

  // 5. Kader in een kader
  for (const f of frames) {
    let p = f.parentElement;
    while (p) {
      if (frames.includes(p)) {
        issues.push({
          soort: 'kader_in_kader',
          el: `${sel(f)} in ${sel(p)}`,
          detail: `genest kader '${label(f)}' binnen '${sel(p)}'`
        });
        break;
      }
      p = p.parentElement;
    }
  }

  // 1 & 2. Ruimte binnen kader (tekst >= 14px, knop >= 8px tenzij volledige breedte)
  for (const f of frames) {
    const s = getComputedStyle(f);
    const padL = parseFloat(s.paddingLeft) || 0;
    const padR = parseFloat(s.paddingRight) || 0;
    const padT = parseFloat(s.paddingTop) || 0;
    const padB = parseFloat(s.paddingBottom) || 0;
    const minPad = Math.min(padL, padR, padT, padB);
    if (minPad < 13.5 && f.innerText.trim().length > 0) {
      issues.push({
        soort: 'tekst_kader',
        el: `${sel(f)} (${label(f)})`,
        detail: `kader-padding ${Math.round(minPad)}px (L:${Math.round(padL)} R:${Math.round(padR)} T:${Math.round(padT)} B:${Math.round(padB)}, min 14px)`
      });
    }
    const fr = f.getBoundingClientRect();
    const innerW = fr.width - (parseFloat(s.borderLeftWidth)||0) - (parseFloat(s.borderRightWidth)||0);
    const childBtns = [...f.querySelectorAll('button, a.btn, a.advbtn')].filter(vis);
    for (const cb of childBtns) {
      const br = cb.getBoundingClientRect();
      // Meet geen knoppen die met opzet de hele breedte van hun kader vullen
      if (br.width >= innerW * 0.90) continue;
      const dL = br.left - fr.left;
      const dR = fr.right - br.right;
      const dT = br.top - fr.top;
      const dB = fr.bottom - br.bottom;
      const m = Math.min(dL, dR, dT, dB);
      if (m < 7.5) {
        issues.push({
          soort: 'knop_rand',
          el: `${sel(cb)} in ${sel(f)}`,
          detail: `knop '${label(cb)}' op ${m.toFixed(1)}px van kaderrand (< 8px)`
        });
      }
    }
  }

  return issues;
}
"""


def run_audit(root, out_json, shots_dir, port=8127):
    srv = subprocess.Popen(
        ["python3", "-m", "http.server", str(port)],
        cwd=root,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
    )
    time.sleep(1.0)
    results = []
    shot_count = 0
    if shots_dir:
        os.makedirs(shots_dir, exist_ok=True)

    try:
        with sync_playwright() as p:
            browser = p.chromium.launch()

            def check_case(vp, lang, screen, dark=False, big=False, returning=False, stand="gewoon", take_shot=False):
                nonlocal shot_count
                ctx = browser.new_context(
                    viewport={"width": vp[0], "height": vp[1]},
                    color_scheme="dark" if dark else "light",
                )
                page = ctx.new_page()
                page.route(
                    "**/*",
                    lambda r: r.continue_()
                    if r.request.url.startswith(f"http://127.0.0.1:{port}/") and "/wash/" not in r.request.url
                    else r.abort(),
                )
                # Inject initial state before page scripts run
                init_js = f"""
                try {{
                  localStorage.setItem('he_stand', '{stand}');
                  if ({'true' if returning else 'false'}) {{
                    localStorage.setItem('wash_visitor_code', JSON.stringify('AB12'));
                    localStorage.setItem('he_prof_v1', JSON.stringify({{a:1,n:15,l:2,c:{{earn:6,prices:4,wash:3,rules:2}}}}));
                  }}
                }} catch(e) {{}}
                """
                page.add_init_script(init_js)
                url = f"http://127.0.0.1:{port}/?lang={lang}{screen}"
                page.goto(url, wait_until="domcontentloaded")
                page.wait_for_timeout(450)
                if dark:
                    page.evaluate("document.documentElement.setAttribute('data-theme','dark')")
                if big:
                    page.evaluate("document.documentElement.classList.add('let-groot')")
                if dark or big:
                    page.wait_for_timeout(150)

                issues = page.evaluate(MEASURE_JS)
                tag = f"{vp[0]}x{vp[1]}_{lang}_{screen.lstrip('#') or 'start'}_{'dark' if dark else 'light'}_{'big' if big else 'std'}_{'ret' if returning else 'new'}_{stand}"
                if take_shot and shots_dir:
                    shot_count += 1
                    page.screenshot(path=os.path.join(shots_dir, f"{shot_count:02d}_{tag}.png"), full_page=False)
                results.append({"case": tag, "vp": f"{vp[0]}x{vp[1]}", "lang": lang, "screen": screen or "/", "dark": dark, "big": big, "returning": returning, "stand": stand, "issues": issues})
                ctx.close()

            # 1. Startscherm over alle 8 viewports (nieuw + terugkerend, licht + donker, grote letters, 3 standen)
            for vp in VIEWPORTS:
                check_case(vp, "nl", "", dark=False, returning=False, stand="gewoon", take_shot=True)
                check_case(vp, "nl", "", dark=False, returning=True, stand="gewoon", take_shot=(vp[0] in (360, 1280, 1460, 1536, 1920)))
                check_case(vp, "nl", "", dark=True, returning=False, stand="gewoon", take_shot=(vp[0] in (360, 1460)))

            # 2. Grote letters & Rustig / Gewoon / Vol op telefoon + groot scherm
            for vp in [(360, 740), (1460, 800)]:
                check_case(vp, "nl", "", big=True, returning=False, stand="gewoon", take_shot=True)
                for st in ["rustig", "vol"]:
                    check_case(vp, "nl", "", returning=True, stand=st, take_shot=(vp[0] == 1460))

            # 3. Alle 5 talen op 320, 390 en 1300/1280
            for lang in LANGS:
                for vp in [(320, 640), (390, 844), (1280, 640)]:
                    check_case(vp, lang, "", returning=False, stand="gewoon", take_shot=(vp[0] == 360 or (vp[0] == 390 and lang != "nl")))

            # 4. Overige hoofdschermen op 360 en 1460 (NL en EN)
            for sc in SCREENS[1:]:
                check_case((360, 740), "nl", sc, take_shot=True)
                check_case((1460, 800), "en", sc, take_shot=(sc in ("#earn", "#prices", "#organisations")))

            # 5. Losse pagina's: knoppen buiten de lijnen van de inhoud op 1280 tot 2200 breed (Opdracht 52)
            STANDALONE = [
                "pan/", "lifestyle/", "runners/", "ontwerp/", "kraam/",
                "workshops/", "ouderen/", "bedrijven/", "geefdoor/",
                "meedoen/", "milieu/", "reizen/"
            ]
            MARGIN_JS = r"""
            () => {
              const issues = [];
              const main = document.querySelector('main, #app, .wrap, .book, .page, article');
              if (!main) return issues;
              const mr = main.getBoundingClientRect();
              if (mr.width >= window.innerWidth - 40) return issues;
              const btns = [...document.querySelectorAll('a, button')].filter(el => {
                const cs = getComputedStyle(el);
                if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) === 0) return false;
                const r = el.getBoundingClientRect();
                return r.width > 1 && r.height > 1;
              });
              for (const b of btns) {
                const r = b.getBoundingClientRect();
                if (r.left < mr.left - 4 || r.right > mr.right + 4) {
                  const lbl = (b.innerText || b.getAttribute('aria-label') || b.id || b.tagName).trim().slice(0, 40);
                  issues.push({
                    soort: 'knop_marge',
                    el: `${b.tagName.toLowerCase()}${b.id ? '#' + b.id : ''} (${lbl})`,
                    detail: `buiten inhoud (${Math.round(r.left)}..${Math.round(r.right)} vs inhoud ${Math.round(mr.left)}..${Math.round(mr.right)})`
                  });
                }
              }
              return issues;
            }
            """
            for sp in STANDALONE:
                for vp in [(1280, 800), (1800, 1100), (2180, 1100)]:
                    ctx = browser.new_context(viewport={"width": vp[0], "height": vp[1]})
                    page = ctx.new_page()
                    page.route(
                        "**/*",
                        lambda r: r.continue_()
                        if r.request.url.startswith(f"http://127.0.0.1:{port}/") and "/wash/" not in r.request.url
                        else r.abort(),
                    )
                    page.goto(f"http://127.0.0.1:{port}/{sp}?lang=nl", wait_until="domcontentloaded")
                    page.wait_for_timeout(400)
                    issues = page.evaluate(MARGIN_JS)
                    tag = f"{vp[0]}x{vp[1]}_nl_{sp.strip('/')}_margin"
                    results.append({"case": tag, "vp": f"{vp[0]}x{vp[1]}", "lang": "nl", "screen": sp, "dark": False, "big": False, "returning": False, "stand": "gewoon", "issues": issues})
                    ctx.close()

            browser.close()
    finally:
        srv.terminate()
        srv.wait()

    # Samenvatting
    by_type = {}
    total_issues = 0
    for r in results:
        for iss in r["issues"]:
            total_issues += 1
            by_type[iss["soort"]] = by_type.get(iss["soort"], 0) + 1

    summary = {"total_cases": len(results), "total_issues": total_issues, "by_type": by_type, "shots": shot_count, "results": results}
    if out_json:
        with open(out_json, "w", encoding="utf-8") as f:
            json.dump(summary, f, ensure_ascii=False, indent=2)
    print(json.dumps({"total_cases": len(results), "total_issues": total_issues, "by_type": by_type, "shots": shot_count}, indent=2))
    return summary


if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    ap.add_argument("--root", default=os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
    ap.add_argument("--out", default="")
    ap.add_argument("--shots", default="")
    ap.add_argument("--port", type=int, default=8127)
    args = ap.parse_args()
    run_audit(args.root, args.out, args.shots, args.port)
