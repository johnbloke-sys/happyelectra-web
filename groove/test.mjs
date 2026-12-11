/**
 * Opus Toets voor Solar Beat 9x6 + koppeling in index.html + wereldwijde geluidsstop
 * Uitvoeren vanuit repo-root: node groove/test.mjs
 */
import assert from "node:assert/strict";
import fs from "node:fs";
import path from "node:path";
import vm from "node:vm";

const groovePath = path.resolve(import.meta.dirname, "index.html");
const i18nPath = path.resolve(import.meta.dirname, "i18n.js");
const indexPath = path.resolve(import.meta.dirname, "..", "index.html");
const watAlsPath = path.resolve(import.meta.dirname, "..", "wat-als", "index.html");

const grooveHtml = fs.readFileSync(groovePath, "utf8");
const i18nCode = fs.readFileSync(i18nPath, "utf8");
const indexHtml = fs.readFileSync(indexPath, "utf8");
const watAlsHtml = fs.readFileSync(watAlsPath, "utf8");

let passed = 0;
let failed = 0;
function test(name, fn) {
  try {
    fn();
    console.log(`✅ PASS: ${name}`);
    passed++;
  } catch (err) {
    console.error(`❌ FAIL: ${name}`);
    console.error("  ", err.message);
    failed++;
    process.exitCode = 1;
  }
}

const scriptMatches = [...grooveHtml.matchAll(/<script(?:\s+src="([^"]+)")?>([\s\S]*?)<\/script>/g)];
const inlineScript = scriptMatches.find((m) => !m[1]);
assert.ok(inlineScript, "Inline <script> tag moet aanwezig zijn in groove/index.html");
const scriptCode = inlineScript[2];

function createHarness(opts = {}) {
  const store = new Map(Object.entries(opts.initialStorage || {}));
  const postedMessages = [];
  const dispatchedEvents = [];
  const msgListeners = [];
  const docListeners = {};
  const winListeners = {};
  const solvedCalls = [];

  function makeEl(tag, id = "") {
    const classes = new Set();
    const attrs = new Map();
    const el = {
      tagName: tag.toUpperCase(),
      id,
      value: "nl",
      style: {},
      dataset: {},
      textContent: "",
      children: [],
      onclick: null,
      onchange: null,
      classList: {
        add: (...c) => c.forEach((x) => classes.add(x)),
        remove: (...c) => c.forEach((x) => classes.delete(x)),
        toggle: (c, force) => (force === undefined ? (classes.has(c) ? classes.delete(c) : classes.add(c)) : (force ? classes.add(c) : classes.delete(c))),
        contains: (c) => classes.has(c)
      },
      set className(val) {
        classes.clear();
        String(val || "").split(/\s+/).filter(Boolean).forEach((x) => classes.add(x));
      },
      get className() { return Array.from(classes).join(" "); },
      setAttribute: (k, v) => attrs.set(k, String(v)),
      getAttribute: (k) => attrs.get(k),
      appendChild: (child) => { el.children.push(child); return child; },
      querySelectorAll: (sel) => (sel === ".slot" ? el.children : []),
      set innerHTML(val) { if (val === "") el.children = []; },
      get innerHTML() { return ""; }
    };
    return el;
  }

  const ids = [
    "backBtn", "gameTitle", "langSelect", "beatToggle",
    "streakPill", "roundBadge", "lettersPill",
    "hintBox", "levelTag", "wordSlots",
    "layer0", "layer1", "layer2", "layer3",
    "grid9x6", "statusMsg", "nextWordBtn",
    "milestoneOverlay", "msIcon", "msKicker", "msTitle",
    "msStory", "msBarFill", "msSolved", "msStreak", "milestoneContinueBtn",
    "infoBtn", "infoOverlay", "infoTitle", "infoList", "infoCloseBtn"
  ];
  const byId = new Map(ids.map((id) => [id, makeEl("div", id)]));

  const document = {
    hidden: false,
    documentElement: { lang: "nl" },
    getElementById: (id) => byId.get(id) || makeEl("div", id),
    createElement: (tag) => makeEl(tag),
    createTextNode: (txt) => ({ textContent: txt }),
    addEventListener: (ev, fn) => { (docListeners[ev] ||= []).push(fn); },
    querySelectorAll: (sel) => {
      if (sel === ".tile.pad") return byId.get("grid9x6").children.filter((c) => c.classList.contains("pad"));
      if (sel === ".layer-pill") return [byId.get("layer0"), byId.get("layer1"), byId.get("layer2"), byId.get("layer3")];
      return [];
    }
  };

  const sandbox = {
    console, Date, Math, Object, Array, Set, String, Number, JSON, URLSearchParams,
    CustomEvent: class CustomEvent {
      constructor(type, init) { this.type = type; this.detail = init?.detail; }
    },
    setTimeout: () => 1,
    setInterval: () => 1,
    clearInterval: () => {},
    document,
    localStorage: {
      getItem: (k) => (store.has(k) ? store.get(k) : null),
      setItem: (k, v) => store.set(k, String(v))
    },
    window: null
  };

  const win = {
    location: { search: opts.search || "" },
    self: null,
    top: opts.embedded ? {} : null,
    parent: { postMessage: (msg) => postedMessages.push(msg) },
    addEventListener: (ev, fn) => {
      if (ev === "message") msgListeners.push(fn);
      (winListeners[ev] ||= []).push(fn);
    },
    dispatchEvent: (ev) => dispatchedEvents.push(ev),
    onWordSolved: (word, cat, meta) => solvedCalls.push({ word, cat, meta })
  };
  win.self = win;
  if (!opts.embedded) win.top = win;
  sandbox.window = win;

  vm.runInNewContext(i18nCode, sandbox);
  vm.runInNewContext(scriptCode, sandbox);
  return { win, byId, document, postedMessages, dispatchedEvents, solvedCalls, msgListeners, docListeners, winListeners, store };
}

/* --- 1. Koppeling in index.html & startpagina-icoonstijl --- */

test("index.html plaatst neon knop onder #tryoutbtn met startpagina SVG-mask icoonstijl", () => {
  assert.match(indexHtml, /id="escapebtn"/);
  assert.match(indexHtml, /Let the outside world disappear for a while/);
  assert.match(indexHtml, /#escapebtn::before,#groovebtn::before\{[^}]*background:var\(--sun/);
  assert.match(indexHtml, /insertBefore\(bEsc,\s*bTry\.nextSibling\)/);
  assert.match(indexHtml, /insertBefore\(escBox,\s*bEsc\.nextSibling\)/);
  assert.match(indexHtml, /fr\.src="groove\/index\.html\?lang="\+encodeURIComponent\(curLang\)/);
  assert.match(indexHtml, /ev\.data === "close-groove"/);
});

/* --- 2. Geluid stopt altijd bij verlaten van happyelectra.africa --- */

test("index.html, wat-als/index.html en groove/index.html stoppen geluid/spraak bij verlaten site", () => {
  assert.match(indexHtml, /__heStopAllAudio/);
  assert.match(indexHtml, /speechSynthesis\.cancel\(\)/);
  assert.match(indexHtml, /addEventListener\("pagehide",window\.__heStopAllAudio\)/);
  assert.match(watAlsHtml, /stopFestivalOnLeave/);
  assert.match(watAlsHtml, /addEventListener\("pagehide",\s*stopFestivalOnLeave\)/);
  assert.match(watAlsHtml, /he-stop-audio/);

  const { win, byId, document, docListeners } = createHarness();
  byId.get("beatToggle").onclick();
  assert.equal(win.SolarBeat.getState().isPlaying, true);
  document.hidden = true;
  docListeners.visibilitychange.forEach((fn) => fn());
  assert.equal(win.SolarBeat.getState().isPlaying, false, "Beat moet direct stoppen bij tabblad verlaten");
});

/* --- 3. Tekst selecteerbaar & geen stadsnamen --- */

test("Tekst in het spel is selecteerbaar, vrij van stadsnamen en responsive (telefoon/tablet/laptop)", () => {
  assert.match(grooveHtml, /user-select:\s*text/);
  assert.doesNotMatch(grooveHtml, /kumasi/i);
  assert.doesNotMatch(i18nCode, /kumasi/i);
  assert.match(grooveHtml, /@media\s*\(min-width:\s*600px\)/, "Tablet-breakpoint ontbreekt");
  assert.match(grooveHtml, /@media\s*\(min-width:\s*960px\)/, "Laptop-breakpoint ontbreekt");
  assert.match(indexHtml, /escBox\.hidden=true;/, "Binnenknop moet verborgen zijn tot op buitenknop geklikt wordt");
  assert.match(indexHtml, /escBox\.appendChild\(bGroove\);/, "Spelknop moet binnen #escapebox zitten");
});

/* --- 4. 100 NL woorden, 54 vakjes & afwisselend aantal letters --- */

test("100 unieke NL woorden, oplopend in moeilijkheid, 54 vakjes met klein begin en afwisseling", () => {
  const { win } = createHarness();
  const words = win.SolarBeat.WORDS_NL;
  assert.equal(words.length, 100);
  const seen = new Set();
  const counts = [];
  for (let i = 0; i < words.length; i++) {
    assert.ok(!seen.has(words[i].word), `Dubbel woord: ${words[i].word}`);
    seen.add(words[i].word);
    const { tiles, letterCount } = win.SolarBeat.buildGridForRound(i, words[i].word);
    assert.equal(tiles.length, 54);
    for (const ch of words[i].word) assert.ok(tiles.includes(ch), `Letter ${ch} ontbreekt`);
    counts.push(letterCount);
  }
  assert.ok(counts[0] <= 12);
  let ups = 0, downs = 0;
  for (let i = 1; i < counts.length; i++) {
    if (counts[i] > counts[i - 1]) ups++;
    if (counts[i] < counts[i - 1]) downs++;
  }
  assert.ok(ups >= 20 && downs >= 20);
});

/* --- 5. Alle 7 talen vertaald --- */

test("Alle 7 talen (nl, en, es, fr, sw, tw, su) vertalen UI, Tips, woorden en tussenstanden", () => {
  const { win, byId } = createHarness();
  for (const lg of ["nl", "en", "es", "fr", "sw", "tw", "su"]) {
    win.SolarBeat.setLanguage(lg);
    assert.equal(win.SolarBeat.getState().lang, lg);
    assert.equal(win.SolarBeat.getWordsList().length, 100);
    assert.ok(byId.get("hintBox").textContent.length > 5);
    assert.ok(byId.get("infoTitle").textContent.length > 3);
    assert.equal(byId.get("infoList").children.length, 5);
  }
});

/* --- 6. Zon-Bas wisselen + sporen mixen + Hoera + i-knop --- */

test("Zon-Bas wisselt ritme-stijl, andere sporen schakelen aan/uit, Hoera en i-knop werken", () => {
  const { win, byId, postedMessages } = createHarness({ embedded: true });

  // Zon-Bas wisselen naar Djembe -> Afro-Pop -> Electro
  assert.equal(win.SolarBeat.getState().bassStyleIdx, 0);
  byId.get("layer0").onclick();
  assert.equal(win.SolarBeat.getState().bassStyleIdx, 1);
  assert.match(byId.get("layer0").textContent, /Djembe/i);
  byId.get("layer0").onclick();
  assert.equal(win.SolarBeat.getState().bassStyleIdx, 2);

  // Spoor 2 (Watervat) aantikken ontgrendelt en dempt bij 2e tik
  byId.get("layer1").onclick();
  assert.equal(win.SolarBeat.getState().mutedLayers[1], false);
  byId.get("layer1").onclick();
  assert.equal(win.SolarBeat.getState().mutedLayers[1], true);

  // i-knop opent en sluit Tips & Tricks
  byId.get("infoBtn").onclick();
  assert.equal(byId.get("infoOverlay").classList.contains("open"), true);
  byId.get("infoCloseBtn").onclick();
  assert.equal(byId.get("infoOverlay").classList.contains("open"), false);

  // Ronde 5 oplossen -> Hoera-tussenstand
  win.SolarBeat.goToRound(4);
  const w5 = win.SolarBeat.WORDS_NL[4].word;
  for (const ch of new Set(w5.split(""))) {
    byId.get("grid9x6").children.find((b) => b.textContent === ch).onclick();
  }
  assert.equal(byId.get("milestoneOverlay").classList.contains("open"), true);
  byId.get("milestoneContinueBtn").onclick();
  assert.equal(win.SolarBeat.getState().roundNumber, 6);

  // Terug-knop sluit en stopt geluid
  byId.get("backBtn").onclick();
  assert.ok(postedMessages.includes("close-groove"));
  assert.equal(win.SolarBeat.getState().isPlaying, false);
});

if (failed === 0) {
  console.log(`\n🎉 Opus-toets geslaagd: alle ${passed} controles groen!`);
} else {
  console.error(`\n⚠️ ${failed} van ${passed + failed} controles gefaald.`);
}
