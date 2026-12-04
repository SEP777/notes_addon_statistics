# Statistik

Ein Addon für [Notes](https://notes.sep-7.de): Diagramme zur Ordner-Auslastung (Notizen bzw. Datenmenge je Ordner samt Unterordnern, aufklappbar bis in jeden Unterordner) und zu den Datenmengen (Notiztexte und Dateien nach Art, belegter Datei-Speicher). Nur lesend, nur eigene Daten, keine eigenen Tabellen.

## Installieren

```bash
sudo -u notes git clone https://github.com/SEP777/notes_addon_statistics /var/www/notes/addons/statistik
```

Der Ordner muss `statistik` heißen (gleich der `id` in `addon.json`). Danach unter **System** aktualisieren (baut die Oberfläche neu), das Addon unter **System → Erweiterungen** und dann unter **Einstellungen → Erweiterungen** einschalten. Die Seite liegt unter `/statistik`.

## Entwickeln

In einer lokalen Notes-Installation nach `addons/statistik` klonen, dann:

- `php artisan test` – Notes-Tests samt `tests/` dieses Addons
- `npm run build` bzw. `composer run dev`

Aufbau und Regeln: Kapitel „Eigenes Addon entwickeln“ in der Notes-Anleitung.
