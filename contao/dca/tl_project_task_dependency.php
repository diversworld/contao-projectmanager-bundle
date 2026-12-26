<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\Dependencies;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation;

// contao/dca/tl_project_task_dependency.php
$GLOBALS['TL_DCA']['tl_project_task_dependency'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'onsubmit_callback' => [[Dependencies::class, 'save']],
        'ondelete_callback' => [[Dependencies::class, 'delete']],
        'ptable' => 'tl_project_task', // gehört zu einer Aufgabe
        'enableVersioning' => true,
        'doNotCopyRecords' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
                'predecessor' => 'index',
                'successor' => 'index',
            ],
        ],
    ],
    'list' => [
        'label' => [
            'fields' => ['id'],
            'format' => 'Abhängigkeit #%s',
            'label_callback' => [Planning::class, 'recordLabel'],
        ],
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['sorting'],
            'headerFields' => ['title'], // zeigt Aufgabenname im Header
            'panelLayout' => 'filter;search,limit',
            'header_callback' => [ProjectNavigation::class, 'header'],
        ],
        'operations' => [
            'new' => ['primary' => true],
            'edit', 'delete', 'show',
        ],
    ],
    'palettes' => [
        'default' => '{dependency_legend},predecessor,milestonePredecessor,successor,milestoneSuccessor',
    ],
    'fields' => [
        'id' => [
            'sql' => "int unsigned NOT NULL auto_increment",
        ],
        'pid' => [
            'foreignKey' => 'tl_project_task.title',
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'tstamp' => [
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'sorting' => [
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'predecessor' => [
            'label' => ['Aufgabe als Vorgänger', ''],
            'inputType' => 'select',
            'options_callback' => [Dependencies::class, 'options'],
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => 'int unsigned NOT NULL default 0',
        ],
        'milestonePredecessor' => [
            'label' => ['Meilenstein als Vorgänger', ''],
            'inputType' => 'select',
            'options_callback' => [Dependencies::class, 'options'],
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => 'int unsigned NOT NULL default 0',
        ],
        'successor' => [
            'label' => ['Aufgabe als Nachfolger', ''],
            'inputType' => 'select',
            'options_callback' => [Dependencies::class, 'options'],
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => 'int unsigned NOT NULL default 0',
        ],
        'milestoneSuccessor' => [
            'label' => ['Meilenstein als Nachfolger', ''],
            'inputType' => 'select',
            'options_callback' => [Dependencies::class, 'options'],
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => 'int unsigned NOT NULL default 0',
        ],
    ],
];
