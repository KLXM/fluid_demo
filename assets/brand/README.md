# fluid – Wortmarke und Icon

Wie bei NativeCSS: der Tropfen (1,3-mal so hoch wie das „f“, 12° geneigt wie die Schrift, mit Abstand), „fluid“ in Schreibschrift (Dancing Script), bei „fluid plus“ dazu „plus“ fett (Inter 800). Alle
Buchstaben sind Pfade – keine Webschrift nötig.

| Datei | Verwendung |
|---|---|
| `fluid-wordmark.svg`, `fluid-plus-wordmark.svg` | eigenständig (README, Social): Farben per `prefers-color-scheme` |
| `…-light.svg`, `…-dark.svg` | Logo der Website hell und dunkel (Website-Einstellungen, folgt dem Umschalter) |
| `fluid-icon.svg` | Favicon und Marke: Tropfen mit Orange-Verlauf |

Farben: Orange `#C2410C` (dunkel `#FB923C`), Schrift `#1F1A17` (dunkel `#F7F2EC`).

Neu erzeugen (fontTools mit brotli):

    python tools/wordmark.py dancing-script-latin-700-normal.woff2 inter-latin-wght-normal.woff2 assets/brand

Schriften nur zur Erzeugung der Pfade, nicht ausgeliefert: Dancing Script (Impallari Type) und Inter (Rasmus
Andersson), beide SIL Open Font License 1.1 (`OFL-*.txt`). Die OFL erlaubt die Verwendung in Logos.
