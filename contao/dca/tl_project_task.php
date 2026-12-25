<?php

declare(strict_types=1);

use Contao\Backend;
use Contao\DataContainer;
use Contao\DC_Table;
use Contao\Input;
use Contao\System;
use Contao\Database;
use Contao\Date;
use Contao\Config;
use Contao\StringUtil;
use Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer\MemberOptionsListener;
use Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer\PredecessorOptionsCallback;
use Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer\StartDateSaveCallback;
use Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer\SuccessorOptionsCallback;

/**
 * Table tl_project_task
 */
$GLOBALS['TL_DCA']['tl_project_task'] = [
    'config' => [
        'dataContainer'    => DC_Table::class,
        'ptable'           => 'tl_project',
		'ctable'           => ['tl_project_task_dependency', 'tl_project_task_work', 'tl_content'],
        'enableVersioning' => true,
		'onsubmit_callback' => [
			['tl_project_task', 'saveDependencies']
		],
        'sql'              => [
            'keys' => [
                'id' => 'primary'
            ]
        ],
    ],
    'list' => [
        'sorting' => [
            'mode'        => DataContainer::MODE_PARENT,
            'fields'      => ['status','startDate'],
            'flag'        => DataContainer::SORT_ASC,
            'panelLayout' => 'filter;sort,search,limit',
            'headerFields'=> ['title', 'startDate', 'endDate'], // ← Felder aus Elterntabelle
            'child_record_callback' => [tl_project_task::class, 'listTask'],
        ],
        'label' => [
            'fields' => ['title'],
            'format' => '%s',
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
			'tl_project_task_work' => ['label' => ['Arbeitsschritte', 'Arbeitsschritte'], 'href' => 'table=tl_project_task_work', 'icon' => 'children.svg'],
            'tl_content' => ['label' => ['Inhaltselemente', 'Inhaltselemente'], 'href' => 'table=tl_content&ptable=tl_project_task', 'icon' => 'articles.svg'],
            'tl_project_task_dependency' => ['label' => ['Abhängigkeiten', 'Abhängigkeiten'], 'href' => 'table=tl_project_task_dependency', 'icon' => 'edit.svg'],
            'copy',
            'delete',
			'cut',
            'show',
			'toggle'
        ]
    ],
    'palettes' => [
        '__selector__' => ['addNotes'],
        'default'      => '{title_legend},title,alias,priority,status,progress,autoProgress,assigned_to;
                           {task_legend},predecessor,successor,milestone;
                           {date_legend},startDate,endDate;
                           {details_legend},description,addNotes;{publish_legend},published,start,stop',
    ],
    'fields' => [
        'id' => [
            'sql' => "int unsigned NOT NULL auto_increment",
        ],
        'pid' => [
            'foreignKey' => 'tl_project.title',
            'relation'   => ['type' => 'belongsTo', 'load' => 'lazy'],
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'tstamp' => [
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'sorting' => [
            'sql' => "int unsigned NOT NULL default 0",
        ],
        'title' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project_task']['title'],
            'inputType' => 'text',
            'search'    => true,
            'sorting'   => true,
            'eval'      => ['mandatory'=>true, 'maxlength'=>255, 'tl_class'=>'w50'],
            'sql'       => "varchar(255) NOT NULL default ''",
        ],
        'alias' => [
            'search'        => true,
            'inputType'     => 'text',
            'eval'          => ['rgxp'=>'alias', 'doNotCopy'=>true, 'unique'=>true, 'maxlength'=>255, 'tl_class'=>'w50'],
            'save_callback' => [
                ['tl_project_task', 'generateAlias']
            ],
            'sql' => "varchar(255) NOT NULL default ''"
        ],
        'startDate' => [
			'label'     => &$GLOBALS['TL_LANG']['tl_project_task']['startDate'],
			'inputType' => 'text',
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,

			'eval'      => ['rgxp'=>'datim','datepicker'=>true, 'tl_class'=>'w50'],
			'sql'       => "varchar(10) NOT NULL default ''"
		],
		'endDate' => [
			'label'     => &$GLOBALS['TL_LANG']['tl_project_task']['endDate'],
			'inputType' => 'text',
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
			'eval'      => ['rgxp'=>'datim','datepicker'=>true, 'tl_class'=>'w50'],
			'sql'       => "varchar(10) NOT NULL default ''"
		],
        'progress' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project_task']['progress'],
            'inputType' => 'text',
            'filter'    => true,
            'eval'      => ['rgxp'=>'digit','maxlength'=>3,'minval'=>0,'maxval'=>100,'tl_class'=>'w50'],
            'sql'       => "smallint(3) unsigned NOT NULL default 0",
        ],
        'predecessor' => [
            'inputType' => 'select',
            'foreignKey'=> 'tl_project_task.title',
            'options_callback' => [PredecessorOptionsCallback::class, '__invoke'],
            'eval'      => ['includeBlankOption'=>true, 'multiple' => true, 'chosen'=>true, 'tl_class'=>'w50'],
            'sql' => "text default NULL",
            'relation'  => ['type' => 'hasMany', 'load' => 'lazy']
        ],
		'successor' => [
            'inputType' => 'select',
            'foreignKey'=> 'tl_project_task.title',
            'options_callback' => [SuccessorOptionsCallback::class, '__invoke'],
            'eval'      => ['includeBlankOption'=>true, 'multiple' => true, 'chosen'=>true, 'tl_class'=>'w50'],
            'sql' => "text default NULL",
            'relation'  => ['type' => 'hasMany', 'load' => 'lazy']
        ],
        'milestone' => [
            'inputType' => 'checkbox',
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'sql'       => "char(1) NOT NULL default ''",
        ],
        'priority' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project_task']['priority'],
            'inputType' => 'select',
            'default'   => '3',
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'options'   => &$GLOBALS['TL_LANG']['tl_project_task']['taskPriority'],
            'reference' => &$GLOBALS['TL_LANG']['tl_project_task']['taskPriority'],
            'eval'      => ['includeBlankOption'=>false, 'tl_class'=>'w50'],
            'sql'       => "varchar(255) NOT NULL default ''",
        ],
        'description' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_project_task']['description'],
            'inputType' => 'textarea',
            'eval'      => ['rte'=>'tinyMCE', 'tl_class'=>'clr'],
            'sql'       => "text NULL",
        ],
        'status' => [
            'inputType' => 'select',
            'exclude'   => true,
            'default'   => '1',
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'reference' => &$GLOBALS['TL_LANG']['tl_project_task']['taskStatus'],
            'options'   => &$GLOBALS['TL_LANG']['tl_project_task']['taskStatus'],
            'eval'      => ['includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql'       => "varchar(255) NOT NULL default ''",
        ],
        'assigned_to' => [
            'inputType' => 'select',
            'exclude'   => true,
            'search'    => true,
            'filter'    => true,
            'sorting'   => true,
            'options_callback'  => [MemberOptionsListener::class, '__invoke'],
            'foreignKey'=> 'tl_member.id',
            'eval'      => ['includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql' => "int unsigned NOT NULL default 0",
            'relation'  => ['type' => 'hasOne', 'load' => 'lazy']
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
            'sql'       => 'text NULL'
        ],
        'published' => [
            'toggle'    => true,
            'filter'    => true,
            'flag'      => DataContainer::SORT_INITIAL_LETTER_DESC,
            'inputType' => 'checkbox',
            'eval'      => ['doNotCopy'=>true],
            'sql'       => ['type' => 'boolean', 'default' => false]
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
    ]
];

/**
 * Callbacks
 */
class tl_project_task extends Backend
{
    private static bool $groupInit = false;
    private static string $lastGroup = '';

    // Reset bei jedem Ladevorgang der Liste
    public function __construct()
    {
        parent::__construct();
        if (!self::$groupInit) {
            self::$lastGroup = "\0"; // unmöglicher Startwert
            self::$groupInit = true;
        }
    }

    public function getMemberOptions(): array
    {
        $options = [];
        $db = \Contao\Database::getInstance();
        $result = $db->execute("SELECT id, CONCAT(firstname, ' ', lastname) as name FROM tl_member ORDER BY lastname, firstname");

        while ($result->next()) {
            $options[$result->id] = $result->name;
        }

        return $options;
    }

    public function generateAlias(mixed $varValue, DataContainer $dc): mixed
    {
        $aliasExists = static function (string $alias) use ($dc): bool {
            $result = Database::getInstance()
                ->prepare("SELECT id FROM tl_project_task WHERE alias=? AND id!=?")
                ->execute($alias, $dc->id);
            return $result->numRows > 0;
        };

        if (!$varValue) {
            $varValue = System::getContainer()->get('contao.slug')->generate(
                $dc->activeRecord->title,
                [],
                $aliasExists
            );
        } elseif (preg_match('/^[1-9]\d*$/', $varValue)) {
            throw new \Exception(sprintf($GLOBALS['TL_LANG']['ERR']['aliasNumeric'], $varValue));
        } elseif ($aliasExists($varValue)) {
            throw new \Exception(sprintf($GLOBALS['TL_LANG']['ERR']['aliasExists'], $varValue));
        }

        return $varValue;
    }

    public function listTask(array $row): string
    {
        $prio = ucfirst($row['priority'] ?? '');
        if (!empty($row['autoProgress'])) {
            $steps = System::getContainer()->get('doctrine')->getConnection()->fetchAllAssociative(
                'SELECT plannedHours,progress,status FROM tl_project_task_work WHERE pid=? AND tstamp>0', [$row['id']]
            );
            $row['progress'] = \Diversworld\ContaoProjectmanagerBundle\ProjectReport::progress($steps, (int) $row['progress']);
        }
        $prog = (string) ($row['progress'] ?? '0') . '%';

        $dates = [];
        if (!empty($row['startDate'])) {
            $dates[] = Date::parse(Config::get('dateFormat'), $row['startDate']);
        }
        if (!empty($row['endDate'])) {
            $dates[] = Date::parse(Config::get('dateFormat'), $row['endDate']);
        }
        $dateStr = empty($dates) ? '' : ' <span style="color:#888">(' . implode(' – ', $dates) . ')</span>';

        return '<div class="tl_content_left"><strong>'.StringUtil::specialchars($row['title']).'</strong>'.$dateStr.' — '
            . '<span>Prio: '.$prio.'</span>, <span>Fortschritt: '.$prog.'</span></div>';
    }

    public function groupByStatus(string $group, string $mode, string $field, array $row, DataContainer $dc): string
    {
        // Leeres Label für leere Statuswerte
        $label = $group !== '' ? $group : '- ohne Status -';
        //$label = $group !== '' ? ($GLOBALS['TL_LANG']['tl_project_task'][$group] ?? $group) : '- ohne Status -';
        return sprintf('<strong>%s</strong>', StringUtil::specialchars($label));
    }

	public function saveDependencies(DataContainer $dc)
    {
        $taskId = $dc->id;
        $predecessors = StringUtil::deserialize($dc->activeRecord->predecessor, true);
    	$successors   = StringUtil::deserialize($dc->activeRecord->successor, true);

        $objDb = Database::getInstance();

        // Alte Abhängigkeiten löschen
        $objDb->prepare("DELETE FROM tl_project_task_dependency WHERE pid=?")
              ->execute($taskId);

        // Neue Abhängigkeiten speichern
        foreach ($predecessors as $predId) {
            $objDb->prepare("INSERT INTO tl_project_task_dependency (pid, predecessor) VALUES (?, ?)")
                  ->execute($taskId, $predId);
        }

        foreach ($successors as $succId) {
            $objDb->prepare("INSERT INTO tl_project_task_dependency (pid, successor) VALUES (?, ?)")
                  ->execute($taskId, $succId);
        }
    }
}

$GLOBALS['TL_DCA']['tl_project_task']['fields']['autoProgress'] = [
    'inputType'=>'checkbox', 'sql'=>"char(1) NOT NULL default ''",
];
