<?php

declare(strict_types=1);

/*
 * This file is part of Project Manager.
 *
 * (c) Diversworld Eckhard Becker 2025 <info@diversworld.eu>
 * @license GPL-3.0-or-later
 * @link https://github.com/diversworld/contao-projectmanager-bundle
 */

use Contao\Backend;
use Contao\DataContainer;
use Contao\DC_Table;
use Contao\Input;
use Contao\Database;
use Contao\System;

/**
 * Table tl_project
 */
$GLOBALS['TL_DCA']['tl_project'] = [
    'config' => [
        'dataContainer'    => DC_Table::class,
        'ctable' => ['tl_project_task', 'tl_project_milestone'],
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary'
            ]
        ],
    ],

    'list' => [
        'sorting' => [
            'mode'        => DataContainer::MODE_SORTABLE,
            'fields'      => ['title'],
            'flag'        => DataContainer::SORT_INITIAL_LETTER_ASC,
            'panelLayout' => 'filter;sort,search,limit'
        ],
        'label' => [
            'fields' => ['title'],
            'format' => '%s',
            'label_callback' => [\Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation::class, 'project'],
        ],
        'global_operations' => [
            'all' => [
                'href'       => 'act=select',
                'class'      => 'header_edit_all',
                'attributes' => 'onclick="Backend.getScrollOffset()" accesskey="e"'
            ]
        ],
        'operations' => [
            'edit',
            'tl_project_task' => ['label' => ['Aufgaben', 'Aufgaben'], 'href' => 'table=tl_project_task', 'icon' => 'articles.svg'],
            'tl_project_milestone' => ['label' => ['Meilensteine', 'Meilensteine'], 'href' => 'table=tl_project_milestone', 'icon' => 'pagemounts.svg'],
            'schedule' => ['label' => ['Terminplanung', 'Projekttermine planen'], 'href' => 'key=schedule', 'icon' => 'sync.svg'],
            'copy',
            'delete',

            'show',
            'toggle' => ['primary' => true]
        ]
    ],

    'palettes' => [
        '__selector__' => ['addNotes'],
        'default' => '{title_legend},title,alias,projectNumber,projectStatus;{management_legend},leader,deputy,plannedHours,budget,currency,hourlyRate;{calendar_legend},workDays,workStart,workEnd,dailyHours,holidayRegion,extraDaysOff;{date_legend},startDate,endDate;{details_legend},description,addNotes;{publish_legend},published,start,stop',
    ],

    'subpalettes' => [
        'addNotes' => 'notes'
    ],

    'fields' => [
        'id' => [
            'sql' => "int unsigned NOT NULL auto_increment",
        ],
        'tstamp' => [
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'title' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project']['title'],
            'inputType' => 'text',
            'search'    => true,
            'sorting'   => true,
            'eval'      => ['mandatory'=>true, 'maxlength'=>255, 'tl_class'=>'w50'],
            'sql'       => "varchar(255) NOT NULL default ''",
        ],
        'alias' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project']['alias'],
            'inputType' => 'text',
            'search'    => true,
            'eval'      => ['rgxp'=>'alias', 'doNotCopy'=>true, 'unique'=>true, 'maxlength'=>255, 'tl_class'=>'w50'],
            'save_callback' => [
                [tl_project::class, 'generateAlias']
            ],
            'sql'       => "varchar(128) NOT NULL default ''",
        ],
        'startDate' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project']['startDate'],
			'inputType' => 'text',
			'default'   => time(), // aktuelles Datum vorbelegen
			'filter'    => true,
			'eval'      => ['rgxp'=>'datim','datepicker'=>true, 'tl_class'=>'w50'],
			'sql'       => "varchar(10) NOT NULL default ''"
        ],
        'endDate' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project']['endDate'],
            'inputType' => 'text',
			'default'   => time(), // aktuelles Datum vorbelegen
			'filter'    => true,
            'eval'      => ['rgxp'=>'datim', 'datepicker'=>true, 'tl_class'=>'w50'],
            'sql'       => "varchar(10) NOT NULL default ''"
        ],
        'description' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project']['description'],
            'inputType' => 'textarea',
            'eval'      => ['rte'=>'tinyMCE', 'tl_class'=>'clr'],
            'sql'       => "text NULL",
        ],
        'addNotes' => [
            'exclude'   => true,
            'inputType' => 'checkbox',
            'eval'      => ['submitOnChange' => true, 'tl_class' => 'w50 clr'],
            'sql'       => "char(1) NOT NULL default ''"
        ],
        'notes' => [
            'inputType' => 'textarea',
            'exclude'   => true,
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'eval'      => ['rte' => 'tinyMCE', 'tl_class' => 'clr'],
            'sql'       => "text NULL"
        ],
        'published' => [
            'toggle'    => true,
            'filter'    => true,
            'flag'      => DataContainer::SORT_INITIAL_LETTER_DESC,
            'inputType' => 'checkbox',
            'eval'      => ['doNotCopy'=>true],
            'sql'       => "char(1) NOT NULL default ''"
        ],
        'start' => [
            'inputType' => 'text',
            'eval'      => ['rgxp'=>'datim', 'datepicker'=>true, 'tl_class'=>'w50 wizard'],
            'sql'       => "varchar(10) NOT NULL default ''"
        ],
        'stop' => [
            'inputType' => 'text',
            'eval'      => ['rgxp'=>'datim', 'datepicker'=>true, 'tl_class'=>'w50 wizard'],
            'sql'       => "varchar(10) NOT NULL default ''"
        ]
    ],
];

class tl_project extends Backend
{
    /**
     * Auto-generate the project alias if it has not been set yet
     */
    public function generateAlias(mixed $varValue, DataContainer $dc): mixed
    {
        $aliasExists = static function (string $alias) use ($dc): bool {
            $result = Database::getInstance()
                ->prepare("SELECT id FROM tl_project WHERE alias=? AND id!=?")
                ->execute($alias, $dc->id);
            return $result->numRows > 0;
        };

        // Generate the alias if there is none
        if (!$varValue) {
            $varValue = System::getContainer()->get('contao.slug')->generate(
                $dc->activeRecord->title,
                [],
                $aliasExists
            );
        } elseif (preg_match('/^[1-9]\d*$/', $varValue)) {
            throw new Exception(sprintf($GLOBALS['TL_LANG']['ERR']['aliasNumeric'], $varValue));
        } elseif ($aliasExists($varValue)) {
            throw new Exception(sprintf($GLOBALS['TL_LANG']['ERR']['aliasExists'], $varValue));
        }

        return $varValue;
    }
}

use Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning;

$GLOBALS['TL_DCA']['tl_project']['fields'] += [
    'projectNumber' => ['inputType' => 'text', 'eval' => ['unique' => true, 'doNotCopy' => true, 'maxlength' => 64, 'tl_class' => 'w50'], 'sql' => "varchar(64) NOT NULL default ''"],
    'leader' => Planning::member(),
    'deputy' => Planning::member(),
    'plannedHours' => Planning::amount(),
    'budget' => Planning::amount(true),
    'hourlyRate' => Planning::amount(true),
    'currency' => Planning::choice(['EUR', 'CHF', 'USD', 'GBP']),
    'projectStatus' => Planning::choice(['Planung', 'Aktiv', 'Pausiert', 'Abgeschlossen', 'Abgebrochen']),
];
$GLOBALS['TL_DCA']['tl_project']['fields']['endDate']['save_callback'][] = [Planning::class, 'endDate'];

$calendar = &$GLOBALS['TL_DCA']['tl_project']['fields'];
$calendar['workDays'] = [
    'inputType' => 'checkbox', 'options' => range(1, 7), 'default' => range(1, 5),
    'reference' => &$GLOBALS['TL_LANG']['tl_project']['weekdays'],
    'eval' => ['multiple' => true, 'mandatory' => true, 'tl_class' => 'clr'],
    'sql' => "varchar(255) NOT NULL default '" . serialize(range(1, 5)) . "'",
];
foreach (['workStart' => '08:00', 'workEnd' => '17:00'] as $field => $time) {
    $calendar[$field] = [
        'inputType' => 'text', 'default' => $time,
        'eval' => ['mandatory' => true, 'maxlength' => 5, 'tl_class' => 'w50'],
        'sql' => "varchar(5) NOT NULL default '$time'",
    ];
}
$calendar['dailyHours'] = array_replace(Planning::amount(), ['default' => '8.00', 'sql' => 'decimal(12,2) NOT NULL default 8.00']);
$calendar['dailyHours']['save_callback'] = [[Planning::class, 'dailyHours']];
unset($calendar);

$GLOBALS['TL_DCA']['tl_project']['fields']['holidayRegion'] = [
    'inputType' => 'select', 'options' => \Diversworld\ContaoProjectmanagerBundle\GermanHolidays::REGIONS,
    'default' => 'DE', 'eval' => ['tl_class' => 'w50'],
    'sql' => "varchar(2) NOT NULL default 'DE'",
];
$GLOBALS['TL_DCA']['tl_project']['fields']['extraDaysOff'] = [
    'inputType' => 'textarea', 'eval' => ['tl_class' => 'clr', 'rows' => 3],
    'save_callback' => [[\Diversworld\ContaoProjectmanagerBundle\Availability::class, 'validateDates']],
    'sql' => 'text NULL',
];

foreach (['tl_project_task', 'tl_project_milestone', 'schedule'] as $pmAction) {
    $GLOBALS['TL_DCA']['tl_project']['list']['operations'][$pmAction]['primary'] = true;
}
foreach (['projectStatus'] as $pmField) {
    $GLOBALS['TL_DCA']['tl_project']['fields'][$pmField]['eval']['doNotCopy'] = true;
}
