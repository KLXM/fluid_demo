@AGENTS.md

# klxm/fluid_demo – Orientierung für Claude Code

- Einstieg: `src/Demo.php` (Docblock oben: Ablauf einer Gast-Anfrage, erlaubte Aktionen `WRITES`/`READS`) und
  `src/Gate.php` (Einlass, Cookie, Begrenzungen `LIMITS`). README.md beschreibt Ablauf und Sicherheit für Nutzer.
- Schnittstelle zu fluid: Extension Points `FLUID_GUEST_USER`, `FLUID_API_ACTION`, `FLUID_EDITOR_CONFIG`,
  `FLUID_SETTINGS_SCHEMA`, `FLUID_KIT` – beschrieben in der Entwickler-Referenz von fluid (`docs/entwickler.md`,
  Abschnitt „Gastzugang (für AddOns)“). Ändert fluid dort etwas, hier nachziehen.
- Frontend: `assets/demo-start.js` (vor dem Start), `assets/demo.js` (im Editor); ohne Build-Schritt, direkt bearbeiten.
- Lokale Testinstallation: ein REDAXO 6 mit fluid, fluid plus und fluid_demo (per Composer-Pfad-Repository), Inhalte
  mit `bin/console fluid:demo --set=redaxo6` (fluid; nur Testinstallationen), Auftritt mit
  `bin/console fluid-demo:brand`. Im Backend einen Benutzer ohne Admin-Rechte anlegen und im Reiter „Demo“ der
  Website-Einstellungen wählen; die Demo im privaten Fenster testen (angemeldete Nutzer sehen keinen Demo-Knopf).
- Trailer: `SITE=… LOGIN_USER=… LOGIN_PASS=… node tools/video/trailer.mjs` (braucht Playwright und ffmpeg, Ergebnis
  in `tools/video/out/`, nicht im Repo).
- Beim Ändern immer fragen: Schreibt die Aktion etwas außerhalb der Transaktion? Dann für Gäste sperren.
