# Projekte in Contao 5.6

Nach der Installation den Contao-Cache erneuern und die Datenbankmigration ausführen. Die Zeitbuchungen und
Arbeitsschritte haben eigene Tabellen.

## Erfassung

1. Unter **Projektaufgaben** ein Projekt anlegen. Leitung und Stellvertretung kommen aus den Mitgliedern. Budget und
   Stundensatz verwenden dieselbe Währung. Dezimalbeträge ohne Tausendertrennzeichen eingeben.
2. In der Projektzeile **Aufgaben** oder **Meilensteine** wählen. Ein Meilenstein kann mehrere Aufgaben desselben
   Projekts zusammenfassen.
3. Bei der Aufgabe **Arbeitsschritte** öffnen. Über die weiteren Schaltflächen lassen sich Abhängigkeiten und
   Inhaltselemente pflegen.
4. Im Arbeitsschritt die Soll-Stunden, Termine und Arbeitsinformationen erfassen. Weitere Inhalte und Zeitbuchungen
   werden über die Aktionen in der Zeile angelegt.
5. Pro Zeitbuchung ein Mitglied, Datum und Stunden in Dezimalschreibweise erfassen. 1,5 Stunden entsprechen 90 Minuten.

## Auswertung

Unter **Dashboard und Gantt** ein Projekt wählen. Die Aufgaben lassen sich in der Übersicht aufklappen. Im Diagramm
erscheinen Einträge mit Beginn. Die Checkbox blendet alle datierten Arbeitsschritte ein oder aus.

Der Schalter für den automatischen Fortschritt gilt je Aufgabe. Die Aufgabenliste und das Dashboard berechnen den Wert
beim Anzeigen. Ohne Schritte bleibt der manuell erfasste Wert erhalten. Erledigte Schritte zählen mit 100 Prozent. Wenn
mindestens eine Schätzung vorhanden ist, zählen nur Einträge mit Soll-Stunden. Ohne Schätzungen zählen alle gleich. Die
Projektübersicht gewichtet Aufgaben nach den summierten Soll-Stunden ihrer Schritte. Das Planstundenfeld des Projekts
ist ein unabhängiger Vergleichswert.

Alle Buchungen werden mit dem aktuellen Projektstundensatz bewertet. Eine Änderung wirkt auch auf ältere Buchungen. Bei
Budget null wird kein Verbrauchsprozentsatz angezeigt.

## Backend-Rechte

Die Module für Bearbeitung und Übersicht können getrennt freigegeben werden. Für die Kostenübersicht sind die Feldrechte
für Budget und Stundensatz gemeinsam erforderlich. Die Textfelder und Anhänge der Arbeitsschritte sowie Buchungsnotizen
sind gesondert freizugeben. Die Zuordnung als Projektleitung erteilt keine Backend-Rechte. Eine projektspezifische
Zugriffsbeschränkung ist nicht enthalten.

## Rechentests

Im Bundle-Verzeichnis mit `php tests/report.php` ausführen.
