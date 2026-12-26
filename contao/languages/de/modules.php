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

use Diversworld\ContaoProjectmanagerBundle\Controller\FrontendModule\ProjectListingController;

/**
 * Backend modules
 */
$GLOBALS['TL_LANG']['MOD']['project_modules'] = 'Projektmanagement';
$GLOBALS['TL_LANG']['MOD']['project_overview'] = ['Dashboard', 'Dashboard'];
$GLOBALS['TL_LANG']['MOD']['project_collection'] = ['Projekte', 'Projekte'];
$GLOBALS['TL_LANG']['MOD']['project_tasks'] = ['Aufgaben', 'Aufgaben'];
$GLOBALS['TL_LANG']['MOD']['project_milestones'] = ['Meilensteine', 'Meilensteine'];
$GLOBALS['TL_LANG']['MOD']['project_gantt'] = ['Terminplanung und Gantt', 'Terminplanung und Gantt'];
$GLOBALS['TL_LANG']['MOD']['project_times'] = ['Zeiterfassung', 'Zeiterfassung'];
$GLOBALS['TL_LANG']['MOD']['project_resources'] = ['Ressourcen', 'Ressourcen'];

/**
 * Frontend modules
 */
$GLOBALS['TL_LANG']['FMD']['project_modules'] = 'Projektaufgaben';
$GLOBALS['TL_LANG']['FMD'][ProjectListingController::TYPE] = ['Meine Projekte', 'Persönliche Projektübersicht ohne Bearbeitung'];
$GLOBALS['TL_LANG']['FMD']['project_worklist'] = ['Mein Arbeitsvorrat', 'Eigene Aufgaben bearbeiten und Arbeitszeit erfassen'];
$GLOBALS['TL_LANG']['FMD']['project_dashboard'] = ['Projekt-Dashboard', 'Öffentliche Übersicht geplanter, aktiver und optional abgeschlossener Projekte'];

$GLOBALS['TL_LANG']['pm'] = [
    'schedule' => 'Terminplanung',
    'gantt' => 'Gantt',
    'project' => 'Projekt',
    'lead' => 'Leitung',
    'period' => 'Planzeitraum',
    'tasks' => 'Aufgaben',
    'late' => 'überfällig',
    'milestones' => 'Meilensteine',
    'hours' => 'Ist / Soll',
    'over' => 'Budget überschritten',
    'step' => 'Arbeitsschritt',
    'bookings' => 'Buchungen',
    'task' => 'Aufgabe',
    'actual' => 'Ist-Zeitraum',
    'effort' => 'Aufwand',
    'free' => 'übrig',
    'deputy' => 'Stellvertretung',
    'calendar' => 'Arbeitszeit',
    'links' => 'Navigation',
    'days' => ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'],
    'budgetWarning' => 'Budgetverbrauch',
    'blocked' => 'Blockiert',
    'soon' => 'In 7 Tagen fällig',
    'unassigned' => 'Ohne Zuweisung',
    'undated' => 'Ohne Termin',
    'noHours' => 'Ohne Planstunden',
    'published' => 'Veröffentlicht',
    'hidden' => 'Unveröffentlicht',
    'title' => 'Titel',
    'member' => 'Mitarbeiter',
    'state' => 'Status',
    'progress' => 'Fortschritt',
    'steps' => 'Arbeitsschritte',
    'open' => 'Zur Liste',
    'visibility' => 'Sichtbarkeit',
    'priority' => 'Priorität',
    'issue' => 'Hinweis',
    'milestone' => 'Meilenstein',
    'all' => 'Alle',
    'search' => 'Suche',
    'week' => 'Woche ab',
    'filter' => 'Filtern',
    'reset' => 'Zurücksetzen',
    'total' => 'Gesamt',
    'alerts' => 'Kritische und anstehende Termine',
    'resources' => 'Ressourcen',
    'available' => 'Verfügbar',
    'planned' => 'Geplant',
    'load' => 'Auslastung',
    'conflicts' => 'Konflikte',
    'empty' => 'Keine Einträge',
    'exceptions' => 'Projektübergreifend werden nur Konflikte und Überlastungen angezeigt.',
    'scope' => 'Die Kapazität umfasst die gemeinsamen und zusätzlichen Arbeitsfenster aller zugewiesenen Projekte. Undatierte Stunden gelten für den gesamten Plan.',
];
