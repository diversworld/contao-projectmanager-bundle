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
                t.id,t.title,t.description,t.assigned_to,t.startDate,t.endDate,t.actualStart,t.actualEnd,t.progress,t.autoProgress,t.plannedHours,t.milestone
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
        foreach ($this->db->fetchAllAssociative("SELECT id,pid,title,member,status,progress,plannedHours,description,instructions,startDate,endDate,actualStart,actualEnd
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
            $task['plannedHours'] = (float)$task['plannedHours'] ?: array_sum(array_column($children, 'plannedHours'));
            if ($task['autoProgress']) {
                $task['progress'] = ProjectReport::progress($children, (int)$task['progress']);
            }
            $task['steps'] = [];
            if (!$children && $owner) {
                $children[] = ['id' => 0, 'member' => $member, 'title' => 'Meine Arbeit', 'progress' => $task['progress'],
                    'startDate' => 0, 'endDate' => 0, 'actualStart' => 0, 'actualEnd' => 0,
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
            $task['canEditContent'] = $owner && $open;
            $task['revision'] = hash('sha256', serialize([$task['title'], $task['description']]));
            $text = preg_replace('~<br\s*/?>\r?\n?|</(?:p|li|div)>~i', "\n", (string)$task['description']);
            $task['plainDescription'] = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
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

    public function worklist(int $member): array
    {
        $projects = $this->overview($member);
        foreach ($projects as $id => &$project) {
            $project['open'] = $project['late'] = $project['blocked'] = 0;
            foreach ($project['tasks'] as $key => &$task) {
                $task['steps'] = array_filter($task['steps'], static fn($step) => $step['editable']);
                if (!$task['steps'] && !$task['canEditContent']) {
                    unset($project['tasks'][$key]);
                    continue;
                }
                $pending = array_filter($task['steps'], static fn($step) => $step['progress'] < 100);
                $task['done'] = !$pending && (($task['steps'] && !$task['manual']) || $task['progress'] >= 100);
                if ($task['done']) {
                    unset($project['tasks'][$key]);
                    continue;
                }
                $task['late'] = !$task['done'] && $task['endDate'] && (int)$task['endDate'] < time();
                $task['blocked'] = in_array('Blockiert', array_column($pending, 'status'), true);
                ++$project['open'];
                $project['late'] += (int)$task['late'];
                $project['blocked'] += (int)$task['blocked'];
            }
            unset($task);
            if (!$project['tasks']) {
                unset($projects[$id]);
                continue;
            }
            uasort($project['tasks'], static fn($a, $b) => [$a['done'], (int)($a['endDate'] ?: PHP_INT_MAX), $a['id']]
                <=> [$b['done'], (int)($b['endDate'] ?: PHP_INT_MAX), $b['id']]
            );
        }

        return $projects;
    }

    public function dashboard(bool $includeCompleted = false): array
    {
        $status = $includeCompleted ? "IN ('Planung', 'Aktiv', 'Abgeschlossen')" : "IN ('Planung', 'Aktiv')";

        return $this->summaries("p.projectStatus $status", []);
    }

    public function myProjects(int $member): array
    {
        if ($member <= 0) {
            return [];
        }

        return $this->summaries("(p.leader=:member OR p.deputy=:member OR EXISTS (
            SELECT 1 FROM tl_project_task t WHERE t.pid=p.id AND t.tstamp>0 AND t.published=1
            AND t.start+0<=:now AND (t.stop='' OR t.stop+0>:now)
            AND (t.assigned_to=:member OR EXISTS (
                SELECT 1 FROM tl_project_task_work w WHERE w.pid=t.id AND w.member=:member AND w.tstamp>0
            ))
        ))", ['member' => $member]);
    }

    private function summaries(string $filter, array $params): array
    {
        $now = time();
        $projects = $this->db->fetchAllAssociativeIndexed("SELECT p.id,p.title,p.projectStatus AS status,p.startDate,p.endDate
            FROM tl_project p WHERE p.published=1 AND p.tstamp>0
            AND p.start+0<=:now AND (p.stop='' OR p.stop+0>:now) AND $filter
            ORDER BY p.endDate='' ASC,p.endDate+0,p.title,p.id", $params + ['now' => $now]);
        if (!$projects) {
            return [];
        }

        // Only project-level aggregates leave this method.
        $ids = implode(',', array_map('intval', array_keys($projects)));
        $rows = $this->db->fetchAllAssociative("SELECT t.pid,t.id,t.progress,t.autoProgress,t.plannedHours,t.endDate,
                w.id stepId,w.plannedHours stepHours,w.status,w.progress stepProgress
            FROM tl_project_task t LEFT JOIN tl_project_task_work w ON w.pid=t.id AND w.tstamp>0
            WHERE t.pid IN ($ids) AND t.published=1 AND t.tstamp>0
            AND t.start+0<=? AND (t.stop='' OR t.stop+0>?)", [$now, $now]);
        $tasks = $steps = [];
        foreach ($rows as $row) {
            $tasks[$row['pid']][$row['id']] = $row;
            if ($row['stepId']) {
                $steps[$row['id']][] = ['progress' => $row['stepProgress'], 'status' => $row['status'], 'plannedHours' => $row['stepHours']];
            }
        }
        foreach ($projects as $id => &$project) {
            $all = $tasks[$id] ?? [];
            $project['complete'] = $project['late'] = 0;
            foreach ($all as $key => &$task) {
                $children = $steps[$key] ?? [];
                unset($task['status']);
                $task['plannedHours'] = (float)$task['plannedHours'] ?: array_sum(array_column($children, 'plannedHours'));
                if ($task['autoProgress']) {
                    $task['progress'] = ProjectReport::progress($children, (int)$task['progress']);
                }
                if ($task['progress'] >= 100) {
                    ++$project['complete'];
                } elseif ($task['endDate'] && (int)$task['endDate'] < time()) {
                    ++$project['late'];
                }
            }
            unset($task);
            $project['total'] = count($all);
            $project['progress'] = ProjectReport::progress($all);
        }

        return $projects;
    }

    public function editTask(int $member, array $input): void
    {
        $id = (int)($input['task'] ?? 0);
        $title = trim($input['title'] ?? '');
        $description = trim(str_replace("\r\n", "\n", $input['description'] ?? ''));
        if ($id <= 0 || $title === '' || mb_strlen($title) > 255 || !isset($input['description'])) {
            throw new \DomainException('Bitte einen Aufgabentitel mit maximal 255 Zeichen eingeben.');
        }

        $this->db->transactional(function (Connection $db) use ($member, $id, $title, $description, $input): void {
            $projects = $this->overview($member, $id);
            $task = reset($projects)['tasks'][$id] ?? null;
            if (empty($task['canEditContent'])) {
                throw new \DomainException('Diese Aufgabe ist nicht mehr zur Bearbeitung freigegeben.');
            }
            if (!hash_equals($task['revision'], $input['revision'] ?? '')) {
                throw new \DomainException('Die Aufgabe wurde inzwischen geändert. Bitte den aktuellen Inhalt prüfen.');
            }

            $changes = ['title' => $title, 'tstamp' => time()];
            if ($description !== $task['plainDescription']) {
                $html = nl2br(htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
                if (strlen($html) > 65535) {
                    throw new \DomainException('Die Aufgabenbeschreibung ist zu lang.');
                }
                $changes['description'] = $html;
            }
            $db->update('tl_project_task', $changes, ['id' => $id, 'assigned_to' => $member]);
        });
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
            ActualDates::refresh($db, $taskId);
        });
    }
}
