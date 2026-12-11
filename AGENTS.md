# AGENTS.md – Regeln für Beiträge (Menschen und KI)

**klxm/fluid_demo** ist eine Ergänzung für fluid: Demo-Modus, in dem Besucher die Website ohne Anmeldung bearbeiten
und nichts gespeichert wird (Knopf „Demo starten“, Bot-Prüfung, Demo-Leiste). Dazu Konsolenbefehle für den Auftritt
der öffentlichen fluid-Website. Composer: `klxm/fluid_demo`, verlangt PHP ^8.5, `redaxo/core` ^6, `klxm/fluid` und
`klxm/fluid_plus` (Kits und Elemente der Demo). fluid selbst bringt keine Demo und keinen Gastzugang mit.

## Aufbau

- `src/` (Namespace `Klxm\FluidDemo\`):
  - `DemoAddon` – Boot, Cache-Kennung der Assets.
  - `Demo` – Einstellungen (Reiter „Demo“ in den Website-Einstellungen von fluid über `FLUID_SETTINGS_SCHEMA`),
    Gastzugang (`FLUID_GUEST_USER`, `FLUID_API_ACTION`, `FLUID_EDITOR_CONFIG`, `FLUID_KIT`), Ausgangsstand
    (`prepare`), Transaktion mit Wiederholung der Aktionen und Rollback, feste IDs neuer Blöcke (`PIN_BASE`),
    erlaubte Aktionen `WRITES`/`READS`.
  - `Gate` – Einlass: signierte Rechenaufgabe, Honigtopf, Mindestzeit, Demo-Cookie, Begrenzung je IP
    (`?fluid_demo_gate=challenge|start|end`).
  - `FluidVersion` – Platzhalter `{fluid-version}` in der Ausgabe.
  - `Console/BrandCommand` – `fluid-demo:brand` (Kit NativeCSS mit Vorlage „Oranje“, Wortmarke, Favicon;
    `--keep-design`, `--secondary`, `--plus` für den Bereich „plus“ in Blau).
  - `Console/RestructureCommand` – `fluid-demo:restructure` (Menü der fluid-Website umordnen, idempotent).
  - `Places/` – Demo für maps: Tabelle „Orte (Beispiel)“ (`rex_yf_place`, YForm optional), Datenquellen
    `fluid_demo_places`/`_en`, Profil `fluid_demo.places`, PDF „Anfahrt“ (`fluid_demo_pdf`, klxm/pdf optional);
    `Console/PlacesCommand` – `fluid-demo:places` (Beispielorte schreiben).
- `assets/demo-start.js` (Knopf und Dialog, Lösung der Aufgabe), `assets/demo.js` (Demo-Leiste im Editor:
  Aktionen merken und mitschicken, Zurücksetzen, Beenden, Kit wechseln), `assets/brand/` (Wortmarken, Icons, OFL-Lizenzen).
- `tools/` – `wordmark.py` (Wortmarken erzeugen), `video/trailer.mjs` (Trailer per Playwright und ffmpeg; nur
  gegen eine lokale Testinstallation), `shot-frame.html`. `tools/video/out/` und `.work/` sind nicht im Repo.
- `lang/`, `docs/website-konzept.md` (Konzept der fluid-Website, Entwurf).

## Regeln

- **Nichts darf bleiben:** Jede Gast-Anfrage läuft in einer Transaktion, die zurückgerollt wird. Neue Aktionen nur
  freigeben, wenn sie nichts außerhalb der Datenbank schreiben (Dateien, Caches, Mails, externe Dienste); sonst in
  `Demo` sperren. Der Demo-Benutzer hat nie Admin-Rechte; Gäste sehen nur die veröffentlichte Fassung.
- Erweitern nur über die Extension Points von fluid (siehe Entwickler-Referenz von fluid, „Gastzugang für AddOns“),
  keine Eingriffe in fluid-Code. Eigener Code in Listenern prüft `\Klxm\Fluid\Editing::isGuest()`.
- Texte nur über `lang/de_de.lang` und `lang/en_gb.lang` (beide pflegen). Leiste und Dialog in der Sprache der Seite,
  **Konsole englisch**.
- Commit-Texte englisch; neue Code-Kommentare englisch (ältere Dateien wie `Demo.php`, `Gate.php` sind noch deutsch
  kommentiert). `CHANGELOG.md`, README und `docs/` deutsch.
- Redaktion und Besucher arbeiten auf der Website, nicht im Backend. Für Nutzer heißt es „Elemente“.
- CSP: keine Inline-Skripte, keine `style`-Attribute im Frontend-HTML; Skripte als Dateien in `assets/`.
- Keine Dienste oder Cookies Dritter für die Bot-Prüfung.
- Testdateien des Cores (`tests/`, `.tools/fixtures` von redaxo/core) nie ändern.
- Paketnamen nie umbenennen, veröffentlichte Tags nie verschieben; neue Version `1.0.0-beta.N`, Release auf GitHub
  mit Text aus `CHANGELOG.md`.
- GitHub-Beschreibung beginnt mit „REDAXO 6 AddOn :: “.
- Keine Geheimnisse, Zugangsdaten oder Kundendaten in Code, Skripten, Beispielen und Commits. Zugangsdaten für
  Skripte wie den Trailer nur über Umgebungsvariablen (`SITE`, `LOGIN_USER`, `LOGIN_PASS`).

## Prüfen vor dem Commit

- `php -l` auf geänderte PHP-Dateien.
- Es gibt keine automatischen Tests. In einer lokalen Installation mit fluid und fluid plus prüfen: Demo einschalten,
  als Besucher (ohne Backend-Anmeldung) „Demo starten“, Blöcke ändern, speichern, neu laden, „Zurücksetzen“,
  „Demo beenden“ – danach darf sich in der Datenbank nichts geändert haben.
- Konsolenbefehle nur gegen eine lokale Testinstallation ausprobieren (`bin/console fluid-demo:brand --help`).
- Eintrag in `CHANGELOG.md`, README nachziehen (Sicherheit, Begrenzungen, gesperrte Funktionen).
