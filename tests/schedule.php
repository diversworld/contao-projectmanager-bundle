<?php

declare(strict_types=1);

use Diversworld\ContaoProjectmanagerBundle\ProjectSchedule;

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
$a = $schedule->calculate($nodes, $edges, 'start', 'network', '2027-03-26');
$check($a['p']['endDate'] === $stamp('2027-03-31 16:00') && $a['m1']['milestoneDate'] === $stamp('2027-03-28'), 'Forward network');
$b = $schedule->calculate($nodes, $edges, 'end', 'network', '2027-03-31');
$check($b['p'] === $a['p'] && $b['w1']['startDate'] === $stamp('2027-03-27 12:00'), 'Reverse network');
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
