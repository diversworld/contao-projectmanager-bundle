<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Diversworld\ContaoProjectmanagerBundle\ActualDates;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\Dependencies;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectAlias;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation;
use Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer\MemberOptionsListener;
use Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer\PredecessorOptionsCallback;
use Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer\SuccessorOptionsCallback;

/**
 * Table tl_project_task
 */
$GLOBALS['TL_DCA']['tl_project_task'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_project',
        'ctable' => ['tl_project_task_dependency', 'tl_project_task_work', 'tl_content'],
        'enableVersioning' => true,
        'onsubmit_callback' => [
            [Dependencies::class, 'saveDependencies'],
            [ActualDates::class, 'saved'],
        ],
        'sql' => [
            'keys' => [
                'id' => 'primary'
            ]
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['sorting'],
            'flag' => DataContainer::SORT_ASC,
            'panelLayout' => 'filter;search,limit',
            'headerFields' => ['title', 'startDate', 'endDate'],
            'header_callback' => [ProjectNavigation::class, 'header'],
        ],
        'label' => [
            'fields' => ['title'],
            'format' => '%s',
            'label_callback' => [Planning::class, 'recordLabel'],
        ],
        'global_operations' => [
            'all' => [
                'href' => 'act=select',
                'class' => 'header_edit_all',
                'attributes' => 'onclick="Backend.getScrollOffset()" accesskey="e"'
            ]
        ],
        'operations' => [
            'new' => ['primary' => true],
            'edit',
            'tl_project_task_work' => [
                'label' => ['Arbeitsschritte', 'Arbeitsschritte'],
                'href' => 'table=tl_project_task_work',
                'icon' => 'children.svg',
                'primary' => true,
            ],
            'tl_content' => [
                'label' => ['Inhaltselemente', 'Inhaltselemente'],
                'href' => 'table=tl_content&ptable=tl_project_task',
                'icon' => 'articles.svg',
                'primary' => true,
            ],
            'tl_project_task_dependency' => [
                'label' => ['Abhängigkeiten', 'Abhängigkeiten'],
                'href' => 'table=tl_project_task_dependency',
                'icon' => 'redirect.svg',
                'primary' => true,
            ],
            'copy',
            'delete',
            'cut',
            'show',
            'toggle' => ['primary' => true]
        ]
    ],
    'palettes' => [
        '__selector__' => ['addNotes'],
        'default' => '{title_legend},title,alias,priority,status,progress,autoProgress,assigned_to;'
            . '{task_legend},predecessor,successor,milestone;'
            . '{date_legend},plannedHours,startDate,endDate,actualStart,actualEnd,workReports;'
            . '{details_legend},description,addNotes;'
            . '{publish_legend},published,start,stop',
    ],
    'subpalettes' => [
        'addNotes' => 'notes',
    ],
    'fields' => [
        'id' => [
            'sql' => "int unsigned NOT NULL auto_increment",
        ],
        'pid' => [
            'foreignKey' => 'tl_project.title',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'tstamp' => [
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'sorting' => [
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'title' => [
            'label' => &$GLOBALS['TL_LANG']['tl_project_task']['title'],
            'inputType' => 'text',
            'search' => true,
            'sorting' => true,
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'alias' => [
            'search' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'alias', 'doNotCopy' => true, 'unique' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'save_callback' => [
                [ProjectAlias::class, 'generateAlias']
            ],
            'sql' => "varchar(255) NOT NULL default ''"
        ],
        'priority' => [
            'label' => &$GLOBALS['TL_LANG']['tl_project_task']['priority'],
            'inputType' => 'select',
            'default' => '3',
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'options' => &$GLOBALS['TL_LANG']['tl_project_task']['taskPriority'],
            'reference' => &$GLOBALS['TL_LANG']['tl_project_task']['taskPriority'],
            'eval' => ['includeBlankOption' => false, 'tl_class' => 'w50'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'status' => [
            'inputType' => 'select',
            'exclude' => true,
            'default' => '1',
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'reference' => &$GLOBALS['TL_LANG']['tl_project_task']['taskStatus'],
            'options' => &$GLOBALS['TL_LANG']['tl_project_task']['taskStatus'],
            'eval' => ['doNotCopy' => true, 'includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'progress' => [
            'label' => &$GLOBALS['TL_LANG']['tl_project_task']['progress'],
            'inputType' => 'text',
            'filter' => true,
            'eval' => ['doNotCopy' => true, 'rgxp' => 'digit', 'maxlength' => 3, 'minval' => 0, 'maxval' => 100, 'tl_class' => 'w50'],
            'sql' => "smallint(3) unsigned NOT NULL default 0",
        ],
        'autoProgress' => ['inputType' => 'checkbox', 'sql' => "char(1) NOT NULL default ''"],
        'assigned_to' => [
            'inputType' => 'select',
            'exclude' => true,
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'options_callback' => [MemberOptionsListener::class, '__invoke'],
            'foreignKey' => 'tl_member.id',
            'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql' => "int unsigned NOT NULL default 0",
            'relation' => ['type' => 'hasOne', 'load' => 'lazy']
        ],
        'predecessor' => [
            'inputType' => 'select',
            'options_callback' => [PredecessorOptionsCallback::class, '__invoke'],
            'eval' => ['doNotCopy' => true, 'includeBlankOption' => true, 'multiple' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => "text default NULL",
        ],
        'successor' => [
            'inputType' => 'select',
            'options_callback' => [SuccessorOptionsCallback::class, '__invoke'],
            'eval' => ['doNotCopy' => true, 'includeBlankOption' => true, 'multiple' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => "text default NULL",
        ],
        'milestone' => [
            'inputType' => 'checkbox',
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'sql' => "char(1) NOT NULL default ''",
        ],
        'plannedHours' => Planning::amount(),
        'startDate' => [
            'label' => &$GLOBALS['TL_LANG']['tl_project_task']['startDate'],
            'inputType' => 'text',
            'search' => true,
            'filter' => true,
            'sorting' => true,

            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(10) NOT NULL default ''"
        ],
        'endDate' => [
            'label' => &$GLOBALS['TL_LANG']['tl_project_task']['endDate'],
            'inputType' => 'text',
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(10) NOT NULL default ''"
        ],
        'actualStart' => Planning::actualDateField('Ist-Beginn'),
        'actualEnd' => Planning::actualDateField('Ist-Ende'),
        'workReports' => Planning::reportsField(),
        'description' => [
            'label' => &$GLOBALS['TL_LANG']['tl_project_task']['description'],
            'inputType' => 'textarea',
            'eval' => ['rte' => 'tinyMCE', 'tl_class' => 'clr'],
            'sql' => "text NULL",
        ],
        'addNotes' => [
            'exclude' => true,
            'inputType' => 'checkbox',
            'eval' => ['submitOnChange' => true, 'tl_class' => 'w50 clr'],
            'sql' => "char(1) NOT NULL default ''"
        ],
        'notes' => [
            'inputType' => 'textarea',
            'exclude' => true,
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'eval' => ['rte' => 'tinyMCE', 'tl_class' => 'clr'],
            'sql' => 'text NULL'
        ],
        'published' => [
            'toggle' => true,
            'filter' => true,
            'flag' => DataContainer::SORT_INITIAL_LETTER_DESC,
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true],
            'sql' => ['type' => 'boolean', 'default' => false]
        ],
        'start' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => "varchar(10) NOT NULL default ''"
        ],
        'stop' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => "varchar(10) NOT NULL default ''"
        ],
    ],
];
