<?php

use Diversworld\ContaoProjectmanagerBundle\ProjectReport;

require_once __DIR__ . '/../src/ProjectReport.php';

$steps = [
    ['plannedHours' => 4, 'progress' => 0, 'status' => 'Erledigt'],
    ['plannedHours' => 12, 'progress' => 50],
    ['plannedHours' => 4, 'progress' => 0],
];
$project = ['budget' => 10000, 'currency' => 'EUR', 'hourlyRate' => 80];
$finance = ProjectReport::finance(85, $project);
$checks = [
    'Manueller Fortschritt' => ProjectReport::progress([], 37) === 37,
    'Sollstunden' => ProjectReport::progress($steps) === 50,
    'Ohne Schätzung' => ProjectReport::progress([['plannedHours' => 0, 'progress' => 40], ['plannedHours' => 0, 'progress' => 80]]) === 60,
    'Kosten' => $finance['cost'] === 6800.0,
    'Restbudget' => $finance['remaining'] === 3200.0,
    'Verbrauch' => $finance['percent'] === 68.0,
    'Überziehung' => ProjectReport::finance(130, $project)['remaining'] === -400.0,
    'Ohne Budget' => ProjectReport::finance(1, ['budget' => 0] + $project)['percent'] === null,
];
foreach ($checks as $label => $passed) {
    if (!$passed) {
        throw new RuntimeException($label);
    }
}
echo count($checks) . " Prüfungen erfolgreich.\n";
