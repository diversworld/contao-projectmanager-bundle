<?php

namespace Diversworld\ContaoProjectmanagerBundle\Controller\BackendModule;

use Contao\Input;
use Contao\System;
use Diversworld\ContaoProjectmanagerBundle\Model\ProjectModel;
use Diversworld\ContaoProjectmanagerBundle\Model\TaskModel;
use Contao\CoreBundle\Controller\AbstractBackendController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Twig\Environment;

#[Route(path: '%contao.backend.route_prefix%/project-gantt', name: ProjectGanttModule::class, defaults: ['_scope' => 'backend'])]
class ProjectGanttModule extends AbstractBackendController
{
    public function generate(): string
    {
        // Legacy/BackendModule-Kompatibilität (String)
        $data = $this->buildTemplateData();

        /** @var Environment $twig */
        $twig = System::getContainer()->get('twig');

        return $twig->render('@DiversworldContaoProjectmanager/be_project_gantt.html.twig', $data);
        //return $Twig->render('be_project_gantt.html.twig.old', $data);
    }

    private function buildTemplateData(): array
    {
        $do    = (string) Input::get('do');
        $table = (string) Input::get('table');

        // Projekt-ID aus mehreren möglichen Parametern (id bevorzugt)
        $selectedId = 0;
        foreach (['id', 'project', 'pid'] as $param) {
            $val = (int) (Input::get($param) ?: 0);
            if ($val > 0) {
                $selectedId = $val;
                break;
            }
        }

        // CSRF-Token für das Template bereitstellen (Twig nutzt {{ rt }})
        $tokenManager = System::getContainer()->get('contao.csrf.token_manager');
        $rt = method_exists($tokenManager, 'getDefaultTokenValue')
            ? (string) $tokenManager->getDefaultTokenValue()
            : (string) $tokenManager->getToken('contao_csrf_token')->getValue();

        // Projekte für die Auswahl (Menü-Aufruf oder Wechsel)
        $projects = [];
        if (null !== ($all = ProjectModel::findAll())) {
            foreach ($all as $p) {
                $projects[] = [
                    'id'    => (int) $p->id,
                    'title' => (string) $p->title,
                ];
            }
        }

        // Wenn noch kein Projekt gewählt: Nur Auswahl rendern
        if ($selectedId <= 0 && !empty($projects)) {
            return [
                'projects'          => $projects,
                'selectedProjectId' => 0,
                'do'                => $do ?: 'project_gantt',
                'table'             => $table ?: '',
                'rt'                => $rt,
                'ganttTasks'        => json_encode([], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
            ];
        }

        // Tasks für das gewählte Projekt
        $tasks = null;
        if ($selectedId > 0) {
            $tasks = TaskModel::findBy('pid', $selectedId);
        }

        $criticalIds = [];
        try {
            if (method_exists(TaskModel::class, 'calculateCriticalPath')) {
                $ref = new \ReflectionMethod(TaskModel::class, 'calculateCriticalPath');
                $criticalIds = $ref->getNumberOfParameters() > 0
                    ? (array) TaskModel::calculateCriticalPath($selectedId)
                    : (array) TaskModel::calculateCriticalPath();
            }
        } catch (\Throwable $e) {
            $criticalIds = [];
        }

        $report = \Diversworld\ContaoProjectmanagerBundle\ProjectReport::load($selectedId);
        $ganttTasks = [];
        $db = System::getContainer()->get('doctrine')->getConnection();
        // Frappe erwartet die Vorgänger am Ziel des Pfeils.
        $milestoneSources = [];
        foreach ($db->fetchAllAssociative(
            'SELECT DISTINCT d.milestoneSuccessor, t.id FROM tl_project_task_dependency d
             JOIN tl_project_task t ON t.id=d.pid
             WHERE t.pid=? AND t.startDate>0 AND d.milestoneSuccessor>0 ORDER BY t.id',
            [$selectedId]
        ) as $edge) {
            $milestoneSources[$edge['milestoneSuccessor']][] = $edge['id'];
        }
        foreach ($db->fetchAllAssociative('SELECT id,title,milestoneDate,status FROM tl_project_milestone WHERE pid=? AND tstamp>0 AND milestoneDate>0', [$selectedId]) as $milestone) {
            $date = date('Y-m-d', (int)$milestone['milestoneDate']);
            $ganttTasks[] = ['id' => 'm' . $milestone['id'], 'name' => '◆ ' . $milestone['title'], 'start' => $date, 'end' => $date,
                'progress' => 'Erledigt' === $milestone['status'] ? 100 : 0, 'dependencies' => implode(',', $milestoneSources[$milestone['id']] ?? []), 'custom_class' => 'milestone'];
        }
        if (Input::get('steps')) {
            foreach ($report['tasks'] ?? [] as $parent) {
                foreach ($parent['steps'] as $step) {
                    if (!$step['startDate']) {
                        continue;
                    }
                    $ganttTasks[] = ['id' => 'w' . $step['id'], 'name' => $parent['title'] . ' › ' . $step['title'],
                        'start' => date('Y-m-d', (int)$step['startDate']),
                        'end' => date('Y-m-d', (int)($step['endDate'] ?: $step['startDate'])),
                        'progress' => $step['progress'], 'dependencies' => '', 'custom_class' => 'work'];
                }
            }
        }

        if ($tasks) {
            foreach ($tasks as $task) {
                if (empty($task->startDate)) {
                    continue;
                }

                $isMilestone = !empty($task->milestone);
                $start = (int) $task->startDate;
                $end   = (int) $task->endDate ?: $start;

                if ($isMilestone) {
                    $end = $start + 86400; // +1 Tag für Milestone-Rendering
                }

                // Dependencies extrahieren
                $dependencies = [];
                try {
                    if (method_exists($task, 'getDependencies')) {
                        $dependencies = $task->getDependencies();
                    }
                } catch (\Throwable $e) {
                    $dependencies = [];
                }

                if (is_string($dependencies)) {
                    $unser = @unserialize($dependencies);
                    $dependencies = ($unser !== false || $dependencies === 'b:0;') ? $unser : [];
                }
                if (!is_array($dependencies)) {
                    $dependencies = [$dependencies];
                }
                $dependencies = implode(',', array_filter(array_map('strval', $dependencies)));

                $isCritical = in_array((int) $task->id, $criticalIds, true);

                $ganttTasks[] = [
                    'id'           => (string) $task->id,
                    'name'         => (string) $task->title,
                    'start'        => date('Y-m-d', $start),
                    'end'          => date('Y-m-d', $end),
                    'progress' => $isMilestone ? 100 : (int)($report['tasks'][$task->id]['progress'] ?? $task->progress ?? 0),
                    'dependencies' => $dependencies,
                    'custom_class' => $isMilestone ? 'milestone' : ($isCritical ? 'critical' : ''),
                ];
            }
        }

        // Sortierung: Datum, Meilenstein, Name
        usort($ganttTasks, static function (array $a, array $b): int {
            $aStart = strtotime($a['start']);
            $bStart = strtotime($b['start']);
            if ($aStart === $bStart) {
                $aMilestone = ($a['custom_class'] ?? '') === 'milestone';
                $bMilestone = ($b['custom_class'] ?? '') === 'milestone';
                if ($aMilestone !== $bMilestone) {
                    return $aMilestone ? -1 : 1;
                }
                return strcmp($a['name'], $b['name']);
            }
            return $aStart <=> $bStart;
        });

        return [
            'report' => $report,
            'steps' => (bool)Input::get('steps'),
            'projects'          => $projects,
            'selectedProjectId' => $selectedId,
            'do'                => $do ?: 'project_gantt',
            'table'             => $table ?: '',
            'rt'                => $rt,
            'ganttTasks'        => json_encode(
                $ganttTasks,
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
            ),
        ];
    }
}
