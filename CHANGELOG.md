# Changelog

## 1.0.0-beta.11 – 2027-01-01

- fluid_demo enthält nur noch die Besucher-Demo (Demo starten, Einlass, Demo-Leiste). Alles, was nur die fluid-Website braucht – Orte-Tabelle und Karten-Beispiel, PDF „Anfahrt“, Element „Ausgewählte Orte“, `{fluid-version}`, Wortmarken, Trailer und die Befehle `fluid-demo:brand`, `fluid-demo:places`, `fluid-demo:restructure` –, liegt jetzt im Repo [KLXM/fluid_website](https://github.com/KLXM/fluid_website) (Befehle dort `fluid-website:…`, Schlüssel `fluid_website_…`).

## 1.0.0-beta.10 – 2027-01-01

- `fluid-demo:brand`: Favicon und App-Icon der Hauptwebsite jetzt über [klxm/webapp](https://github.com/KLXM/webapp) statt routes. **Verlangt** fluid plus ≥ 1.0.0-beta.51 und routes ≥ 1.0.0-beta.18.

## 1.0.0-beta.9 – 2027-01-01

- `fluid-demo:brand`: Der Tropfen aus der Wortmarke wird Favicon und App-Icon der Hauptwebsite (klxm/routes, installierbar mit Offline-Modus, theme-color Orange); dafür `fluid-icon-512.png` (PNG mit Farbverlauf) und das SVG als SVG-Favicon. Der Tropfen in `fluid-icon.svg` und `fluid-plus-icon.svg` ist jetzt geneigt wie in der Wortmarke.
- `fluid-demo:brand`: Die Web-App heißt „fluid“, solange in routes kein Name eingetragen ist. **Verlangt** routes ≥ 1.0.0-beta.17, wenn routes installiert ist.

## 1.0.0-beta.8 – 2026-12-23

- An den REDAXO-Core angepasst (#6906, typisierte Extension Points für Start, Ausgabe und Sitzung): Demo-Modus und Versionshinweis hängen an `AddonsBooted` und `ResponseOutputFilter`. **Verlangt** REDAXO-Core 6.x ab #6906.

## 1.0.0-beta.7 – 2026-12-16

- Beispieltabelle **„Orte (Beispiel)“** (`rex_yf_place`, nur mit YForm und maps): 26 Orte in Köln – Sehenswürdigkeiten, Museen, Parks, Bahnhöfe und erfundene Cafés – mit Kategorie, Adresse, Ort, Kurzbeschreibung (deutsch und englisch) und Link. Befüllen mit `bin/console fluid-demo:places` (`--reset` schreibt sie neu).
- Datenquellen für maps `fluid_demo_places` und `fluid_demo_places_en` (englische Texte) und Kartenprofil `fluid_demo.places`: Gruppen, Suche, Filter je Kategorie, „In meiner Nähe“, Liste und Export als PNG – Texte in der Sprache der Seite.
- Beispiel-PDF „Anfahrt“ (Endpunkt `fluid_demo_pdf`, `&lang=de|en`): Straßenkarte am Kölner Dom und die fünf nächsten Orte mit zweiter Karte, gezeichnet von maps als SVG, gesetzt mit klxm/pdf. Das PDF liegt einen Tag im Cache des AddOns. Nur mit klxm/pdf (`suggest`), sonst 404 und kein Link auf der Demo-Seite.

## 1.0.0-beta.6 – 2026-11-30

- Der Kit-Wechsel der Demo bietet nur Kits derselben Familie an.

## 1.0.0-beta.5 – 2026-11-30

- Läuft mit yrewrite statt routes (verlangt fluid ≥ 1.0.0-beta.50). Gäste ändern keine Adressen mehr.

## 1.0.0-beta.4 – 2026-11-29

- `fluid-demo:brand --plus`: Bereich „plus“ im Look der Website in Blau mit der Wortmarke „fluid plus“ (eigener Stil je Bereich, fluid `Area`).
- `fluid-demo:brand --secondary`: übernimmt nur die Zweitfarbe der Vorlage „Oranje“.
- Wortmarken „fluid“ (orange) und „fluid plus“ (blau) in Schreibschrift mit Tropfen, Vorlage „Oranje“, Favicon als Einstellung.
- Trailer-Skript und Bildschirm-Rahmen für Screenshots; Befehl `fluid-demo:restructure` für das Menü fluid · plus · REDAXO 6 · News.
- Doku: AGENTS.md, CLAUDE.md, README korrigiert.

- Besucher probieren die **Seiteneinstellungen** aus: Adresse (auch eigene Adresse und Ebene ausblenden), SEO-Angaben
  und **Kurzlinks** – gemerkt und abgespielt wie die Blöcke, gespeichert wird nichts. Titel und Online-Status bleiben
  unverändert. Voraussetzung: Die Rolle des Demo-Benutzers hat „Artikel bearbeiten“ bzw. „Kategorien bearbeiten“.
- Das Routing läuft in der Demo ohne Cache-Dateien (`Routes::volatile()` aus fluid) – geänderte Adressen erreichen
  nie andere Besucher.
- Nach dem Abspielen bleiben API- und Ansichtsadressen des Editors auf der echten Adresse der Seite.
- Bilder: Regeln aus InlineStyle beim Abspielen übernehmen (eee4379); `{fluid-version}` auf der Website (0e4aa47).

## 1.0.0-beta.3 – 2026-11-28

- Nutzt `BlockData::TEXT_EXCLUDED` (die Suche liegt jetzt in fluid_plus).

## 1.0.0-beta.2 – 2026-11-28

- Verlangt fluid_plus: Die Kits mit den Elementen der Demo liegen seit fluid 1.0.0-beta.26 dort.

## 1.0.0-beta.1 – 2026-11-18

- Demo für fluid als eigenes AddOn:
  - Besucher starten die Demo per Knopf nach einer Bot-Prüfung ohne Dienste Dritter (Rechenaufgabe, unsichtbares
    Feld, Mindestzeit, Begrenzung je IP).
  - Sie bearbeiten die Website wie echt, gespeichert wird nichts: Jede Anfrage läuft in einer Transaktion, die
    zurückgerollt wird.
  - Gäste sehen nur Öffentliches: Live-Fassung, ohne Offline-Blöcke, ohne interne Einstellungen.
  - Hervorgegangen aus einem Entwurf, der zunächst direkt in fluid steckte.
- Kit ausprobieren: Knopf „Kit: …“ in der Leiste (ab zwei Kits) wechselt das Kit nur im eigenen Browser (Cookie
  `fluid_demo_kit`, ausgewertet über `FLUID_KIT` nur in einer gestarteten Demo); Design-Vorschau je Kit.
- Angepasst an REDAXO-Core `cf598c1`: kein `uninstall()` mehr. Entfernen per `composer remove` und
  `console migrate:cleanup`, die Demo vorher ausschalten (README).
