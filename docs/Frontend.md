# Meine Projekte

Im Contao-Theme unter Frontend-Module das Modul **Projektaufgaben → Meine Projekte** anlegen und als Modul in einen
Artikel einbinden. Alternativ im Artikel das Inhaltselement **Projektaufgaben → Aufgabenliste** verwenden. Sein
bisheriger Text bleibt als Einleitung sichtbar, auch für Gäste, wenn das Element öffentlich ist. Für eine interne Seite
den Seitenschutz für die gewünschten Mitgliedergruppen einschalten.

## Sichtbarkeit

Projekt und Aufgabe müssen veröffentlicht sein. Zeitfenster für die Veröffentlichung gelten unabhängig vom geplanten
Arbeitszeitraum. Projektleitung und Stellvertretung sehen alle sichtbaren Aufgaben, andere Mitglieder die ihnen direkt
oder über einen Arbeitsschritt zugeordneten Aufgaben. Projekte ohne sichtbare Aufgaben erscheinen nicht.

Die Übersicht zeigt den gewichteten Fortschritt der sichtbaren Aufgaben. Die Stunden und die Berichte beziehen sich
immer auf das angemeldete Mitglied. Das Gantt-Diagramm verwendet die Aufgabentermine. Bei fehlenden Terminen bleibt die
Aufgabenliste verfügbar. Der dunkle Balken zeigt den Fortschritt. Die Darstellung benötigt weder JavaScript noch externe
Diagrammdienste.

## Arbeit dokumentieren

1. Aufgabe aufklappen und den eigenen Arbeitsschritt auswählen.
2. Datum, Stunden (z. B. 1,25), Arbeitsbericht und Fortschritt eingeben. Optional eine Blockade kennzeichnen.
3. Bei manuell geführten Aufgaben kann der Aufgabenverantwortliche den Gesamtfortschritt im selben Formular eintragen.
4. **Arbeit speichern** wählen. Der Eintrag erscheint unter **Meine Buchungen**. Bei 100 Prozent gilt der Schritt als
   erledigt.

Ein Arbeitsschritt mit eigenem Verantwortlichen kann nur von diesem Mitglied bebucht werden. Nicht zugewiesene Schritte
übernimmt der Aufgabenverantwortliche. Gibt es noch keinen Schritt, erzeugt die erste Buchung **Meine Arbeit**. Leitung
und Stellvertretung erhalten durch ihre Rolle allein keine Buchungsrechte. Meilensteine sowie pausierte, abgeschlossene
und abgebrochene Projekte bleiben schreibgeschützt.

Buchungen sind zusätzliche Einträge. Korrekturen erfolgen im Backend. Interne Notizen, Finanzfelder und fremde
Zeitberichte werden im Frontend nicht angezeigt.

## Getrennte Frontend-Module

Unter **Themes → Frontend-Module → Projektaufgaben** stehen zusätzlich zwei eigenständige Typen zur Verfügung. Beide
lassen sich als Inhaltselement „Modul“ in Artikel einbinden. Gäste erhalten einen Anmeldehinweis.

- **Mein Arbeitsvorrat** (`project_worklist`) zeigt eigene bearbeitbare Aufgaben nach Fälligkeit. Erledigte Aufgaben
  stehen am Ende. Die Übersicht zählt offene, überfällige und blockierte Aufgaben. Im aufgeklappten Eintrag lassen sich
  Stunden, Arbeitsbericht und Fortschritt speichern.
- **Projekt-Dashboard** (`project_dashboard`) zeigt den nach Soll-Stunden gewichteten Fortschritt aller veröffentlichten
  Aufgaben eines zugeordneten Projekts. Ohne Schätzungen zählen die Aufgaben gleich. Zeitplan und Details beschränken
  sich auf die für das Mitglied sichtbaren Aufgaben. Dieses Modul verarbeitet keine Buchungen.

Die bisherige kombinierte Ansicht **Meine Projekte** (`project_listing`) bleibt erhalten.

## Aufgabeninhalt ändern

Bei aktiven, direkt zugewiesenen Aufgaben im Arbeitsvorrat oder in „Meine Projekte“ die Aufgabe öffnen und
**Aufgabeninhalt bearbeiten** wählen. Titel und Beschreibung lassen sich ohne Zeitbuchung speichern. Geänderte
Beschreibungen werden als einfacher Text mit Zeilenumbrüchen gespeichert. Eine reine Titeländerung lässt die bestehende
Formatierung der Beschreibung unverändert. Die Zuordnung zu einem einzelnen Arbeitsschritt allein erlaubt keine Änderung
der übergeordneten Aufgabenbeschreibung.

Mit **Arbeit speichern** werden Arbeitsbericht, Zeit und Fortschritt separat erfasst. Änderungen am Aufgabeninhalt vor
einer Zeitbuchung speichern.
