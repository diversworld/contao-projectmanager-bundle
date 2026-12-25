<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle\Model;

use Contao\Model;

class TaskModel extends Model
{
    protected static $strTable = 'tl_project_task';

    /**
     * Alle direkten Vorgänger dieser Task
     *
     * @return TaskModel[]
     */
    public function getPredecessors(): array
    {
        $deps = ProjectTaskDependencyModel::findBy(['pid=?'], [$this->id]);
        if (!$deps) {
            return [];
        }

        $tasks = [];
        while ($deps->next()) {
            if (!$deps->predecessor) {
                continue;
            }
            $task = self::findByPk($deps->predecessor);
            if ($task) {
                $tasks[] = $task;
            }
        }
        return $tasks;
    }

    /**
     * Gibt ein Array von Vorgänger-IDs zurück (für Frappe Gantt)
     */
    public function getDependencies(): array
    {
        $deps = [];
        foreach ($this->getPredecessors() as $pred) {
            $deps[] = (string) $pred->id;
        }
        $db = \Contao\System::getContainer()->get('doctrine')->getConnection();
        foreach ($db->fetchFirstColumn('SELECT m.id FROM tl_project_task_dependency d JOIN tl_project_milestone m ON m.id=d.milestonePredecessor WHERE d.pid=? AND m.pid=? AND m.tstamp>0 AND m.milestoneDate>0', [$this->id, $this->pid]) as $id) {
            $deps[] = 'm'.$id;
        }
        return array_values(array_unique($deps));
    }

    /**
     * Berechnet die Gesamtdauer vom Projektstart bis zu dieser Task
     */
    public function getPathDuration(array $visited = []): int
    {
        if (isset($visited[$this->id])) {
            return 0;
        }
        $visited[$this->id] = true;
        $duration = max(1, (int) ceil(((int) $this->endDate - (int) $this->startDate) / 86400)); // Dauer in Tagen
        $maxPredecessorDuration = 0;

        $predecessors = \Contao\StringUtil::deserialize($this->predecessor, true);

        foreach ($predecessors as $pid) {
            if (!ctype_digit((string) $pid)) {
                continue;
            }
            $task = self::findByPk($pid);
            if ($task) {
                $predecessorDuration = $task->getPathDuration($visited);
                $maxPredecessorDuration = max($maxPredecessorDuration, $predecessorDuration);
            }
        }

        return $duration + $maxPredecessorDuration;
    }

    /**
     * Berechnet IDs aller Tasks auf dem kritischen Pfad (ohne DB-Update!)
     *
     * @return int[]
     */
    public static function calculateCriticalPath(): array
    {
        $tasks = self::findAll();
        if (!$tasks) {
            return [];
        }

        $durations = [];
        foreach ($tasks as $task) {
            $durations[$task->id] = $task->getPathDuration();
        }

        $maxDuration = max($durations);
        return array_keys(array_filter($durations, fn($d) => $d === $maxDuration));
    }
}
