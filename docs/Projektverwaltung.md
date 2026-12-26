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

## Termine und Arbeitsberichte

Das Frontend zeigt für jeden Arbeitsschritt die geplanten Start- und Endtermine mit Uhrzeit. Die tatsächlichen Termine
sind Kalendertage. Die erste Zeitbuchung startet den Schritt und die Aufgabe. Bei rückdatierten Buchungen zählt der
früheste Arbeitstag. Bei 100 Prozent Fortschritt gilt der letzte gebuchte Arbeitstag als Ist-Ende. Bei erneuter
Bearbeitung unter 100 Prozent wird das Ende wieder geöffnet. Bei manueller Fortschrittspflege können Aufgabe und Schritt
unterschiedlich weit fortgeschritten sein. Änderungen an Titel oder Beschreibung allein zählen nicht als Arbeitstag.

In der Backend-Bearbeitung einer Aufgabe oder eines Schritts stehen unter **Arbeitsberichte** die Buchungen mit Datum,
Mitglied, Stunden und Text. Die neueste Buchung erscheint zuerst. Dafür ist die Feldberechtigung für
`tl_project_time::notes` erforderlich. Das redaktionelle Feld **Ergebnis** bleibt unabhängig. Korrekturen sind in den
Zeitbuchungen des Schritts möglich und werden in beiden Berichtsansichten berücksichtigt.

Nach dem Einspielen des Bundles die Contao-Datenbankmigration ausführen. Für vorhandene Buchungen kann
`ActualDates::refresh($connection, $taskId)` die Ist-Termine je Aufgabe nachberechnen.

## Terminplanung

In der Projektliste **Terminplanung** öffnen, vorwärts ab Startdatum oder rückwärts ab Enddatum wählen und den
gewünschten Stichtag eintragen.

- Beim Verschieben bleiben die Abstände zwischen vorhandenen Terminen erhalten.
- Bei der Neuberechnung bestimmen die eingetragenen Abhängigkeiten die Reihenfolge. Unabhängige Aufgaben können parallel
  laufen. Nachfolger beginnen am nächsten Kalendertag. Wochenenden und Feiertage zählen mit. Für Aufgaben ohne Termine
  ist ein Tag vorgesehen.

Die Vorschau zeigt bisherige und neue Termine. Erst beim Übernehmen werden die Plandaten gespeichert. Datierte
Arbeitsschritte verschieben sich mit der Aufgabe. Ist-Termine, Buchungen, Status und Veröffentlichung bleiben erhalten.
