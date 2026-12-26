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
$GLOBALS['TL_LANG']['tl_project']['title_legend'] = "Basic Settings";
$GLOBALS['TL_LANG']['tl_project']['details_legend'] = "Detailed Information";
$GLOBALS['TL_LANG']['tl_project']['publish_legend'] = "Publish";

/**
* Global operations
*/
$GLOBALS['TL_LANG']['tl_project']['new'] = ["New", "Create a new element"];

/**
 * Operations
 */
$GLOBALS['TL_LANG']['tl_project']['edit'] = "Edit record with ID: %s";
$GLOBALS['TL_LANG']['tl_project']['copy'] = "Copy record with ID: %s";
$GLOBALS['TL_LANG']['tl_project']['delete'] = "Delete record with ID: %s";
$GLOBALS['TL_LANG']['tl_project']['show'] = "Show record with ID: %s";

/**
 * Fields
 */
$GLOBALS['TL_LANG']['tl_project']['title'] = ["Project name", "Please enter the project title"];
$GLOBALS['TL_LANG']['tl_project']['alias'] = ["Alias", "Please enter an alias."];
$GLOBALS['TL_LANG']['tl_project']['startDate'] = ["Project start", "Please enter the project start date."];
$GLOBALS['TL_LANG']['tl_project']['endDate'] = ["Project end", "Please enter when the project should end."];
$GLOBALS['TL_LANG']['tl_project']['description'] = ["Project description", "Please enter a description for the project."];
$GLOBALS['TL_LANG']['tl_project']['addNotes'] = ["Add notes", "Here you can enable the notes field."];
$GLOBALS['TL_LANG']['tl_project']['notes'] = ["Notes", "Here you can enter notes about the project."];
$GLOBALS['TL_LANG']['tl_project']['published'] = ["Publish", "Specify whether the project should be published."];
$GLOBALS['TL_LANG']['tl_project']['start'] = ["Start date", "From when should the project be published."];
$GLOBALS['TL_LANG']['tl_project']['stop'] = ["End date", "Until when should the project be published."];

/**
 * References
 */
$GLOBALS['TL_LANG']['tl_project']['firstoption'] = "First option";
$GLOBALS['TL_LANG']['tl_project']['secondoption'] = "Second option";

/**
 * Buttons
 */
$GLOBALS['TL_LANG']['tl_project']['ganttButton'] = ['Gantt-Diagramm', 'Das Gantt-Diagramm für das aktuelle Projekt anzeigen.'];
$GLOBALS['TL_LANG']['tl_project']['schedule'] = ['Schedule', 'Schedule project %s'];

$GLOBALS['TL_LANG']['tl_project']['calendar_legend'] = 'Standard working hours';

$GLOBALS['TL_LANG']['tl_project']['workDays'] = ['Working days', ''];

$GLOBALS['TL_LANG']['tl_project']['workStart'] = ['Start of work', 'HH:MM'];

$GLOBALS['TL_LANG']['tl_project']['workEnd'] = ['End of work', 'HH:MM'];

$GLOBALS['TL_LANG']['tl_project']['dailyHours'] = ['Hours per day', 'Unused time is a break in the middle of the day.'];

$GLOBALS['TL_LANG']['tl_project']['weekdays'] = array_combine(range(1, 7), ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']);

$GLOBALS['TL_LANG']['tl_project']['holidayRegion'] = ['Holidays', 'Germany covers nationwide holidays only.'];

$GLOBALS['TL_LANG']['tl_project']['extraDaysOff'] = ['Additional days off', 'One date or range per line, e.g. 24.12.2027-31.12.2027.'];
