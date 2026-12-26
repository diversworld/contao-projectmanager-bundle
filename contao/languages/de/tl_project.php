<?php

declare(strict_types=1);

/*
 * This file is part of Project Manager.
 *
 * (c) Diversworld Eckhard Becker 2025 <info@diversworld.eu>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/diversworld/contao-projectmanager-bundle
 */

/**
 * Legends
 */
$GLOBALS['TL_LANG']['tl_project']['title_legend'] = "Basis Einstellungen";
$GLOBALS['TL_LANG']['tl_project']['details_legend'] = "Detailinformationen";
$GLOBALS['TL_LANG']['tl_project']['publish_legend'] = "Veröffentlichen";

/**
* Global operations
*/
$GLOBALS['TL_LANG']['tl_project']['new'] = ["Neu", "Ein neues Element anlegen"];

/**
 * Operations
 */
$GLOBALS['TL_LANG']['tl_project']['edit'] = "Datensatz mit ID: %s bearbeiten";
$GLOBALS['TL_LANG']['tl_project']['copy'] = "Datensatz mit ID: %s kopieren";
$GLOBALS['TL_LANG']['tl_project']['delete'] = "Datensatz mit ID: %s löschen";
$GLOBALS['TL_LANG']['tl_project']['show'] = "Datensatz mit ID: %s ansehen";

/**
 * Fields
 */
$GLOBALS['TL_LANG']['tl_project']['title'] = ["Projektname", "Geben Sie den Titel ein"];
$GLOBALS['TL_LANG']['tl_project']['alias'] = ["Alias", "Bitte geben Sie einen Alias an."];
$GLOBALS['TL_LANG']['tl_project']['startDate'] = ["Projektstart", "Bitte geben Sie das Startdatum des Projekts an."];
$GLOBALS['TL_LANG']['tl_project']['endDate'] = ["Projektende", "Bitte geben Sie an bis wann das Projekt beendet sein soll."];
$GLOBALS['TL_LANG']['tl_project']['description'] = ["Projekteschreibung", "Bitte geben Sie eine Beschreibung für das Projekt an."];
$GLOBALS['TL_LANG']['tl_project']['addNotes'] = ["Bemekungen hinzufügen", "Hier können Sie das Feld Bemerkungen aktivieren."];
$GLOBALS['TL_LANG']['tl_project']['notes'] = ["Bemekungen", "Hier können Sie Bemerkungen zum Projekt angeben."];
$GLOBALS['TL_LANG']['tl_project']['published'] = ["Veröffentlichen", "Geben Sie an, ob das Projekt veröffentlicht werden soll."];
$GLOBALS['TL_LANG']['tl_project']['start'] = ["ab Datum", "Ab wann soll das Projekt veröffentlicht werden."];
$GLOBALS['TL_LANG']['tl_project']['stop'] = ["bis Datum", "Bis wann soll das Projekt veröffentlicht werden."];

/**
 * References
 */
$GLOBALS['TL_LANG']['tl_project']['firstoption'] = "Erste Option";
$GLOBALS['TL_LANG']['tl_project']['secondoption'] = "Zweite Option";

/**
 * Buttons
 */
$GLOBALS['TL_LANG']['tl_project']['ganttButton'] = ['Gantt-Diagramm', 'Das Gantt-Diagramm für das aktuelle Projekt anzeigen.'];


$GLOBALS['TL_LANG']['tl_project']['projectNumber'] = ['Projektnummer', ''];
$GLOBALS['TL_LANG']['tl_project']['leader'] = ['Projektleitung', ''];
$GLOBALS['TL_LANG']['tl_project']['deputy'] = ['Stellvertretung', ''];
$GLOBALS['TL_LANG']['tl_project']['plannedHours'] = ['Geplante Stunden', ''];
$GLOBALS['TL_LANG']['tl_project']['budget'] = ['Projektbudget', ''];
$GLOBALS['TL_LANG']['tl_project']['hourlyRate'] = ['Stundensatz', ''];
$GLOBALS['TL_LANG']['tl_project']['currency'] = ['Währung', ''];
$GLOBALS['TL_LANG']['tl_project']['projectStatus'] = ['Projektstatus', ''];
$GLOBALS['TL_LANG']['tl_project']['management_legend'] = 'Projektmanagement';
$GLOBALS['TL_LANG']['tl_project']['schedule'] = ['Terminplanung', 'Terminplanung für Projekt %s'];

$GLOBALS['TL_LANG']['tl_project']['calendar_legend'] = 'Standardarbeitszeit';

$GLOBALS['TL_LANG']['tl_project']['workDays'] = ['Arbeitstage', ''];

$GLOBALS['TL_LANG']['tl_project']['workStart'] = ['Arbeitsbeginn', 'HH:MM'];

$GLOBALS['TL_LANG']['tl_project']['workEnd'] = ['Arbeitsende', 'HH:MM'];

$GLOBALS['TL_LANG']['tl_project']['dailyHours'] = ['Arbeitsstunden pro Tag', 'Die übrige Zeit im Zeitfenster wird als mittige Pause berücksichtigt.'];

$GLOBALS['TL_LANG']['tl_project']['weekdays'] = array_combine(range(1, 7), ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag']);

$GLOBALS['TL_LANG']['tl_project']['holidayRegion'] = ['Feiertage', 'Deutschland umfasst nur die bundesweiten Feiertage.'];

$GLOBALS['TL_LANG']['tl_project']['extraDaysOff'] = ['Weitere freie Tage', 'Örtliche Feiertage oder Betriebsferien je Zeile, z. B. 08.08.2027 oder 24.12.2027-31.12.2027.'];
