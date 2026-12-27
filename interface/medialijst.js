// Decimale MB (bestandsgrootte in bytes / 1 000 000), zonder cache of compressie.
// Film = pagina, scripts, geluid en eventuele schermbeelden op normaal tempo.
// De acht modellen delen dezelfde pagina, scripts en navigatiebeelden.
export function medialijst(t, taal, stad) {
  const kaartTaal = ['nl','fr'].includes(taal) ? taal : 'en';
  const stem = taal === 'nl' ? 'nl' : 'en';
  const regio = stad === 'nl' ? 1 : 0;
  const kaart = id => 'film/kaart/'+id+'-'+kaartTaal+'.webp';
  const posterTaal = ['es','sw'].includes(taal) ? taal : kaartTaal;
  const poster = id => 'geefdoor/'+id+'-'+posterTaal;
  const lijst = [];
  function film(titel, adres, mb, duur, beeld, alt) {
    lijst.push({soort:'film', titel, adres, mb, duur, beeld, alt});
  }
  function plaat(titel, adres, mb, alt, beeld=adres) {
    lijst.push({soort:'plaat', titel, adres, mb, alt, beeld});
  }
  const nieuw = {nl: 0.836997, en: 0.839013};
  const oud = {nl: 1.183317, en: 1.226613};
  const lang = {nl: 0.758836, en: 0.802132};
  const intro = "film/index.html";
  film(t("Wat doen wij?", "What do we do?"), intro, nieuw[stem], (stem==="nl" ? [48,51] : [49,52])[regio], kaart("wat"), t("Een naaimachine en een pan op de binnenplaats.", "A sewing machine and a pot in the courtyard."));
  film(t("De weg vinden", "Finding your way"), "film/weg.html", {nl: 0.681253, en: 0.676681, fr: 0.679455, es: 0.670909, sw: 0.685143}[taal], 43, kaart("weg"), t("Een hand wijst naar de zoekknop.", "A hand pointing to the search button."));
  film(t("Door de wijk", "Around the neighbourhood"), "film/straat.html", 0.678949, 52, kaart("straat"), t("Mensen lopen langs marktkramen.", "People walking past market stalls."));
  film(t("De binnenplaats", "The courtyard"), "film/binnenplaats.html", 0.763232, 60, kaart("plaats"), t("Bewoners op een erf met een waslijn.", "Residents in a yard with a clothesline."));
  film(t("Bij de kleermaker", "At the tailor’s"), "film/kleermaker.html", 0.38951, 43, kaart("naai"), t("Het wiel en de riem van een naaimachine.", "The wheel and belt of a sewing machine."));
  film(t("Een dag vol energie", "A day full of energy"), "film/leefstijl.html", 0.694802, 54, kaart("leef"), t("Hardlopers onder een palmboom.", "Runners under a palm tree."));
  film(t("Leefstijl op school", "Healthy habits at school"), "film/leefstijl-school.html", 0.685044, 65, kaart("leef"), t("Hardlopers onder een palmboom.", "Runners under a palm tree."));
  film(t("Het festival in het kort", "Festival preview"), "wat-als/teaser.html", 0.119946, 19, poster("was")+"-klein.webp", t("Twee vrouwen wassen met de hand.", "Two women washing clothes by hand."));
  film(t("Festivaltrailer", "Festival trailer"), "wat-als/trailer.html", 0.15654, 36, poster("zon")+"-klein.webp", t("De zon boven machines voor wassen, naaien en koken.", "The sun above machines for washing, sewing and cooking."));
  film(t("Wat doen wij? Kort", "What do we do? Short version"), intro+"?kort=1", nieuw[stem], 25, kaart("wat"), t("Een naaimachine en een pan op de binnenplaats.", "A sewing machine and a pot in the courtyard."));
  film(t("Wat doen wij? Eerdere stemmen", "What do we do? Earlier voices"), intro+"?oud=1", oud[stem], (stem==="nl" ? [54,61] : [57,65])[regio], kaart("wat"), t("Een naaimachine en een pan op de binnenplaats.", "A sewing machine and a pot in the courtyard."));
  film(t("Wat doen wij? Lange versie", "What do we do? Full version"), intro+"?heel=1", lang[stem], (stem==="nl" ? [136,133] : [144,141])[regio], kaart("wat"), t("Een naaimachine en een pan op de binnenplaats.", "A sewing machine and a pot in the courtyard."));

  // Op de gerechtenposter staan stadsnamen in het beeld zelf.
  if (stad && stad !== "nl") plaat(t("Welk gerecht eerst?", "Which dish first?"), poster("eten")+".jpg", {nl: 0.217559, en: 0.216767, fr: 0.213827, es: 0.166690, sw: 0.163281}[posterTaal], t("Verschillende gerechten op borden.", "Different dishes on plates."), poster("eten")+"-klein.webp");
  plaat(t("Je gift", "Your donation"), poster("gift")+".jpg", {nl: 0.160132, en: 0.161208, fr: 0.161283, es: 0.158268, sw: 0.159343}[posterTaal], t("Munten boven een pers en een wasmachine.", "Coins above a press and a washing machine."), poster("gift")+"-klein.webp");
  plaat(t("Taken in je stad", "Tasks in your city"), poster("jong")+".jpg", {nl: 0.146371, en: 0.140242, fr: 0.154774, es: 0.129726, sw: 0.126831}[posterTaal], t("Twee mensen kijken over de wijk uit.", "Two people looking out over the neighbourhood."), poster("jong")+"-klein.webp");
  plaat(t("Naaien op zonnestroom", "Solar sewing"), poster("naai")+".jpg", {nl: 0.127928, en: 0.117071, fr: 0.127412, es: 0.116972, sw: 0.116939}[posterTaal], t("Een naaimachine naast de zon.", "A sewing machine next to the sun."), poster("naai")+"-klein.webp");
  plaat(t("Hoe waste oma?", "How did grandma wash clothes?"), poster("oma")+".jpg", {nl: 0.170762, en: 0.172967, fr: 0.168349, es: 0.158112, sw: 0.151515}[posterTaal], t("Een kind en een oudere vrouw bij de waslijn.", "A child and an older woman by a clothesline."), poster("oma")+"-klein.webp");
  plaat(t("Gegevens verzamelen", "Collecting information"), poster("stap")+".jpg", {nl: 0.161337, en: 0.156622, fr: 0.166203, es: 0.152319, sw: 0.152031}[posterTaal], t("Van een stad kiezen tot een taak afronden.", "From choosing a city to completing a task."), poster("stap")+"-klein.webp");
  plaat(t("Een teil was", "A tub of laundry"), poster("was")+".jpg", {nl: 0.16366, en: 0.166363, fr: 0.169183, es: 0.154929, sw: 0.158052}[posterTaal], t("Twee vrouwen wassen met de hand.", "Two women washing clothes by hand."), poster("was")+"-klein.webp");
  plaat(t("Eén zon, drie machines", "One sun, three machines"), poster("zon")+".jpg", {nl: 0.168732, en: 0.168034, fr: 0.164503, es: 0.150898, sw: 0.153938}[posterTaal], t("De zon boven machines voor wassen, naaien en koken.", "The sun above machines for washing, sewing and cooking."), poster("zon")+"-klein.webp");
  plaat(t("Wat doen wij?", "What do we do?"), kaart("wat"), {nl: 0.013396, en: 0.013494, fr: 0.013312}[kaartTaal], t("Een naaimachine en een pan op de binnenplaats.", "A sewing machine and a pot in the courtyard."));
  plaat(t("De weg vinden", "Finding your way"), kaart("weg"), {nl: 0.014734, en: 0.013902, fr: 0.014542}[kaartTaal], t("Een hand wijst naar de zoekknop.", "A hand pointing to the search button."));
  plaat(t("Door de wijk", "Around the neighbourhood"), kaart("straat"), {nl: 0.019246, en: 0.019264, fr: 0.019012}[kaartTaal], t("Mensen lopen langs marktkramen.", "People walking past market stalls."));
  plaat(t("De binnenplaats", "The courtyard"), kaart("plaats"), {nl: 0.01598, en: 0.015512, fr: 0.015692}[kaartTaal], t("Bewoners op een erf met een waslijn.", "Residents in a yard with a clothesline."));
  plaat(t("Bij de kleermaker", "At the tailor’s"), kaart("naai"), {nl: 0.014226, en: 0.013524, fr: 0.014686}[kaartTaal], t("Het wiel en de riem van een naaimachine.", "The wheel and belt of a sewing machine."));
  plaat(t("Een dag vol energie", "A day full of energy"), kaart("leef"), {nl: 0.01541, en: 0.014954, fr: 0.015712}[kaartTaal], t("Hardlopers onder een palmboom.", "Runners under a palm tree."));
  plaat(t("Naaien en koken", "Sewing and cooking"), "film/kaart/wat-beeld.webp", 0.010264, t("Een naaimachine en een pan op de binnenplaats.", "A sewing machine and a pot in the courtyard."));
  const modelMB = 1.637606;
  function machine(id, groot, detail, alt, dichtbij=alt) {
    const titel = window.__d3Naam(id, taal);
    const beeld = "img/3d/"+id+".webp";
    plaat(titel, "img/"+id+".webp", groot, alt);
    plaat((id==="naai" ? t("Naaimachine", "Sewing machine") : titel)+" · "+t("Van dichtbij", "Close up"), beeld, detail, dichtbij);
    lijst.push({soort:"model", titel, adres:"3d.html#"+id, mb:modelMB, beeld, alt:dichtbij});
  }
  machine("was", 0.018146, 0.015006, t("Een trommel in een hoog frame.", "A drum in a tall frame."));
  machine("pers", 0.009446, 0.008492, t("Een pers met een emmer eronder.", "A press with a bucket underneath."));
  machine("naai", 0.015188, 0.006646, t("Werktafels onder een dak met zonnepanelen.", "Work tables under a roof with solar panels."), t("Een zwarte naaimachine op een tafel.", "A black sewing machine on a table."));
  machine("besch", 0.008322, 0.008668, t("Een apparaat met een rode knop naast een pan.", "A device with a red button beside a pot."));
  machine("start", 0.006938, 0.006994, t("Een pan met een regelkastje.", "A pot with a control box."));
  machine("prem", 0.007774, 0.00965, t("Twee pannen met een regelkastje.", "Two pots with a control box."));
  machine("kist", 0.008402, 0.006448, t("Een open kist met een pan.", "An open box with a pot."));
  machine("tap", 0.006596, 0.010176, t("Een vat boven op een tafeltje met een kastje eronder.", "A tank on a stand with a box underneath."));
  return lijst;
}
