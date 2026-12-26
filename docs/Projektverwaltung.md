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
  laufen. Nachfolger können am selben Arbeitstag beginnen. Meilensteine verbrauchen keine Arbeitszeit.

Unter **Standardarbeitszeit** im Projekt die Wochentage, Beginn und Ende (HH:MM) sowie die täglichen Nettoarbeitsstunden
festlegen. Vorgabe ist Montag bis Freitag von 08:00 bis 17:00 Uhr mit acht Stunden. Die Differenz liegt als Pause in der
Tagesmitte. Unter **Feiertage** gilt Deutschland für bundesweite Feiertage. Ein Bundesland ergänzt die landesweiten
Feiertage nach heutiger Rechtslage. Örtliche Ausnahmen wie das Augsburger Friedensfest sowie Betriebsferien unter
**Weitere freie Tage** eintragen. Je Zeile ist ein Datum oder Zeitraum möglich, etwa 24.12.2027-31.12.2027.

Unter **Mitglieder → Projektplanung – Arbeitszeiten und Urlaub** die Arbeitszeiten je Wochentag eintragen,
etwa 08:00-12:00, 13:00-16:00. Sobald ein Tag ausgefüllt ist, ersetzt diese Woche die Projektarbeitszeiten.
Leere Tage sind dann frei. Urlaub gilt einschließlich beider Grenztage und verwendet dasselbe Format wie freie Tage.
Er gilt auch für Mitglieder ohne eigene Wochenzeiten. Die Felder lassen sich über die Backend-Berechtigungen freigeben.

Bei der Neuberechnung werden Schritte mit Planstunden in ihrer Reihenfolge eingeplant. Die Zuweisung am Schritt
hat Vorrang vor der Aufgabe. Reststunden erhält die zuständige Person der Aufgabe. Übersteigt die Summe der
Schritte den Aufwand der Aufgabe, muss dieser korrigiert oder auf 0 gesetzt werden. Innerhalb einer Berechnung werden
Zeiten desselben Mitglieds nur einmal vergeben. Die Neuberechnung reserviert auch datierte Arbeit desselben Mitglieds
aus anderen Projekten in Planung oder aktivem Betrieb. Das reine Verschieben hält die Abstände unverändert und prüft
keine Ressourcen.

**Geplante Stunden** an der Aufgabe haben Vorrang. Bei 0 zählt die Summe der geplanten Stunden der Arbeitsschritte.
Fehlt auch diese, plant das System einen Arbeitstag ein. Es rundet auf Minuten. Eine Aufgabe mit zehn Stunden ab Freitag
um 08:00 Uhr endet mit den Vorgaben am Montag um 10:00 Uhr.

Die Vorschau zeigt bisherige und neue Termine. Erst beim Übernehmen werden die Plandaten gespeichert. Datierte
Arbeitsschritte ohne Stunden verschieben sich mit der Aufgabe. Ist-Termine, Buchungen, Status und Veröffentlichung bleiben erhalten.

## Backend-Navigation

Unter **Projektmanagement** sind sieben Module einzeln über die Contao-Benutzergruppen freigebbar. Die Übersichten
zeigen projektübergreifende Daten. Für die Bearbeitung ist zusätzlich der Zugang zu **Projekte**
erforderlich. Finanzwerte setzen die Rechte an Budget und Stundensatz voraus.

- **Dashboard** zählt Projekte nach Status, zeigt Aufwand, Fortschritt, Warnungen ab 80 % Budgetverbrauch, überfällige,
  blockierte und in den nächsten sieben Tagen fällige Einträge. Die Ressourcenwarnungen gelten projektübergreifend für
  die ausgewählte Woche.
- **Projekte** enthält die Bearbeitungslisten. Die Projektlinks führen direkt in die zugehörigen Bereiche. Contao bietet
  in den Kindlisten abhängig von den Rechten das Einfügen oben oder nach einem Eintrag an. Die Reihenfolge der Aufgaben
  und Meilensteine ändert keine Abhängigkeiten. Beim Kopieren entfallen Buchungen, Ergebnisse, Ist-Termine und
  Abhängigkeitsverweise. Beziehungen nach dem Kopieren neu anlegen.
- **Aufgaben** und **Meilensteine** zeigen Einträge nach Termin. Die Filter lassen sich mit der Suche kombinieren.
- **Terminplanung und Gantt** öffnet das Diagramm nach Projektauswahl. Rot kennzeichnet die längste Kette nach
  Planstunden einschließlich gleich langer Alternativen. Die Berechnung dieser Kennzeichnung verwendet keine
  Ressourcenwartezeiten. Die Terminplanung selbst ist über die Projektlinks erreichbar.
- **Zeiterfassung** summiert die gefilterten Buchungen. Der Titel öffnet die Buchung.
- **Ressourcen** zeigt zugewiesene Mitglieder für die ausgewählte Woche. Jeder verfügbare Zeitraum zählt pro Person nur
  einmal, auch wenn mehrere Projekte dieselben Arbeitszeiten vorsehen. Bei abweichenden Kalendern zählt die Vereinigung
  der verfügbaren Zeiten. Zeitgleich belegte Minuten lösen auch unter 100 % eine Warnung aus.

Die Belegung wird aus gespeicherten Terminen und Planstunden rekonstruiert. Ab dem Start werden die ersten freien
Arbeitsminuten des jeweiligen Kalenders verwendet. Bei ausschließlich gesetztem Endtermin wird rückwärts gerechnet. Ohne
Termin bleiben die Stunden unverteilt. Die Auswertung verwendet keine Ist-Buchungen als zusätzliche Belegung.
