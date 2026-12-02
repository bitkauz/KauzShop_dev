# KauzShop

KauzShop ist der geplante Shop für das Bitkauz-Ökosystem. Er soll Produkte und passende Leistungen projektübergreifend an einem Ort auffindbar machen. Die Produktseiten der einzelnen Projekte bleiben die Anlaufstelle für technische Details.

## Erster Entwicklungsstand

Für die erste Version ist ein deutschsprachiger Katalog mit Verwaltung vorgesehen. Damit lassen sich Sortiment, Produktdarstellung und Pflege der Daten ausprobieren.

- **Katalog** mit Filtern nach Projekt und Produktart.
- **Produktseiten** mit Beschreibung, Bildern, Varianten, Anzeigestatus und einem Link zur jeweiligen Projektseite. Preise werden erst angezeigt, wenn sie feststehen.
- **Verwaltung** zum Anlegen, Bearbeiten und Veröffentlichen von Angeboten.
- **Status** für Entwürfe, angekündigte Produkte und veröffentlichte Angebote. Die tatsächliche Bestellbarkeit wird separat abgebildet, sobald der Bestellweg feststeht.

Als erste Testkandidaten bieten sich LightKauz-Module und Zubehör sowie Archivkauz-Software an. Serviceleistungen, etwa ein Bring-in-Update, können als eigene Angebotsart geführt werden. Welche Angebote zum Start aufgenommen werden, ist offen.

## Technischer Vorschlag

PHP und SQLite als Basis für den ersten Entwicklungsstand. Der Katalog und die Verwaltung nutzen gemeinsame Produktdaten. Produktvarianten erhalten eigene Artikelnummern, sobald sie als eigenständige Angebote geführt werden. Eine Migration legt die Tabellen für Projekte, Produkte und Varianten an. Testangebote werden separat eingespielt.

## Vor dem Checkout zu entscheiden

- Welches Sortiment zum Start aufgenommen wird und ob physische Produkte, Softwarelizenzen oder Leistungen zuerst angeboten werden.
- Ob der erste öffentliche Stand Bestellanfragen annimmt oder direkt einen Warenkorb mit Checkout bekommt.
- Ob KauzShop Lizenzen und Rechnungen später über bestehende Systeme abwickelt oder diese Aufgaben selbst übernimmt.
