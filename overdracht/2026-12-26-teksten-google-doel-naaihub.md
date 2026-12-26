# Overdracht aan live-sessie: Google-titel, Ons doel en Solar Naai-Hub (26-12-2026)

**Status:** Goedgekeurd door John op 26-12-2026. **Nog NIET live.**
**Tak:** `overdracht/teksten-google-doel-naaihub-26-12` — **ALLEEN voor overdracht, NIET samenvoegen met `live`.**
**Belangrijke regel van John:** **Verander niets meer aan de onderstaande goedgekeurde teksten.** Neem ze letterlijk over.

---

## Instructies voor de sessie die dit live zet

1. Werk op de nieuwste `live`-tak (nu versie `0.387`).
2. Pas alleen de **3 onderstaande plekken** in `index.html` aan met de exacte goedgekeurde teksten hieronder.
3. **Gebruik nergens het woord `clean`**, nergens `onderzoeken` (als onderzoekscentrum), en noem bij de Solar Naai-Hub **geen vast aantal proef-hubs** (verwijder dus ook de oude zin *"Vijf proef-hubs zouden samen ongeveer €3.750 kosten"* / *"Five pilot hubs would cost approx. €3,750 in total"*).
4. **Vertalingen & kennisbestanden gelijk trekken:**
   - Werk ook `kennis/nl.txt` (en eventuele andere `kennis/*.txt` als die de oude € 750 of "3 zonne-wasmachines" bevatten) bij zodat ze overeenkomen met deze teksten.
   - Vertaal de nieuwe NL/EN-teksten voor punt 2 en 3 naar FR, ES en SW (en Twi/Susu waar aanwezig), en zet erbij dat moedertaalsprekers ze nog moeten nakijken.
5. **Versienummer & cache:**
   - Verhoog het versienummer in `index.html`, werk `Bijgewerkt` bij en pas `sw.js` aan volgens de normale live-procedure.
   - Controleer na het live zetten dat er geen JavaScript-fouten zijn en dat `<title>` en `<meta name="description">` goed in de `<head>` staan.
6. Zet na het live zetten een korte regel onderaan `00.06 Kennisbank` met het nieuwe versienummer.

---

## Goedgekeurde teksten (NIET MEER VERANDEREN)

### 1. Titel en Google-omschrijving (`<title>` en `<meta name="description">` in `index.html`)

**Vervang in `index.html`:**
- Oud `<title>`: `Hi Happy Electra – Solar for washing, sewing, cooking`
- Oud `<meta name="description">`: `We explore how solar power can help with washing, sewing and cooking in African neighbourhoods. Take a look and join in.`

**Door exact:**
- **`<title>` (EN):**
  `Hi Happy Electra – Solar washing, sewing and cooking start-ups`
- **`<meta name="description">` (EN):**
  `We help young adults in Africa launch local start-ups with a subscription model for solar washing, solar sewing and solar cooking — with the grid-powered All-Cooker ready to roll out as a first step. We fund the materials and tasks.`

---

### 2. Ons doel (in `index.html`, blok rond `Ons doel` / `3 zonne-wasmachines`)

**Vervang in `index.html`:**
- Oud NL: `€ [doel] → 3 zonne-wasmachines en ca. [X] gezinnen die met zonnestroom koken`
- Oud EN: `€ [doel] → 3 solar washing machines and about [X] families cooking with solar power`

**Door exact (kies kort voor een smalle kopregel, of lang waar genoeg ruimte is):**

- **NL (kort, voor in de kopregel):**
  `€ [doel] → Jongvolwassenen helpen starten met een eigen verhuur- en abonnementsdienst voor wassen, naaien of koken (op zonnestroom, met de Alles-Koker op netstroom als eerste stap) — wij betalen het materiaal en de taken`
- **EN (kort, voor in de kopregel):**
  `€ [doel] → Helping young adults launch a local subscription service for solar washing, sewing or cooking (with the grid-powered All-Cooker as a first step) — we pay for materials and tasks`

*(Langere versie als er meer ruimte is:)*
- **NL:**
  `€ [doel] → Wij innoveren en helpen jongvolwassenen om lokale start-ups op te zetten met een abonnementssysteem. Wij betalen het materiaal en de taken zodat zij direct aan de slag kunnen en de machines in hun eigen wijk testen. De Alles-Koker (op netstroom, als eerste stap richting zonnestroom) is klaar om uit te rollen. Daarnaast kunnen we ook starten met wassen op zonnestroom (waslijnen, pers of zonne-wasmachine), met een Solar Naai-Hub op zonnestroom, of met ZonTap en ZonKist op een zonnepaneel — we beginnen met wat mensen op die plek zelf het interessantst vinden.`
- **EN:**
  `€ [doel] → We innovate and help young adults build local start-ups with a subscription model. We pay for the materials and tasks so they can get started right away and test the machines in their own neighbourhood. The All-Cooker (on grid power, as a first step towards solar cooking) is ready to roll out. We can also start with solar washing (lines, press or solar washing machine), a Solar Sewing Hub on solar power, or SunTap and Sun-Cooker on a solar panel — we begin with what people there find most useful.`

---

### 3. Solar Naai-Hub (in `index.html`, blok rond `€750 per hub` en `Vijf proef-hubs`)

**Vervang in `index.html`:**
- Oud NL: `Naast DC Wassen is de Gedeelde 24V DC Solar Naai-Hub onze tweede pijler. Eén complete 4-persoons hub (550W zonnepaneel + 24V 50Ah lithium-accu + 4× 24V-aandrijving + LED/USB) vraagt ongeveer €750 per hub (€700 tot €820, afhankelijk van het land).` + oude bullet `Wat een proef zou kosten: Vijf proef-hubs zouden samen ongeveer €3.750 kosten. Het veldonderzoek begroten we apart. Er is niets toegezegd.`
- Oud EN: `Alongside DC Washing, the Shared 24V DC Solar Sewing Hub is our second pillar. One complete 4-tailor hub (550W solar panel + 24V 50Ah lithium battery + 4× 24V drive + LED/USB) requires approx. €750 per hub (€700 to €820 depending on the country).` + oude bullet met `Five pilot hubs` / `€3,750`.

**Door exact:**
- **NL:**
  `Naast DC Wassen is de Gedeelde 24V DC Solar Naai-Hub een aparte pijler, altijd op zonnestroom en met een abonnementssysteem. Die moeten we nog bouwen. Eén complete 4-persoons hub (550W zonnepaneel + 24V 50Ah lithium-accu + 4× 24V-aandrijving + LED/USB) vraagt naar schatting ongeveer € 860 per hub (€ 780 tot € 960, afhankelijk van het land). Wij betalen het materiaal en de taken om lokaal te testen. Er is niets toegezegd.`
- **EN:**
  `Alongside DC Washing, the Shared 24V DC Solar Sewing Hub is a separate pillar, always on solar power and offered through a subscription model. We still need to build it. One complete 4-tailor hub (550W solar panel + 24V 50Ah lithium battery + 4× 24V drive + LED/USB) is estimated at about € 860 per hub (€ 780 to € 960, depending on the country). We pay for the materials and tasks to test locally. Nothing is promised yet.`

*(Verwijder de oude bullet met het vaste aantal proef-hubs en € 3.750; laat de bullet over de technische grens / strijkijzer gewoon staan.)*
