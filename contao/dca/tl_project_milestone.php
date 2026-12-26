<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\MilestoneTasks;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectAlias;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation;

/**
 * Table tl_project_milestone
 */
$GLOBALS['TL_DCA']['tl_project_milestone'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_project',
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index'
            ]
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['sorting'],
            'flag' => DataContainer::SORT_ASC,
            'headerFields' => ['title', 'startDate', 'endDate'],
            'header_callback' => [ProjectNavigation::class, 'header'],
            'panelLayout' => 'filter;search,limit',
        ],
        'label' => [
            'fields' => ['title'],
            'format' => '%s',
            'label_callback' => [Planning::class, 'recordLabel'],
        ],
        'operations' => [
            'new' => ['primary' => true],
            'edit', 'copy', 'cut', 'delete', 'show', 'toggle' => ['primary' => true],
        ],
    ],
    'palettes' => [
        '__selector__' => ['addNotes'],
        'default' => '{title_legend},title,alias;'
            . '{date_legend},milestoneDate,status,responsible,priority;'
            . '{tasks_legend},tasks;'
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
            'label' => &$GLOBALS['TL_LANG']['tl_project_milestone']['title'],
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
            'save_callback' => [[ProjectAlias::class, 'generateAlias']],
            'sql' => "varchar(255) NOT NULL default ''"
        ],
        'milestoneDate' => [
            'label' => &$GLOBALS['TL_LANG']['tl_project_milestone']['milestoneDate'],
            'inputType' => 'text',
            'filter' => true,
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => "varchar(10) NOT NULL default ''",
        ],
        'status' => [
            'inputType' => 'select',
            'label' => &$GLOBALS['TL_LANG']['tl_project_milestone']['status'],
            'exclude' => true,
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'options' => &$GLOBALS['TL_LANG']['tl_project_milestone']['itemStatus'],
            'reference' => &$GLOBALS['TL_LANG']['tl_project_milestone']['itemStatus'],

            'eval' => ['doNotCopy' => true, 'includeBlankOption' => true, 'submitOnChange' => false, 'chosen' => true, 'mandatory' => false, 'tl_class' => 'w25'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'priority' => [
            'inputType' => 'select',
            'exclude' => true,
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'options' => ['1', '2', '3'],
            'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'responsible' => [
            'label' => &$GLOBALS['TL_LANG']['tl_project_milestone']['member_id'],
            'inputType' => 'select',
            'exclude' => true,
            'search' => true,
            'filter' => false,
            'sorting' => true,
            'foreignKey' => 'tl_member.CONCAT(firstname, " ", lastname)',
            'eval' => ['submitOnChange' => true, 'includeBlankOption' => true, 'tl_class' => 'w25 clr'],
            'sql' => "int unsigned NOT NULL default 0",
            'relation' => ['type' => 'hasOne', 'load' => 'lazy']
        ],
        'tasks' => [
            'label' => ['Aufgaben', 'Wählen Sie die zugehörigen Aufgaben.'],
            'inputType' => 'checkboxWizard',
            'options_callback' => [MilestoneTasks::class, 'getTaskOptionsForProject'],
            'eval' => ['doNotCopy' => true, 'multiple' => true, 'tl_class' => 'clr'],
            'relation' => [
                'type' => 'hasMany',
                'load' => 'lazy',
                'table' => 'tl_project_task',
                'field' => 'id',
                'referenceTable' => 'tl_project_milestone_task',
                'referenceColumn' => 'milestone_id',
                'targetColumn' => 'task_id',
            ],
            'load_callback' => [[MilestoneTasks::class, 'loadTasksFromPivot']],
            'save_callback' => [[MilestoneTasks::class, 'saveTasksToPivot']],
            'sql' => "blob NULL",
        ],
        'description' => ['inputType' => 'textarea', 'sql' => 'text NULL'],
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
            'sql' => "text NULL"
        ],
        'published' => [
            'toggle' => true,
            'filter' => true,
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true],
            'sql' => "char(1) NOT NULL default ''"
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
        ]
    ]
];
