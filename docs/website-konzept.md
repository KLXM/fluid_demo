# fluid.klxm.de – Konzept für den Neuauftritt

Stand 28.11.2026 · Entwurf zur Abstimmung

## Ziel

fluid.klxm.de ist unsere Website mit vollem Funktionsumfang und zugleich das Schaufenster. Sie erklärt zwei Pakete:

- **fluid**: Bearbeiten direkt auf der Website, für REDAXO 6.
- **fluid plus**: das Startpaket für ganze Websites, mit Kits, Blog, Formularen, Suche, Websites und Domains.

Die Besucherin soll verstehen, was sie bekommt und was es kann, und es gleich selbst ausprobieren (Gastzugang).
Gestaltet wird im KLXM-Auftritt, nicht in den Farben des REDAXO-Backends, die sich gerade ändern.

## Gestaltung: KLXM, gebaut mit NativeCSS

Aus den Stylesheets von klxm.de und studio.klxm.de übernommen:

| | hell | dunkel |
|---|---|---|
| Hintergrund | `#EDE9E3` (warmes Papier) | `#171B23` |
| Fläche | `#E4DFD7` | `#1D222C` |
| Schrift | `#262625`, Fließtext `#484847` | `#F3EFE9`, Fließtext `#D8D3CB` |
| Akzent | `#581D47` (Aubergine) | `#E2B4D4` (Rosé) |
| zweiter Akzent (klxm.de) | `#314164` (Nachtblau) | `#A9BEF2` |

- **Schrift:** Lato für Text und Überschriften, IBM Plex Mono für Labels, Zahlen und Code. Beide liegen lokal, ohne
  Google.
- **Typografie:** große Überschriften, die mit einem Punkt enden und ein fettes Schlüsselwort haben („Bearbeiten.
  Direkt auf der **Seite.**“).
- **Kapitel-Labels in Mono** mit Raute, wie bei klxm.de: `#direktaufderseite`, `#startpaket`, `#fürentwickler`.
- **Ton:** kurz, selbstbewusst, mit Augenzwinkern; „Sie“.
- **Hell und dunkel** mit Umschalter, Bewegung abschaltbar (`prefers-reduced-motion`, Knopf „Animation anhalten“).

**Umsetzung (entschieden 28.11.):** kein eigenes Kit. Das **Kit NativeCSS wird erweitert**, damit alle etwas davon
haben. Der Auftritt kommt aus der Design-Vorlage **„Oranje“** (KLXM-ähnlich, nicht 1:1) mit einer **fließenden Note**:
Abschnitts-Hintergrund „Fließend“ (treibende Farbfelder), Wellen-Übergänge. Lato und IBM Plex Mono liegen
selbst gehostet in fluid.

## Storytelling mit NativeCSS

NativeCSS bringt die Bausteine schon mit. Daraus werden Elemente oder Varianten im Kit NativeCSS in fluid_plus, damit
sie allen nützen:

| Wirkung | NativeCSS | als Element |
|---|---|---|
| Karten stapeln sich beim Scrollen | `scroll-stack` | Karten, Variante „gestapelt“ |
| Abschnitt bleibt stehen, Inhalt wechselt | `reveal-pin`, `scrolly` | Scrollytelling (vorhanden) mit Variante „angeheftet“ |
| Waagerechte Galerie beim Scrollen | `scroll-horizontal` | neu: „Querlauf“ |
| Text erscheint Wort für Wort | `text-reveal` | Zitat/Statement, Variante „aufdecken“ |
| Laufband | `marquee` | neu: „Laufband“ (z. B. Funktionen, Logos) |
| Zahlen zählen hoch | `count-up` | Kennzahlen, Variante „zählen“ |
| Zeitleiste und Fahrplan | `timeline`, `roadmap` | neu: „Fahrplan“ |
| Vorhang, Morphing, Spotlight | `curtain`, `morph`, `spotlight` | Varianten von Einstieg und Medien |
| Fortschritt im Kapitel | `scroll-progress` | Teil des Kits |

## Startseite als Geschichte

1. **Einstieg:** „Bearbeiten. Direkt auf der **Seite.**“, darunter ein kurzer Satz, „Demo starten“ und „So
   funktioniert's“. Dazu der Trailer, der erst beim Klick lädt.
2. **Laufband:** Live-Bearbeitung · Versionen · Rechte · Kits · Mehrsprachig · Barrierefrei · Open Source
3. **Angeheftete Geschichte** (`#direktaufderseite`): links bleibt ein Browserfenster stehen, rechts laufen vier
   Schritte durch: anklicken → tippen → umstellen → veröffentlichen. Bei jedem Schritt wechselt das Bild.
4. **Gestapelte Karten** (`#derkern`): was fluid allein kann, je Karte eine Funktion mit Bild.
5. **Zwei Pakete** (`#startpaket`): fluid und fluid plus nebeneinander, wie eine Preisübersicht, nur ohne Preise
   („beides MIT, beides frei“): was drin ist, für wen es ist, ein Befehl zum Installieren.
6. **Querlauf** (`#kits`): Kits und Elemente als waagerechte Galerie, hell und dunkel.
7. **Statement, das sich Wort für Wort aufdeckt:** „Ihre Inhalte. Ihr Server. Ihr **REDAXO.**“
8. **Kennzahlen, die hochzählen:** Elemente, Sprachen, Tests, Zeilen Code im Kern.
9. **Fahrplan:** Beta → 1.0 → 1.1 (normale Module auf der Seite bearbeiten).
10. **Abschluss:** „Ausprobieren. Jetzt.“ mit Demo, Installieren und GitHub.

## Seitenstruktur

| Menü | Inhalt |
|---|---|
| **fluid** | Bearbeiten auf der Website, Elemente, Versionen und Freigabe, Rechte, Mehrsprachigkeit, Erweitern (Dialoge, API) |
| **fluid plus** | was dazukommt: Kits, Blog, Formulare und Daten, Suche, Websites und Domains (routes), SEO und GEO |
| **Elemente** | alle Elemente zum Ansehen und Ausprobieren (vorhandene Seiten, neu sortiert) |
| **Entwickler** | Installation (Kern oder alles), eigenes Kit, eigene Elemente, Erweiterungs-API, Konsole |
| **REDAXO 6** | das bisherige Kapitel (Was sich ändert, Umstieg …), gekürzt |
| **Demo starten** | Knopf im Kopf |

Die vorhandenen Inhalte bleiben weitgehend. Sie werden neu geordnet und in den neuen Ton gebracht. Deutsch und
Englisch.

## Reihenfolge

1. Kit „KLXM“ (Tokens, Schriften, Kopf, Fuß, Logo) auf NativeCSS.
2. Fehlende Elemente und Varianten im Kit NativeCSS (gestapelt, angeheftet, Querlauf, Laufband, aufdecken, zählen,
   Fahrplan).
3. Startseite als Geschichte, dann die Seiten von fluid und fluid plus.
4. Übrige Seiten neu ordnen, Englisch nachziehen, Screenshots und Bilder neu.

Voraussetzung ist der Wechsel von fluid.klxm.de auf NativeCSS. Er geht damit in einem Zug.

## Entschieden

- **Farben (28.11., Thomas: „Das lila gefällt mir nicht … Orange und weiß“):** Vorlage „Oranje“ (zuerst „Sand“) = Weiß, warmer Sand
  (#F7F1EA), Orange #C2410C (dunkel #FB923C), Nachtblau als Zweitfarbe; Tropfen-Icon mit Orange-Verlauf. Die
  Farbtabelle oben (Aubergine) gilt nicht mehr.
- **Marken (28.11.):** Wortmarke wie NativeCSS – geneigter Tropfen + „fluid“ in Dancing Script (Pfade), bei fluid plus
  dazu „plus“ fett in Inter. **fluid = Orange, fluid plus = Blau** (Blau von NativeCSS). Dateien in assets/brand.
- **NativeCSS-Erweiterungen (fluid_plus, 28.11.):** Karten „Gestapelt“ und „Querlauf“, Zitat „Aufdecken“, Hintergrund
  „Fließend“, Vorlage „Oranje“. Laufband, Hochzählen, Zeitleiste, Scrollytelling und Morphing gab es schon.
- **News-Beitrag über NativeCSS** (Wunsch 28.11.): was es ist, warum fluid es nutzt, welche Komponenten.
- **Neues Video** nach dem Neuauftritt (der Trailer vom 14.10. zeigt altes Design und alten Editor).

- **Kein KLXM-Logo.** Wortmarken „fluid“ und „fluid plus“ (Lato), dazu ein eigenes Favicon für fluid (28.11.).
- Bildsprache: noch offen.
