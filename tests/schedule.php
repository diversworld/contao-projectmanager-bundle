<?php

declare(strict_types=1);

use Diversworld\ContaoProjectmanagerBundle\ProjectSchedule;

require_once __DIR__ . '/../src/Availability.php';
require_once __DIR__ . '/../src/GermanHolidays.php';
require_once __DIR__ . '/../src/WorkCalendar.php';
require_once __DIR__ . '/../src/ProjectSchedule.php';

date_default_timezone_set('Europe/Berlin');
$stamp = static fn(string $date): int => strtotime($date);
$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo $message . " OK\n";
};
$schedule = new ProjectSchedule();
$nodes = [
    'p' => ['startDate' => $stamp('2027-01-04 08:00'), 'endDate' => $stamp('2027-01-10 16:00')],
    't1' => ['title' => 'A', 'startDate' => $stamp('2027-01-04 08:00'), 'endDate' => $stamp('2027-01-05 16:00')],
    't2' => ['title' => 'B', 'startDate' => $stamp('2027-01-08 08:00'), 'endDate' => $stamp('2027-01-10 16:00')],
    'm1' => ['title' => 'M', 'milestoneDate' => $stamp('2027-01-07')],
    'w1' => ['pid' => 1, 'startDate' => $stamp('2027-01-05 12:00'), 'endDate' => $stamp('2027-01-05 14:00')],
];
$edges = [['t1', 'm1'], ['m1', 't2'], ['m1', 't2']];
$a = $schedule->calculate($nodes, $edges, 'start', 'shift', '2027-03-26');
$check($a['p']['endDate'] === $stamp('2027-04-01 16:00') && $a['m1']['milestoneDate'] === $stamp('2027-03-29'), 'Shift across DST');
$b = $schedule->calculate($nodes, $edges, 'end', 'shift', '2027-04-01');
$check($a === $b, 'Reverse shift');
$nodes['t1']['plannedHours'] = 16;
$nodes['t2']['plannedHours'] = 24;
$a = $schedule->calculate($nodes, $edges, 'start', 'network', '2027-03-26');
$check($a['p']['endDate'] === $stamp('2027-04-05 17:00') && $a['m1']['milestoneDate'] === $stamp('2027-03-31 17:00'), 'Forward network');
$b = $schedule->calculate($nodes, $edges, 'end', 'network', '2027-04-05');
$check($b['p'] === $a['p'] && $b['w1']['startDate'] === $stamp('2027-03-31 12:00'), 'Reverse network');
$parallel = $schedule->calculate($nodes, [], 'start', 'network', '2027-03-26');
$check($parallel['t1']['startDate'] === $parallel['t2']['startDate'], 'Parallel tasks');
foreach (['Cycle' => ['t2', 't1'], 'Foreign task' => ['t1', 't99']] as $label => $edge) {
    try {
        $schedule->calculate($nodes, [...$edges, $edge], 'start', 'network', '2027-01-01');
        throw new RuntimeException($label);
    } catch (DomainException) {
        echo $label . " OK\n";
    }
}
$nodes['p'] += ['workDays' => serialize(['1', '3', '5']), 'workStart' => '09:00', 'workEnd' => '16:00', 'dailyHours' => '6.00'];
$nodes['t1']['plannedHours'] = 0;
$nodes['w1']['plannedHours'] = 3;
$nodes['t2']['plannedHours'] = 4.5;
$a = $schedule->calculate($nodes, $edges, 'start', 'network', '2027-01-02');
$check($a['t1']['startDate'] === $stamp('2027-01-04 09:00') && $a['t1']['endDate'] === $stamp('2027-01-04 12:00'), 'Step hours and weekend');
$check($a['t2']['startDate'] === $stamp('2027-01-04 13:00') && $a['t2']['endDate'] === $stamp('2027-01-06 10:30'), 'Break and custom weekdays');
$b = $schedule->calculate($nodes, $edges, 'end', 'network', '2027-01-07');
$check($b['t2']['endDate'] === $stamp('2027-01-06 16:00') && $b['t1']['startDate'] === $stamp('2027-01-04 14:30'), 'Reverse partial days');
$nodes['p']['dailyHours'] = 8;
try {
    $schedule->calculate($nodes, $edges, 'start', 'network', '2027-01-01');
    throw new RuntimeException('Invalid capacity');
} catch (DomainException) {
    echo "Invalid capacity OK\n";
}

$team = [
    'p' => ['holidayRegion' => 'BY', 'extraDaysOff' => '11.01.2027', 'calendars' => [
        1 => ['pmDay1' => '08:00-12:00', 'pmDay3' => '08:00-12:00', 'pmVacation' => '04.01.2027-05.01.2027'],
        2 => ['pmDay3' => '10:00-12:00, 14:00-16:00'],
    ]],
    't1' => ['assigned_to' => 1, 'startDate' => '', 'endDate' => '', 'plannedHours' => 5],
    'w1' => ['pid' => 1, 'plannedHours' => 3],
    'w2' => ['pid' => 1, 'member' => 2, 'plannedHours' => 2],
];
$a = $schedule->calculate($team, [], 'start', 'network', '2027-01-04');
$check($a['w1']['startDate'] === $stamp('2027-01-13 08:00'), 'Vacation, Epiphany and company closure');
$check($a['w2']['startDate'] === $stamp('2027-01-13 11:00') && $a['p']['endDate'] === $stamp('2027-01-13 15:00'), 'Different member and split shift');
$b = $schedule->calculate($team, [], 'end', 'network', '2027-01-14');
$check($b['w2']['startDate'] === $stamp('2027-01-13 14:00') && $b['p']['startDate'] === $stamp('2027-01-13 09:00'), 'Reverse team schedule');
$team['p']['holidayRegion'] = 'NW';
$a = $schedule->calculate($team, [], 'start', 'network', '2027-01-04');
$check($a['w1']['startDate'] === $stamp('2027-01-06 08:00'), 'Regional difference');
foreach (['31.02.2027', '05.01.2027-04.01.2027'] as $badDate) {
    try {
        Diversworld\ContaoProjectmanagerBundle\Availability::ranges($badDate);
        throw new RuntimeException('Bad leave range');
    } catch (InvalidArgumentException) {
        echo "Rejected invalid leave OK\n";
    }
}

$pair = ['p' => []];
$pair['t1'] = ['assigned_to' => 7, 'plannedHours' => 4, 'startDate' => '', 'endDate' => ''];
$pair['t2'] = $pair['t1'];
$a = $schedule->calculate($pair, [], 'start', 'network', '2027-01-04');
$check($a['t2']['startDate'] === $stamp('2027-01-04 13:00'), 'No double booking');
$b = $schedule->calculate($pair, [], 'end', 'network', '2027-01-04');
$check($b['t2']['endDate'] === $stamp('2027-01-04 12:00'), 'Reverse no double booking');
