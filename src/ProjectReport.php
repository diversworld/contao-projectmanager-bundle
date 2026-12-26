<?php

namespace Diversworld\ContaoProjectmanagerBundle;

use Contao\System;
use Contao\CoreBundle\Security\ContaoCorePermissions;

final class ProjectReport
{
    public static function progress(array $rows, int $fallback = 0): int
    {
        if (!$rows) {
            return $fallback;
        }

        $sum = $weight = 0;
        $weighted = array_sum(array_column($rows, 'plannedHours')) > 0;
        foreach ($rows as $row) {
            $hours = $weighted ? (float)$row['plannedHours'] : 1;
            $weight += $hours;
            $sum += $hours * (('Erledigt' === ($row['status'] ?? '')) ? 100 : (int)$row['progress']);
        }

        return (int)round($sum / $weight);
    }

    public static function load(int $id): array
    {
        $db = System::getContainer()->get('doctrine')->getConnection();
        $project = $db->fetchAssociative("SELECT p.*, CONCAT(m.firstname,' ',m.lastname) AS manager FROM tl_project p LEFT JOIN tl_member m ON p.leader=m.id WHERE p.id=?", [$id]);
        if (!$project) {
            return [];
        }

        $steps = [];
        foreach ($db->fetchAllAssociative('SELECT w.id,w.pid,w.title,w.status,w.progress,w.plannedHours,w.startDate,w.endDate,
            COALESCE((SELECT SUM(b.hours) FROM tl_project_time b WHERE b.pid=w.id AND b.tstamp>0),0) AS actual
            FROM tl_project_task_work w JOIN tl_project_task t ON t.id=w.pid
            WHERE t.pid=? AND w.tstamp>0 ORDER BY w.sorting,w.id', [$id]) as $step) {
            $step['progress'] = self::progress([$step]);
            $steps[$step['pid']][] = $step;
        }

        $tasks = [];
        foreach ($db->fetchAllAssociative('SELECT id,title,progress,autoProgress,plannedHours,endDate FROM tl_project_task WHERE pid=? AND tstamp>0', [$id]) as $task) {
            $children = $steps[$task['id']] ?? [];
            $task['steps'] = $children;
            $task['plannedHours'] = (float)$task['plannedHours'] ?: array_sum(array_column($children, 'plannedHours'));
            $task['actual'] = array_sum(array_column($children, 'actual'));
            if ($task['autoProgress']) {
                $task['progress'] = self::progress($children, (int)$task['progress']);
            }
            $tasks[$task['id']] = $task;
        }

        $actual = array_sum(array_column($tasks, 'actual'));
        $report = ['tasks' => $tasks, 'actual' => $actual, 'plan' => $project['plannedHours'],
            'manager' => $project['manager'], 'status' => $project['projectStatus'], 'progress' => self::progress($tasks)];
        $security = System::getContainer()->get('security.helper');
        if ($security->isGranted(ContaoCorePermissions::USER_CAN_EDIT_FIELD_OF_TABLE, 'tl_project::budget')
            && $security->isGranted(ContaoCorePermissions::USER_CAN_EDIT_FIELD_OF_TABLE, 'tl_project::hourlyRate')) {
            $report['finance'] = self::finance($actual, $project);
        }

        return $report;
    }

    public static function finance(float $actual, array $project): array
    {
        $cost = round($actual * $project['hourlyRate'], 2);
        $budget = (float)$project['budget'];

        return [
            'budget' => $budget,
            'currency' => $project['currency'],
            'cost' => $cost,
            'remaining' => round($budget - $cost, 2),
            'percent' => $budget > 0 ? round(100 * $cost / $budget, 2) : null,
        ];
    }
}
