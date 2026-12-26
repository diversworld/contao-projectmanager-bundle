<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle\DataContainer;

use Contao\DataContainer;
use Contao\StringUtil;
use Contao\System;
use Doctrine\DBAL\Connection;

final class Dependencies
{
    private function db(): Connection
    {
        return System::getContainer()->get('doctrine')->getConnection();
    }

    public function options(DataContainer $dc): array
    {
        $task = (int)($dc->activeRecord->pid ?? 0);
        $project = (int)$this->db()->fetchOne('SELECT pid FROM tl_project_task WHERE id=?', [$task]);

        if (!$project) {
            return [];
        }

        if (in_array($dc->field, ['milestonePredecessor', 'milestoneSuccessor'], true)) {
            return $this->db()->fetchAllKeyValue('SELECT id,title FROM tl_project_milestone WHERE pid=? AND tstamp>0 ORDER BY title', [$project]);
        }

        return $this->db()->fetchAllKeyValue('SELECT id,title FROM tl_project_task WHERE pid=? AND id<>? AND tstamp>0 ORDER BY title', [$project, $task]);
    }

    public function label(array $row): string
    {
        $labels = [];
        foreach (['predecessor' => 'Vorgänger', 'milestonePredecessor' => 'Meilenstein als Vorgänger', 'successor' => 'Nachfolger', 'milestoneSuccessor' => 'Meilenstein als Nachfolger'] as $field => $label) {
            if (empty($row[$field])) {
                continue;
            }
            $table = in_array($field, ['milestonePredecessor', 'milestoneSuccessor'], true) ? 'tl_project_milestone' : 'tl_project_task';
            $title = $this->db()->fetchOne("SELECT title FROM $table WHERE id=?", [$row[$field]]);
            $labels[] = $label . ' · ' . htmlspecialchars((string)($title ?: '#' . $row[$field]), ENT_QUOTES);
        }

        return implode(' / ', $labels);
    }

    public function save(DataContainer $dc): void
    {
        $this->sync((int)$dc->id, false);
    }

    public function delete(DataContainer $dc): void
    {
        $this->sync((int)$dc->id, true);
    }

    private function sync(int $id, bool $deleting): void
    {
        $db = $this->db();
        $task = (int)$db->fetchOne('SELECT pid FROM tl_project_task_dependency WHERE id=?', [$id]);
        if (!$task) {
            return;
        }

        $before = $after = [];
        foreach ($db->fetchAllAssociative('SELECT * FROM tl_project_task_dependency WHERE pid=? AND id<>? ORDER BY sorting,id', [$task, $deleting ? $id : 0]) as $row) {
            if ($row['predecessor']) {
                $before[] = (string)$row['predecessor'];
            }
            if ($row['milestonePredecessor']) {
                $before[] = 'm' . $row['milestonePredecessor'];
            }
            if ($row['milestoneSuccessor']) {
                $after[] = 'm' . $row['milestoneSuccessor'];
            }
            if ($row['successor']) {
                $after[] = (string)$row['successor'];
            }
        }
        $db->update('tl_project_task', [
            'predecessor' => $before ? serialize(array_values(array_unique($before))) : null,
            'successor' => $after ? serialize(array_values(array_unique($after))) : null,
            'tstamp' => time(),
        ], ['id' => $task]);
    }

    public function saveDependencies(DataContainer $dc): void
    {
        $this->updateTask((int)$dc->id, $dc->activeRecord->predecessor, $dc->activeRecord->successor);
    }

    public function updateTask(int $task, $before, $after): void
    {
        $desired = [];
        foreach (['predecessor' => $before, 'successor' => $after] as $field => $values) {
            $milestoneField = 'milestone' . ucfirst($field);
            $desired[$field] = [];
            $desired[$milestoneField] = [];
            foreach (StringUtil::deserialize($values, true) as $key) {
                $key = (string)$key;
                if (preg_match('/^m([1-9]\d*)$/D', $key, $match)) {
                    $desired[$milestoneField][(int)$match[1]] = true;
                } elseif (ctype_digit($key) && (int)$key > 0 && (int)$key !== $task) {
                    $desired[$field][(int)$key] = true;
                }
            }
        }

        $this->db()->transactional(function (Connection $db) use ($task, $desired): void {
            $table = 'tl_project_task_dependency';
            foreach ($db->fetchAllAssociative("SELECT * FROM $table WHERE pid=? FOR UPDATE", [$task]) as $row) {
                $keep = false;
                $changes = [];
                foreach ($desired as $field => $ids) {
                    if (isset($ids[$row[$field]])) {
                        unset($desired[$field][$row[$field]]);
                        $keep = true;
                    } elseif ($row[$field]) {
                        $changes[$field] = 0;
                    }
                }
                if (!$keep) {
                    $db->delete($table, ['id' => $row['id']]);
                } elseif ($changes || !$row['tstamp']) {
                    $db->update($table, $changes + ['tstamp' => time()], ['id' => $row['id']]);
                }
            }
            foreach ($desired as $field => $ids) {
                foreach (array_keys($ids) as $id) {
                    $db->insert($table, ['pid' => $task, 'tstamp' => time(), $field => $id]);
                }
            }
        });
    }
}
