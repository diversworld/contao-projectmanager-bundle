<?php

use Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning;

$work = Planning::child('tl_project_task', '{title_legend},title,member,status,priority,startDate,endDate,plannedHours,progress,actualStart,actualEnd,workReports;{details_legend},description,instructions,result,attachments,notes');
$work['list']['label'] = ['fields' => ['title'], 'format' => '%s'];
$work['config']['ctable'] = ['tl_project_time', 'tl_content'];
$work['list']['operations'] += [
    'times' => ['label' => ['Zeitbuchungen', 'Zeitbuchungen'], 'href' => 'table=tl_project_time', 'icon' => 'member.svg'],
    'contents' => ['label' => ['Inhaltselemente', 'Inhaltselemente'], 'href' => 'table=tl_content&ptable=tl_project_task_work', 'icon' => 'articles.svg'],
];
$dateField = ['inputType' => 'text', 'eval' => ['datepicker' => true, 'rgxp' => 'datim', 'tl_class' => 'w50 wizard'], 'sql' => "varchar(10) NOT NULL default ''"];
$work['fields'] += [
    'title' => ['inputType' => 'text', 'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'], 'sql' => "varchar(255) NOT NULL default ''"],
    'status' => Planning::choice(['Offen', 'In Bearbeitung', 'Erledigt', 'Blockiert']),
    'priority' => Planning::choice(['Normal', 'Hoch', 'Niedrig']),
    'plannedHours' => Planning::amount(),
    'progress' => ['inputType' => 'text', 'eval' => ['rgxp' => 'digit', 'minval' => 0, 'maxval' => 100, 'tl_class' => 'w50'], 'sql' => 'smallint unsigned NOT NULL default 0'],
    'startDate' => $dateField,
    'endDate' => $dateField + ['save_callback' => [[Planning::class, 'endDate']]],
    'attachments' => ['inputType' => 'fileTree', 'exclude' => true, 'eval' => ['multiple' => true, 'filesOnly' => true, 'fieldType' => 'checkbox'], 'sql' => 'blob NULL'],
];
foreach (['description', 'instructions', 'result', 'notes'] as $key) {
    $work['fields'][$key] = ['inputType' => 'textarea', 'exclude' => true, 'eval' => ['rte' => 'tinyMCE', 'tl_class' => 'clr'], 'sql' => 'text NULL'];
}
$GLOBALS['TL_DCA']['tl_project_task_work'] = $work;

\Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning::addTracking($GLOBALS['TL_DCA']['tl_project_task_work']);
$GLOBALS['TL_DCA']['tl_project_task_work']['config']['onsubmit_callback'][] = [\Diversworld\ContaoProjectmanagerBundle\ActualDates::class, 'saved'];
$GLOBALS['TL_DCA']['tl_project_task_work']['config']['ondelete_callback'][] = [\Diversworld\ContaoProjectmanagerBundle\ActualDates::class, 'deleted'];

$GLOBALS['TL_DCA']['tl_project_task_work']['list']['sorting']['header_callback'] = [\Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation::class, 'header'];
foreach (['times', 'contents'] as $pmAction) {
    $GLOBALS['TL_DCA']['tl_project_task_work']['list']['operations'][$pmAction]['primary'] = true;
}
foreach (['status', 'progress', 'result', 'notes', 'attachments'] as $pmField) {
    $GLOBALS['TL_DCA']['tl_project_task_work']['fields'][$pmField]['eval']['doNotCopy'] = true;
}
$GLOBALS['TL_DCA']['tl_project_task_work']['list']['operations'][] = 'copy';

$GLOBALS['TL_DCA']['tl_project_task_work']['list']['operations']['new'] = ['primary' => true];
