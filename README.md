# KauzShop

KauzShop bündelt Interessenlisten und Veranstaltungstickets für das Bitkauz-Ökosystem.

- **LightKauz und PyroKauz** haben jeweils ein Formular für Interessenten an Modulen. Die Vormerkung speichert die E-Mail-Adresse beim gewählten Projekt. Mehrfache Einträge derselben Adresse im selben Projekt werden zusammengeführt.
- **Ticketshop** zeigt bevorstehende Veranstaltungen und freie Plätze. Reservierungen erhalten auf der Seite eine Buchungsnummer. Je Veranstaltung und E-Mail-Adresse ist eine Reservierung mit bis zu sechs Plätzen möglich.

## Lokal starten

Vorausgesetzt wird PHP ab 8.2 mit PDO_SQLite und SQLite ab 3.38.

```sh
php -S 127.0.0.1:8080 -t public
```

Der KauzShop ist unter [127.0.0.1:8080](http://127.0.0.1:8080/) erreichbar. Die Datenbank entsteht unter `var/`. Der Webserver liefert ausschließlich `public/` aus.

## Veranstaltungen und Listen verwalten

Veranstaltungstermine werden in der Zeitzone Europe/Berlin eingegeben und angezeigt.

```sh
php bin/shop.php event:add 'Testveranstaltung' 'Wendhausen' '2030-05-01 18:00' 30
php bin/shop.php interest:list
php bin/shop.php reservation:list
php bin/shop.php reservation:cancel BUCHUNGSNUMMER
```

## PDFs einer Buchung zuordnen

Rechnungen und andere Belege werden außerhalb des KauzShops manuell erstellt. Der Shop verarbeitet keine Zahlungen und erzeugt keine Rechnungen. Die Verwaltung kann vorhandene PDFs zu einer Buchung hinterlegen, auflisten und wieder ausgeben. Die Belege liegen in der Datenbank außerhalb des Webverzeichnisses und bleiben bei einer Stornierung zugeordnet.

```sh
php bin/shop.php document:add BUCHUNGSNUMMER rechnung.pdf
php bin/shop.php document:list BUCHUNGSNUMMER
php bin/shop.php document:read BUCHUNGSNUMMER DOKUMENT_ID > rechnung-kopie.pdf
```

Der Entwicklungsstand ist für lokale Tests gedacht. Für öffentliche Interessenlisten stehen E-Mail-Bestätigung, Abmeldung und Versand von Projektupdates aus. Der Ticketshop unterstützt bisher Testreservierungen und die manuelle Verwaltung. Automatische Bestätigungsmails, digitale Eintrittskarten und ein Kundenbereich für Dokumente stehen aus.
