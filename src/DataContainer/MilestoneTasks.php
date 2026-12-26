<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle\DataContainer;

use Contao\DataContainer;
use Contao\Database;
use Contao\Input;
use Contao\StringUtil;

final class MilestoneTasks
{
    /**
     * Aufgaben aus der Pivot-Tabelle laden.
     */
    public function loadTasksFromPivot($value, DataContainer $dc): array
    {
        if (!$dc->id) {
            return [];
        }

        $db = Database::getInstance()
            ->prepare('SELECT task_id FROM tl_project_milestone_task WHERE milestone_id=?')
            ->execute($dc->id);

        $tasks = [];
        while ($db->next()) {
            $tasks[] = $db->task_id;
        }

        return $tasks;
    }

    /**
     * Aufgaben in die Pivot-Tabelle speichern.
     */
    public function saveTasksToPivot($value, DataContainer $dc): string
    {
        $value = array_intersect(StringUtil::deserialize($value, true), array_keys($this->getTaskOptionsForProject($dc)));

        if ($dc->id) {
            // Bestehende Einträge löschen
            Database::getInstance()
                ->prepare('DELETE FROM tl_project_milestone_task WHERE milestone_id=?')
                ->execute($dc->id);

            // Neue Einträge hinzufügen
            foreach ($value as $taskId) {
                Database::getInstance()
                    ->prepare('INSERT INTO tl_project_milestone_task (milestone_id, task_id) VALUES (?, ?)')
                    ->execute($dc->id, $taskId);
            }
        }

        return serialize($value);
    }

    public function getTaskOptionsForProject(DataContainer $dc): array
    {
        // Milestone-PID (Projekt-ID) ermitteln – robust für Neu- und Bearbeitungsfall
        $pid = 0;

        if ($dc->activeRecord && (int)$dc->activeRecord->pid > 0) {
            $pid = (int)$dc->activeRecord->pid;
        } elseif ((int)Input::get('pid') > 0) {
            $pid = (int)Input::get('pid');
        }

        // Fallback: ohne PID keine Optionen
        if ($pid <= 0) {
            return [];
        }

        $options = [];
        $db = Database::getInstance()
            ->prepare('SELECT id, title FROM tl_project_task WHERE pid=? ORDER BY title')
            ->execute($pid);

        while ($db->next()) {
            $options[$db->id] = $db->title;
        }

        return $options;
    }
}
