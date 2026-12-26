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
$GLOBALS['TL_LANG']['MOD']['project_modules'] = 'Project management';
$GLOBALS['TL_LANG']['MOD']['project_overview'] = ['Dashboard', 'Dashboard'];
$GLOBALS['TL_LANG']['MOD']['project_collection'] = ['Projects', 'Projects'];
$GLOBALS['TL_LANG']['MOD']['project_tasks'] = ['Tasks', 'Tasks'];
$GLOBALS['TL_LANG']['MOD']['project_milestones'] = ['Milestones', 'Milestones'];
$GLOBALS['TL_LANG']['MOD']['project_gantt'] = ['Scheduling and Gantt', 'Scheduling and Gantt'];
$GLOBALS['TL_LANG']['MOD']['project_times'] = ['Time tracking', 'Time tracking'];
$GLOBALS['TL_LANG']['MOD']['project_resources'] = ['Resources', 'Resources'];

/**
 * Frontend modules
 */
$GLOBALS['TL_LANG']['FMD']['project_modules'] = 'Projektaufgaben';
$GLOBALS['TL_LANG']['FMD'][ProjectListingController::TYPE] = ['My projects', 'Personal project summary'];
$GLOBALS['TL_LANG']['FMD']['project_worklist'] = ['My work queue', 'Update assigned tasks and record time'];
$GLOBALS['TL_LANG']['FMD']['project_dashboard'] = ['Project dashboard', 'View project progress and schedule'];

$GLOBALS['TL_LANG']['pm'] = [
    'schedule' => 'Schedule',
    'gantt' => 'Gantt',
    'project' => 'Project',
    'lead' => 'Manager',
    'period' => 'Planned dates',
    'tasks' => 'Tasks',
    'late' => 'overdue',
    'milestones' => 'Milestones',
    'hours' => 'Actual / planned',
    'over' => 'Over budget',
    'step' => 'Step',
    'bookings' => 'Bookings',
    'task' => 'Task',
    'actual' => 'Actual dates',
    'effort' => 'Effort',
    'free' => 'remaining',
    'deputy' => 'Deputy',
    'calendar' => 'Working hours',
    'links' => 'Navigation',
    'days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    'budgetWarning' => 'Budget used',
    'blocked' => 'Blocked',
    'soon' => 'Due within 7 days',
    'unassigned' => 'Unassigned',
    'undated' => 'Undated',
    'noHours' => 'Missing effort',
    'published' => 'Published',
    'hidden' => 'Unpublished',
    'title' => 'Title',
    'member' => 'Member',
    'state' => 'Status',
    'progress' => 'Progress',
    'steps' => 'Steps',
    'open' => 'Open list',
    'visibility' => 'Visibility',
    'priority' => 'Priority',
    'issue' => 'Issue',
    'milestone' => 'Milestone',
    'all' => 'All',
    'search' => 'Search',
    'week' => 'Week starting',
    'filter' => 'Filter',
    'reset' => 'Reset',
    'total' => 'Total',
    'alerts' => 'Critical and upcoming dates',
    'resources' => 'Resources',
    'available' => 'Available',
    'planned' => 'Planned',
    'load' => 'Utilization',
    'conflicts' => 'Conflicts',
    'empty' => 'No entries',
    'exceptions' => 'Only conflicts and overloads across projects are shown.',
    'scope' => 'Capacity includes the union of working windows across assigned projects. Undated hours cover the full plan.',
];
