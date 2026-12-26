<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Diversworld\ContaoProjectmanagerBundle\ActualDates;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation;

$GLOBALS['TL_DCA']['tl_project_time'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_project_task_work',
        'doNotCopyRecords' => true,
        'notCopyable' => true,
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
            'fields' => ['workDate', 'hours'],
            'format' => '%s · %s h',
            'label_callback' => [Planning::class, 'recordLabel'],
        ],
        'operations' => [
            'new' => ['primary' => true],
            'edit',
            'cut',
            'delete',
            'show',
        ],
    ],
    'palettes' => [
        'default' => '{title_legend},member,workDate,hours,notes',
    ],
    'fields' => [
        'id' => ['sql' => 'int unsigned NOT NULL auto_increment'],
        'pid' => ['sql' => 'int unsigned NOT NULL default 0'],
        'sorting' => ['sql' => 'int unsigned NOT NULL default 0'],
        'tstamp' => ['sql' => 'int unsigned NOT NULL default 0'],
        'member' => Planning::member(mandatory: true),
        'workDate' => [
            'inputType' => 'text',
            'default' => time(),
            'eval' => ['mandatory' => true, 'rgxp' => 'date', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => 'int unsigned NOT NULL default 0',
        ],
        'hours' => Planning::amount(),
        'notes' => ['inputType' => 'textarea', 'exclude' => true, 'sql' => 'text NULL'],
    ],
];
