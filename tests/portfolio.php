<?php

declare(strict_types=1);

use Diversworld\ContaoProjectmanagerBundle\CriticalPath;
use Diversworld\ContaoProjectmanagerBundle\ResourcePlan;
use Diversworld\ContaoProjectmanagerBundle\WorkCalendar;

foreach (['CriticalPath', 'ResourcePlan', 'Availability', 'GermanHolidays', 'WorkCalendar'] as $class) {
    require_once __DIR__ . '/../src/' . $class . '.php';
}
date_default_timezone_set('Europe/Berlin');
$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "$message OK\n";
};
$paths = CriticalPath::nodes(['t1' => 120, 't2' => 120, 't3' => 60, 'm1' => 0, 't4' => 180], [
    'm1' => ['t1' => true, 't2' => true], 't4' => ['m1' => true],
]);
$check(isset($paths['t1'], $paths['t2'], $paths['t4'], $paths['m1']) && !isset($paths['t3']), 'Critical chains with milestone and ties');
$check([] === CriticalPath::nodes(['t' => 60], ['t' => ['t' => true]]), 'Cycle terminates');
$day = '2027-01-04';
$plan = [1 => ['name' => 'Test', 'member' => ['pmVacation' => '05.01.2027'], 'projects' => [1 => ['title' => 'A'], 2 => ['title' => 'B']], 'work' => []]];
foreach ([1, 2] as $id) {
    $plan[1]['work'][] = ['task' => $id, 'project' => $id, 'title' => 'T', 'minutes' => 240, 'conflict' => false, 'slots' => [$day => [[480, 720]]]];
}
$person = ResourcePlan::week($plan, new DateTimeImmutable($day))[1];
$check(32.0 === $person['available'] && 8.0 === $person['planned'] && 25.0 === $person['percent'], 'Capacity counted once, vacation deducted');
$check(count($person['conflicts']) === 1, 'Simultaneous tasks detected below weekly capacity');
$calendar = new WorkCalendar([], ['busy' => ResourcePlan::busy($plan)[1]]);
[$start] = $calendar->plan(strtotime("$day 08:00"), 60, false);
$check($start === strtotime("$day 13:00"), 'External reservations forward');
[, $end] = $calendar->plan(strtotime("$day 12:00"), 60, true);
$check($end === strtotime('2026-12-31 17:00'), 'External reservations backward over holiday');
