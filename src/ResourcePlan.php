<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;

final class ResourcePlan
{
    /** Load dated work only once. Step hours replace the corresponding part of the task. */
    public static function load(Connection $db, int $exclude = 0, array $members = [], bool $lock = false): array
    {
        if ($exclude && !$members) {
            return [];
        }
        $suffix = $lock ? ' FOR UPDATE' : '';
        $projects = $db->fetchAllAssociativeIndexed("SELECT id,title,workDays,workStart,workEnd,dailyHours,holidayRegion,extraDaysOff
            FROM tl_project WHERE tstamp>0 AND projectStatus IN ('Planung','Aktiv') AND id<>? ORDER BY id" . $suffix, [$exclude]);
        if (!$projects) {
            return [];
        }
        $ids = implode(',', array_map('intval', array_keys($projects)));
        $rows = $db->fetchAllAssociative("SELECT t.id,t.pid,t.title,t.assigned_to,t.plannedHours,t.startDate,t.endDate,
            w.member,w.startDate ws,w.endDate we,w.plannedHours wh,w.title step
            FROM tl_project_task t LEFT JOIN tl_project_task_work w ON w.pid=t.id AND w.tstamp>0 AND w.plannedHours>0
            WHERE t.pid IN ($ids) AND t.tstamp>0 AND t.milestone IN ('','0') ORDER BY t.id,w.sorting,w.id" . $suffix);
        $tasks = [];
        foreach ($rows as $row) {
            $tasks[$row['id']][] = $row;
        }
        $assigned = array_unique(array_filter(array_map('intval', array_merge(array_column($rows, 'assigned_to'), array_column($rows, 'member')))));
        if (!$assigned) {
            return [];
        }
        $people = $db->fetchAllAssociativeIndexed('SELECT id,firstname,lastname,pmDay1,pmDay2,pmDay3,pmDay4,pmDay5,pmDay6,pmDay7,pmVacation FROM tl_member WHERE id IN (' . implode(',', $assigned) . ') ORDER BY id');
        $plan = [];
        foreach ($tasks as $parts) {
            $task = $parts[0];
            $project = $projects[$task['pid']];
            $sum = (int)round(array_sum(array_column($parts, 'wh')) * 60);
            $total = (int)round(60 * $task['plannedHours']) ?: ($sum ?: (int)round(60 * $project['dailyHours']));
            $cursor = (int)$task['startDate'];
            if ($total > $sum) {
                $parts[] = ['wh' => ($total - $sum) / 60, 'member' => 0, 'ws' => 0, 'we' => 0, 'step' => ''];
            }
            foreach ($parts as $part) {
                $minutes = (int)round(60 * (float)$part['wh']);
                if (!$minutes) {
                    continue;
                }
                $id = (int)($part['member'] ?: $task['assigned_to']);
                $calendar = new WorkCalendar($project, $people[$id] ?? []);
                $start = (int)($part['ws'] ?: $cursor);
                $end = (int)($part['we'] ?: $task['endDate']);
                $slots = [];
                if ($start || $end) {
                    [, $cursor] = $calendar->plan($start ?: $end, $minutes, !$start, true);
                    $slots = $calendar->reservations();
                }
                if (!$id || !isset($people[$id]) || ($exclude && !isset($members[$id]))) {
                    continue;
                }
                $plan[$id]['name'] = trim($people[$id]['firstname'] . ' ' . $people[$id]['lastname']);
                $plan[$id]['projects'][$task['pid']] = $project;
                $plan[$id]['work'][] = [
                    'project' => $task['pid'], 'task' => $task['id'], 'slots' => $slots,
                    'conflict' => $start && $end && $cursor > $end,
                    'minutes' => $minutes, 'title' => $task['title'] . ($part['step'] ? ' / ' . $part['step'] : ''),
                ];
            }
        }
        foreach ($plan as $id => &$entry) {
            $entry['member'] = $people[$id];
        }
        return $plan;
    }

    public static function busy(array $plan): array
    {
        $busy = [];
        foreach ($plan as $id => $entry) {
            foreach ($entry['work'] as $work) {
                foreach ($work['slots'] as $day => $slots) {
                    foreach ($slots as $slot) {
                        $busy[$id][$day][] = $slot;
                    }
                }
            }
        }
        return $busy;
    }

    public static function week(array $plan, DateTimeImmutable $monday): array
    {
        $result = [];
        foreach ($plan as $id => $entry) {
            $calendars = [];
            foreach ($entry['projects'] as $project) {
                $calendars[] = new WorkCalendar($project, $entry['member']);
            }
            $available = $planned = $undated = 0;
            $conflicts = $projects = [];
            foreach ($entry['work'] as $work) {
                if (!$work['slots']) {
                    $undated += $work['minutes'];
                }
            }
            for ($i = 0; $i < 7; ++$i) {
                $day = $monday->modify("+$i days");
                $date = $day->format('Y-m-d');
                $capacity = $used = [];
                foreach ($calendars as $calendar) {
                    foreach ($calendar->slots($day) as [$from, $to]) {
                        $capacity += array_fill($from, $to - $from, true);
                    }
                }
                $available += count($capacity);
                foreach ($entry['work'] as $work) {
                    foreach ($work['slots'][$date] ?? [] as [$from, $to]) {
                        $name = $entry['projects'][$work['project']]['title'];
                        $projects[$work['project']] = $name;
                        $planned += $to - $from;
                        $range = array_fill($from, $to - $from, true);
                        if ($work['conflict'] || array_intersect_key($range, $used)) {
                            $conflicts[$work['task']] = $day->format('d.m.') . ' ' . $name . ' · ' . $work['title'];
                        }
                        $used += $range;
                    }
                }
            }
            $result[$id] = [
                'name' => $entry['name'], 'projects' => implode(', ', $projects), 'conflicts' => $conflicts,
                'available' => round($available / 60, 2), 'planned' => round($planned / 60, 2),
                'free' => round(($available - $planned) / 60, 2), 'undated' => round($undated / 60, 2),
                'percent' => $available ? round(100 * $planned / $available) : null,
            ];
        }
        return $result;
    }
}
