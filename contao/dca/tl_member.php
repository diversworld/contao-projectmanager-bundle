<?php

use Diversworld\ContaoProjectmanagerBundle\Availability;

$pmFields = [];
foreach (range(1, 7) as $pmDay) {
    $pmFields['pmDay' . $pmDay] = [
        'inputType' => 'text', 'exclude' => true,
        'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
        'save_callback' => [[Availability::class, 'validateTime']],
        'sql' => "varchar(255) NOT NULL default ''",
    ];
}
$pmFields['pmVacation'] = [
    'inputType' => 'textarea', 'exclude' => true,
    'eval' => ['tl_class' => 'clr', 'rows' => 4],
    'save_callback' => [[Availability::class, 'validateDates']],
    'sql' => 'text NULL',
];
$GLOBALS['TL_DCA']['tl_member']['fields'] += $pmFields;
$GLOBALS['TL_DCA']['tl_member']['palettes']['default'] .= ';{pmCalendar_legend:hide},' . implode(',', array_keys($pmFields));
unset($pmFields, $pmDay);
