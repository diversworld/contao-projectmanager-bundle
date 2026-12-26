<?php

use Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning;

$booking = Planning::child('tl_project_task_work', '{title_legend},member,workDate,hours,notes');
$booking['list']['label'] = ['fields' => ['workDate', 'hours'], 'format' => '%s · %s h'];
$booking['fields']['member']['eval']['mandatory'] = true;
$booking['fields'] += [
    'workDate' => ['inputType' => 'text', 'default' => time(), 'eval' => ['mandatory' => true, 'rgxp' => 'date', 'datepicker' => true, 'tl_class' => 'w50 wizard'], 'sql' => 'int unsigned NOT NULL default 0'],
    'hours' => Planning::amount(),
    'notes' => ['inputType' => 'textarea', 'exclude' => true, 'sql' => 'text NULL'],
];
$GLOBALS['TL_DCA']['tl_project_time'] = $booking;
$GLOBALS['TL_DCA']['tl_project_time']['config']['onsubmit_callback'][] = [\Diversworld\ContaoProjectmanagerBundle\ActualDates::class, 'saved'];
$GLOBALS['TL_DCA']['tl_project_time']['config']['ondelete_callback'][] = [\Diversworld\ContaoProjectmanagerBundle\ActualDates::class, 'deleted'];

$GLOBALS['TL_DCA']['tl_project_time']['list']['sorting']['header_callback'] = [\Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation::class, 'header'];
$GLOBALS['TL_DCA']['tl_project_time']['config']['doNotCopyRecords'] = true;
$GLOBALS['TL_DCA']['tl_project_time']['config']['notCopyable'] = true;

$GLOBALS['TL_DCA']['tl_project_time']['list']['operations']['new'] = ['primary' => true];
