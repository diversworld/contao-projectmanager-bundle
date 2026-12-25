<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

use Contao\DataContainer;
use Contao\System;
use Doctrine\DBAL\Connection;

final class ActualDates
{
    public static function refresh(Connection $db, int $taskId, int $ignoreBooking = 0, int $ignoreStep = 0): void
    {
        $task = $db->fetchAssociative('SELECT progress,autoProgress FROM tl_project_task WHERE id=?', [$taskId]);
        if (!$task) {
            return;
        }

        $steps = $db->fetchAllAssociative('SELECT w.id,w.progress,w.plannedHours,w.status,
                MIN(b.workDate) AS firstDay,MAX(b.workDate) AS lastDay
            FROM tl_project_task_work w LEFT JOIN tl_project_time b
                ON b.pid=w.id AND b.workDate>0 AND b.tstamp>0 AND b.id<>?
            WHERE w.pid=? AND w.id<>? AND w.tstamp>0
            GROUP BY w.id,w.progress,w.plannedHours,w.status', [$ignoreBooking, $taskId, $ignoreStep]);
        $first = $last = 0;
        foreach ($steps as $step) {
            $start = (int)$step['firstDay'];
            $end = (int)$step['lastDay'];
            if ($start) {
                $first = $first ? min($first, $start) : $start;
                $last = max($last, $end);
            }
            $db->update('tl_project_task_work', [
                'actualStart' => $start,
                'actualEnd' => ProjectReport::progress([$step]) >= 100 ? $end : 0,
            ], ['id' => $step['id']]);
        }

        $progress = $task['autoProgress'] ? ProjectReport::progress($steps, (int)$task['progress']) : (int)$task['progress'];
        $db->update('tl_project_task', [
            'actualStart' => $first,
            'actualEnd' => $progress >= 100 ? $last : 0,
        ], ['id' => $taskId]);
    }

    public function saved(DataContainer $dc): void
    {
        $this->sync($dc, false);
    }

    public function deleted(DataContainer $dc): void
    {
        $this->sync($dc, true);
    }

    private function sync(DataContainer $dc, bool $delete): void
    {
        $db = System::getContainer()->get('doctrine')->getConnection();
        $id = (int)$dc->id;
        $task = match ($dc->table) {
            'tl_project_time' => $db->fetchOne('SELECT w.pid FROM tl_project_task_work w JOIN tl_project_time b ON b.pid=w.id WHERE b.id=?', [$id]),
            'tl_project_task_work' => $db->fetchOne('SELECT pid FROM tl_project_task_work WHERE id=?', [$id]),
            default => $id,
        };
        if ($task) {
            self::refresh($db, (int)$task, $delete && 'tl_project_time' === $dc->table ? $id : 0,
                $delete && 'tl_project_task_work' === $dc->table ? $id : 0);
        }
    }
}
