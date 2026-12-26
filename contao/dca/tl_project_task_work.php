<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Diversworld\ContaoProjectmanagerBundle\ActualDates;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation;

$GLOBALS['TL_DCA']['tl_project_task_work'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_project_task',
        'ctable' => ['tl_project_time', 'tl_content'],
        'enableVersioning' => true,
        'onsubmit_callback' => [[ActualDates::class, 'saved']],
        'ondelete_callback' => [[ActualDates::class, 'deleted']],
        'sql' => [
            'keys' => ['id' => 'primary', 'pid,sorting' => 'index'],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['sorting'],
            'headerFields' => ['title'],
            'header_callback' => [ProjectNavigation::class, 'header'],
        ],
        'label' => [
            'fields' => ['title'],
            'format' => '%s',
            'label_callback' => [Planning::class, 'recordLabel'],
        ],
        'operations' => [
            'new' => ['primary' => true],
            'edit',
            'cut',
            'delete',
            'show',
            'times' => [
                'label' => ['Zeitbuchungen', 'Zeitbuchungen'],
                'href' => 'table=tl_project_time',
                'icon' => 'member.svg',
                'primary' => true,
            ],
            'contents' => [
                'label' => ['Inhaltselemente', 'Inhaltselemente'],
                'href' => 'table=tl_content&ptable=tl_project_task_work',
                'icon' => 'articles.svg',
                'primary' => true,
            ],
            'copy',
        ],
    ],
    'palettes' => [
        'default' => '{title_legend},title,member,status,priority,startDate,endDate,plannedHours,progress,actualStart,actualEnd,workReports;'
            . '{details_legend},description,instructions,result,attachments,notes',
    ],
    'fields' => [
        'id' => ['sql' => 'int unsigned NOT NULL auto_increment'],
        'pid' => ['sql' => 'int unsigned NOT NULL default 0'],
        'sorting' => ['sql' => 'int unsigned NOT NULL default 0'],
        'tstamp' => ['sql' => 'int unsigned NOT NULL default 0'],
        'title' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'member' => Planning::member(),
        'status' => Planning::choice(['Offen', 'In Bearbeitung', 'Erledigt', 'Blockiert'], doNotCopy: true),
        'priority' => Planning::choice(['Normal', 'Hoch', 'Niedrig']),
        'startDate' => [
            'inputType' => 'text',
            'eval' => ['datepicker' => true, 'rgxp' => 'datim', 'tl_class' => 'w50 wizard'],
            'sql' => "varchar(10) NOT NULL default ''",
        ],
        'endDate' => [
            'inputType' => 'text',
            'eval' => ['datepicker' => true, 'rgxp' => 'datim', 'tl_class' => 'w50 wizard'],
            'sql' => "varchar(10) NOT NULL default ''",
            'save_callback' => [[Planning::class, 'endDate']],
        ],
        'plannedHours' => Planning::amount(),
        'progress' => [
            'inputType' => 'text',
            'eval' => ['doNotCopy' => true, 'rgxp' => 'digit', 'minval' => 0, 'maxval' => 100, 'tl_class' => 'w50'],
            'sql' => 'smallint unsigned NOT NULL default 0',
        ],
        'actualStart' => Planning::actualDateField('Ist-Beginn'),
        'actualEnd' => Planning::actualDateField('Ist-Ende'),
        'workReports' => Planning::reportsField(),
        'description' => [
            'inputType' => 'textarea',
            'exclude' => true,
            'eval' => ['rte' => 'tinyMCE', 'tl_class' => 'clr'],
            'sql' => 'text NULL',
        ],
        'instructions' => [
            'inputType' => 'textarea',
            'exclude' => true,
            'eval' => ['rte' => 'tinyMCE', 'tl_class' => 'clr'],
            'sql' => 'text NULL',
        ],
        'result' => [
            'inputType' => 'textarea',
            'exclude' => true,
            'eval' => ['doNotCopy' => true, 'rte' => 'tinyMCE', 'tl_class' => 'clr'],
            'sql' => 'text NULL',
        ],
        'attachments' => [
            'inputType' => 'fileTree',
            'exclude' => true,
            'eval' => ['doNotCopy' => true, 'multiple' => true, 'filesOnly' => true, 'fieldType' => 'checkbox'],
            'sql' => 'blob NULL',
        ],
        'notes' => [
            'inputType' => 'textarea',
            'exclude' => true,
            'eval' => ['doNotCopy' => true, 'rte' => 'tinyMCE', 'tl_class' => 'clr'],
            'sql' => 'text NULL',
        ],
    ],
];
