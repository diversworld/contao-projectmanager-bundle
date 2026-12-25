<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

use Doctrine\DBAL\Connection;

final class MemberProjects
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function overview(int $member, int $lockTask = 0): array
    {
        if ($member <= 0) {
            return [];
        }

        $now = time();
        $sql = "SELECT p.id projectId,p.title projectTitle,p.projectStatus,p.leader,p.deputy,
                t.id,t.title,t.description,t.assigned_to,t.startDate,t.endDate,t.progress,t.autoProgress,t.milestone
            FROM tl_project p JOIN tl_project_task t ON t.pid=p.id
            WHERE p.published=1 AND t.published=1 AND p.tstamp>0 AND t.tstamp>0
            AND p.start+0<=:now AND (p.stop='' OR p.stop+0>:now)
            AND t.start+0<=:now AND (t.stop='' OR t.stop+0>:now)
            AND (p.leader=:member OR p.deputy=:member OR t.assigned_to=:member OR EXISTS
                (SELECT 1 FROM tl_project_task_work w WHERE w.pid=t.id AND w.member=:member AND w.tstamp>0))";
        $params = ['member' => $member, 'now' => $now];
        if ($lockTask) {
            $sql .= ' AND t.id=:task';
            $params['task'] = $lockTask;
        }
        $tasks = $this->db->fetchAllAssociative($sql . ' ORDER BY p.title,t.startDate+0,t.id' . ($lockTask ? ' FOR UPDATE' : ''), $params);
        if (!$tasks) {
            return [];
        }

        $ids = implode(',', array_map('intval', array_column($tasks, 'id')));
        $steps = $history = $projects = [];
        foreach ($this->db->fetchAllAssociative("SELECT id,pid,title,member,status,progress,plannedHours,description,instructions
            FROM tl_project_task_work WHERE pid IN ($ids) AND tstamp>0 ORDER BY sorting,id" . ($lockTask ? ' FOR UPDATE' : '')) as $step) {
            $steps[$step['pid']][] = $step;
        }
        if (!$lockTask) {
            foreach ($this->db->fetchAllAssociative("SELECT b.pid,b.workDate,b.hours,b.notes FROM tl_project_time b
                JOIN tl_project_task_work w ON w.id=b.pid WHERE w.pid IN ($ids) AND b.member=? AND b.tstamp>0
                ORDER BY b.workDate DESC,b.id DESC", [$member]) as $entry) {
                $history[$entry['pid']][] = $entry;
            }
        }

        foreach ($tasks as $task) {
            $pid = $task['projectId'];
            $projects[$pid] ??= ['title' => $task['projectTitle'], 'status' => $task['projectStatus'], 'tasks' => [], 'hours' => 0];
            $manager = in_array($member, [(int)$task['leader'], (int)$task['deputy']], true);
            $owner = (int)$task['assigned_to'] === $member;
            $open = !in_array($task['projectStatus'], ['Abgeschlossen', 'Abgebrochen', 'Pausiert'], true) && !$task['milestone'];
            $children = $steps[$task['id']] ?? [];
            $task['plannedHours'] = array_sum(array_column($children, 'plannedHours'));
            if ($task['autoProgress']) {
                $task['progress'] = ProjectReport::progress($children, (int)$task['progress']);
            }
            $task['steps'] = [];
            if (!$children && $owner) {
                $children[] = ['id' => 0, 'member' => $member, 'title' => 'Meine Arbeit', 'progress' => $task['progress'],
                    'status' => '', 'description' => '', 'instructions' => '', 'plannedHours' => 0];
            }
            foreach ($children as $step) {
                $mine = (int)$step['member'] === $member || (!$step['member'] && $owner);
                if (!$mine && !$manager && !$owner) {
                    continue;
                }
                $step['editable'] = $mine && $open;
                $step['progress'] = ProjectReport::progress([$step]);
                $step['entries'] = $history[$step['id']] ?? [];
                $step['hours'] = array_sum(array_column($step['entries'], 'hours'));
                $projects[$pid]['hours'] += $step['hours'];
                $task['steps'][$step['id']] = $step;
            }
            $task['manual'] = !$task['autoProgress'] && $owner;
            $projects[$pid]['tasks'][$task['id']] = $task;
        }

        foreach ($projects as &$project) {
            $project['progress'] = ProjectReport::progress($project['tasks']);
            $dates = [];
            foreach ($project['tasks'] as $task) {
                foreach (['startDate', 'endDate'] as $field) {
                    if ($task[$field]) {
                        $dates[] = (int)$task[$field];
                    }
                }
            }
            $project['from'] = $dates ? min($dates) : 0;
            $project['to'] = $dates ? max($dates) : 0;
        }

        return $projects;
    }

    public function book(int $member, array $input): void
    {
        $taskId = (int)($input['task'] ?? 0);
        $stepId = (int)($input['step'] ?? -1);
        $hours = str_replace(',', '.', trim($input['hours'] ?? ''));
        $note = trim($input['note'] ?? '');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $input['day'] ?? '');
        $progress = filter_var($input['progress'] ?? null, FILTER_VALIDATE_INT);
        if (!$date || $date->format('Y-m-d') !== $input['day'] || $date > new \DateTimeImmutable('today') || $date->getTimestamp() <= 0
            || !preg_match('/^\d{1,2}(\.\d{1,2})?$/D', $hours) || (float)$hours <= 0 || (float)$hours > 24
            || '' === $note || mb_strlen($note) > 2000 || $progress === false || $progress < 0 || $progress > 100 || $taskId <= 0) {
            throw new \DomainException('Bitte Datum, Stunden, Arbeitsbericht und Fortschritt prüfen.');
        }

        $this->db->transactional(function (Connection $db) use ($member, $taskId, $stepId, $hours, $note, $date, $progress, $input): void {
            $projects = $this->overview($member, $taskId);
            $task = reset($projects)['tasks'][$taskId] ?? null;
            $step = $task['steps'][$stepId] ?? null;
            if (empty($step['editable']) || (int)($input['previous'] ?? -1) !== $step['progress']) {
                throw new \DomainException('Die Aufgabe wurde geändert oder ist nicht mehr verfügbar. Bitte neu laden.');
            }
            $data = ['tstamp' => time(), 'progress' => $progress, 'status' => 100 === $progress ? 'Erledigt' :
                (isset($input['blocked']) ? 'Blockiert' : 'In Bearbeitung')];
            if (!$stepId) {
                $db->insert('tl_project_task_work', $data + ['pid' => $taskId, 'title' => 'Meine Arbeit', 'member' => $member, 'priority' => 'Normal']);
                $stepId = (int)$db->lastInsertId();
            } else {
                $db->update('tl_project_task_work', $data, ['id' => $stepId]);
            }
            if ($task['manual']) {
                $total = filter_var($input['total'] ?? null, FILTER_VALIDATE_INT);
                if (false === $total || $total < 0 || $total > 100 || (int)($input['oldTotal'] ?? -1) !== (int)$task['progress']) {
                    throw new \DomainException('Bitte den aktuellen Aufgabenfortschritt prüfen.');
                }
                $db->update('tl_project_task', ['progress' => $total, 'tstamp' => time()], ['id' => $taskId]);
            }
            $db->insert('tl_project_time', ['pid' => $stepId, 'member' => $member, 'hours' => $hours, 'workDate' => $date->getTimestamp(),
                'tstamp' => time(), 'notes' => $note]);
        });
    }
}
