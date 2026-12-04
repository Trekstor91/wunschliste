# Wunschliste

Eine Web-App für Wunschlisten. Sie ist für das Handy gemacht und lässt sich auch am Desktop bedienen. Sie ist in schlankem PHP ohne Framework geschrieben und läuft auf normalem Webspace mit PHP und MySQL/MariaDB.

## Funktionen

- **Konten:** Mehrere Nutzer melden sich mit E-Mail und Passwort an. Registrieren kann sich nur, wer vom Admin eingeladen wurde. Ein vergessenes Passwort lässt sich über einen Link per E-Mail zurücksetzen.
- **Listen:** Jeder Nutzer kann mehrere Listen anlegen, z. B. für Geburtstag oder Weihnachten, jeweils mit Anlass, Datum und Beschreibung. Eine Liste ist nur über ihren geheimen Link erreichbar. Der Link lässt sich jederzeit erneuern, dann funktioniert der alte nicht mehr.
- **Wünsche:** Ein Wunsch hat einen Titel, einen Shop-Link, einen Preis, eine Anzahl und ein Bild.
  - Das Bild kann man hochladen (vom Handy direkt aus Kamera oder Galerie) oder als Bild-URL einfügen.
  - Fügt man einen Shop-Link ein, werden Titel, Bild und Preis automatisch übernommen, sofern der Shop das zulässt.
- **Arten von Wünschen:**
  - *Normal*, auf Wunsch mit Anzahl. Gäste können dann auch nur einzelne Stück reservieren.
  - *Gruppengeschenk*: Beliebig viele Personen tragen sich ein und sprechen das Geld untereinander ab.
  - *Unbegrenzt schenkbar*, z. B. ein Gutschein: kann beliebig oft verschenkt werden.
- **Gäste:** Gäste brauchen kein Konto. Über den Link sehen sie die Liste und reservieren mit ihrem Namen. Andere Gäste sehen, wer was besorgt. **Der Besitzer der Liste sieht die Reservierungen nicht**, damit die Überraschung bleibt.
- **Ansicht:** Wünsche lassen sich als **Kacheln oder als Liste** anzeigen; die Wahl wird im Browser gespeichert. Gäste können nach Preis oder Datum sortieren und nach „noch frei“ filtern. Der Besitzer ändert die Reihenfolge per Drag & Drop, mit Maus, Finger oder Pfeiltasten.
- **Admin-Panel:**
  - Einladungen erstellen, per E-Mail verschicken oder den Link kopieren, widerrufen
  - Nutzer bearbeiten, sperren, löschen, zum Admin machen und Passwörter zurücksetzen
  - Alle Listen und Wünsche einsehen und bearbeiten
  - Reservierungen aufheben (das kann nur der Admin)
  - Einstellungen wie Seitenname, Basis-URL und E-Mail-Versand (PHP mail() oder SMTP)

  Reservierungen auf den eigenen Listen des Admins sind im Panel zunächst ausgeblendet und lassen sich bei Bedarf einblenden.

## Voraussetzungen

- PHP **8.1 oder neuer** mit den Erweiterungen `pdo_mysql`, `mbstring` und `fileinfo`
- Optional: `curl` und `dom`, um Daten aus Shop-Links zu holen, und `gd`, um hochgeladene Bilder zu verkleinern und ihre Metadaten (z. B. GPS-Daten) zu entfernen. Ohne GD wird das Bild unverändert gespeichert.
- MySQL 5.7+ oder MariaDB 10.3+ mit einer leeren Datenbank
- Apache mit `.htaccess` (mod_rewrite empfohlen). Ohne mod_rewrite funktioniert die App auch; die Adressen enthalten dann `index.php/`.

## Installation per FTP

1. Lege im Kundenbereich deines Webhosters eine leere MySQL-Datenbank an und notiere Server, Name, Benutzer und Passwort.
2. Lade alle Dateien dieses Ordners per FTP hoch, z. B. in das Hauptverzeichnis deiner (Sub-)Domain. **Die versteckten `.htaccess`-Dateien müssen mit hochgeladen werden.** Manche FTP-Programme blenden sie aus.
3. Der Webserver muss in den Ordnern `app/` und `uploads/` schreiben dürfen. Bei den meisten Hostern ist das schon so, sonst Rechte 755 setzen.
4. Öffne im Browser `https://deine-domain.de/install.php` und folge dem Assistenten. Er legt die Tabellen und dein Admin-Konto an.
5. **Lösche danach `install.php` vom Server.** Der Assistent sperrt sich zwar selbst, sobald `app/config.php` existiert, sicherer ist es trotzdem.
6. Melde dich an. Im Admin-Bereich unter *Einstellungen* richtest du den E-Mail-Versand ein und prüfst ihn mit dem Button *Test-E-Mail senden*. Unter *Einladungen* lädst du weitere Personen ein.

Liegt die App in einem Unterordner (z. B. `/wunschliste/`) und die Adressen funktionieren nicht, entferne in der `.htaccess` das `#` vor `RewriteBase` und trage den Ordner ein.

## Sicherheit

- Passwörter werden mit `password_hash` gespeichert. Jedes Formular ist durch ein CSRF-Token geschützt.
- Fehlgeschlagene Anmeldungen, Reset-Anfragen und Reservierungen sind mengenmäßig begrenzt.
- Einladungs-, Reset- und Teilen-Links sind lange Zufallswerte. Reset-Links verfallen nach 2 Stunden.
- `app/` (Code und Zugangsdaten) ist per `.htaccess` gesperrt. Im Ordner `uploads/` wird kein Code ausgeführt, und hochgeladene Dateien werden auf echte Bildformate geprüft.
- Die Link-Abfrage für Shop-Daten erreicht keine internen Adressen (Schutz gegen SSRF).
- Gäste-Seiten sind für Suchmaschinen gesperrt (`noindex`).

Hinweis: Der Besitzer sieht Reservierungen nicht, solange er angemeldet ist. Öffnet er den Link abgemeldet oder in einem anderen Browser, sieht er die Seite wie ein Gast.

## Ordnerstruktur

```
index.php          Einstieg und Router
install.php        Installations-Assistent (nach Installation löschen)
.htaccess          Adressen und Zugriffsschutz
app/               Code, Ansichten, Datenbankschema, config.php (gesperrt)
assets/            CSS, JavaScript, Icon
uploads/           hochgeladene Bilder
```
