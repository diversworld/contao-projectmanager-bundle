# Frontend-Module

Unter **Themes → Frontend-Module → Projektaufgaben** das gewünschte Modul anlegen. Auf der Seite wird es als
Inhaltselement „Modul“ eingebunden.

## Projekt-Dashboard

Das Dashboard ist ohne Anmeldung zugänglich. Über **Modul schützen** und die Mitgliedergruppen lässt sich der Zugang im
Backend beschränken. Der Seitenschutz gilt zusätzlich.

Berücksichtigt werden veröffentlichte Projekte im aktuellen Veröffentlichungszeitraum mit Status **Planung** oder **Aktiv**. Das geplante
Ende schließt überfällige Projekte nicht aus. Mit **Abgeschlossene Projekte anzeigen** wird ein separater aufklappbarer
Bereich für den Status **Abgeschlossen** ergänzt. Der Kopf zählt beide offenen Projektstatus getrennt und fasst ihre Aufgaben zusammen. Überfällige Aufgaben werden nur für aktive Projekte gezählt.

Öffentlich sind Projektname, Status, Planzeitraum, Fortschritt und Aufgabenzahlen. Die Berechnung verwendet die
veröffentlichten Aufgaben im gültigen Zeitraum und gewichtet sie nach den geplanten Stunden ihrer Schritte. Fehlen alle
Schätzungen, zählen alle Aufgaben gleich. Bei Projekten ohne veröffentlichte Aufgaben zeigt das Modul einen Hinweis.
Aufgabeninhalte, Namen der Mitglieder, Arbeitsberichte, Buchungen und Budgetdaten bleiben intern.

## Meine Projekte

Diese schreibgeschützte Übersicht erfordert eine Anmeldung. Sie zeigt Projekte, bei denen das Mitglied als
Projektleitung oder Stellvertretung eingetragen ist oder eine veröffentlichte Aufgabe oder einen zugehörigen
Arbeitsschritt betreut. Sie zeigt Projektlaufzeit, Status und Gesamtfortschritt. Auch das bisherige Inhaltselement
„Aufgabenliste“ verwendet die persönliche Übersicht.

## Mein Arbeitsvorrat

Hier bearbeiten angemeldete Mitglieder ihre eigenen offenen Aufgaben und Arbeitsschritte. Projektleitung und
Stellvertretung allein berechtigen nicht zur Bearbeitung. Abgeschlossene, pausierte und abgebrochene Projekte sowie
Meilensteine sind ausgeschlossen.

- **Aufgabeninhalt bearbeiten** steht direkt zugewiesenen Aufgabenverantwortlichen zur Verfügung. Titel und Beschreibung
  werden unabhängig von der Arbeitszeit gespeichert. Eine geänderte Beschreibung wird als einfacher Text mit
  Zeilenumbrüchen gespeichert.
- **Arbeit speichern** erfasst Datum, Stunden, Arbeitsbericht, Fortschritt und gegebenenfalls eine Blockade. 1,5 Stunden
  entsprechen 90 Minuten. Bei manueller Fortschrittspflege kann die verantwortliche Person auch den Aufgabenfortschritt
  ändern.
- Ein eigener Schritt kann nur durch die zugeordnete Person bebucht werden. Ohne Zuordnung ist der
  Aufgabenverantwortliche zuständig. Fehlen Arbeitsschritte, entsteht bei der ersten Buchung „Meine Arbeit“.
- Nach Abschluss entfällt der Eintrag im Arbeitsvorrat. Die Buchungen bleiben im Backend erhalten.
