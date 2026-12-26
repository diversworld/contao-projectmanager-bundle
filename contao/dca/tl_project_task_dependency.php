<?php

use Contao\DC_Table;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\Dependencies;

// contao/dca/tl_project_task_dependency.php
$GLOBALS['TL_DCA']['tl_project_task_dependency'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'onsubmit_callback' => [[Dependencies::class, 'save']],
        'ondelete_callback' => [[Dependencies::class, 'delete']],
        'ptable'           => 'tl_project_task', // gehört zu einer Aufgabe
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id'          => 'primary',
				'pid'         => 'index',
				'predecessor' => 'index',
				'successor'   => 'index',
            ],
        ],
    ],
    'list' => [
        'label' => ['fields' => ['id'], 'format' => 'Abhängigkeit #%s'],
        'sorting' => [
            'mode'         => 4,
            'fields'       => ['sorting'],
            'headerFields' => ['title'], // zeigt Aufgabenname im Header
            'panelLayout'  => 'filter;search,limit',
            'child_record_callback' => [Dependencies::class, 'label'],
        ],
        'operations' => [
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
    ],
];

foreach (['predecessor' => 'Aufgabe als Vorgänger', 'milestonePredecessor' => 'Meilenstein als Vorgänger', 'successor' => 'Aufgabe als Nachfolger', 'milestoneSuccessor' => 'Meilenstein als Nachfolger'] as $field => $label) {
    $GLOBALS['TL_DCA']['tl_project_task_dependency']['fields'][$field] = [
        'label' => [$label, ''],
        'inputType' => 'select',
        'options_callback' => [Dependencies::class, 'options'],
        'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
        'sql' => 'int unsigned NOT NULL default 0',
    ];
}

$GLOBALS['TL_DCA']['tl_project_task_dependency']['list']['sorting']['header_callback'] = [\Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation::class, 'header'];
$GLOBALS['TL_DCA']['tl_project_task_dependency']['config']['doNotCopyRecords'] = true;

$GLOBALS['TL_DCA']['tl_project_task_dependency']['list']['operations']['new'] = ['primary' => true];
