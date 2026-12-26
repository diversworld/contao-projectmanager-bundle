<?php

namespace Diversworld\ContaoProjectmanagerBundle\Controller\BackendModule;

use Contao\Input;
use Contao\System;
use Diversworld\ContaoProjectmanagerBundle\Model\ProjectModel;
use Diversworld\ContaoProjectmanagerBundle\CriticalPath;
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
        $id = (int)($data['selectedProjectId'] ?? 0);
        $data['navigation'] = $id ? \Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation::links($id) : '';

        /** @var Environment $twig */
        $twig = System::getContainer()->get('twig');

        $data['daysOff'] = [];
        if ($id && isset($data['ganttTasks'])) {
            $items = json_decode($data['ganttTasks'], true);
            $project = System::getContainer()->get('doctrine')->getConnection()->fetchAssociative('SELECT * FROM tl_project WHERE id=?', [$id]);
            if ($items && $project) {
                $calendar = new \Diversworld\ContaoProjectmanagerBundle\WorkCalendar($project);
                $day = new \DateTimeImmutable(min(array_column($items, 'start')));
                $last = new \DateTimeImmutable(max(array_column($items, 'end')));
                while ($day <= $last) {
                    if (!$calendar->slots($day)) {
                        $data['daysOff'][] = $day->format('Y-m-d');
                    }
                    $day = $day->modify('+1 day');
                }
            }
        }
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
                if (!$p->tstamp) {
                    continue;
                }
                $projects[] = [
                    'id'    => (int) $p->id,
                    'title' => (string) $p->title,
                ];
            }
        }

        // Wenn noch kein Projekt gewählt: Nur Auswahl rendern
        if (!in_array($selectedId, array_column($projects, 'id'), true)) {
            return [
                'projects'          => $projects,
                'selectedProjectId' => 0,
                'do'                => $do ?: 'project_gantt',
                'table'             => $table ?: '',
                'rt'                => $rt,
                'ganttTasks'        => json_encode([], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
            ];
        }

        $report = \Diversworld\ContaoProjectmanagerBundle\ProjectReport::load($selectedId);
        $db = System::getContainer()->get('doctrine')->getConnection();
        [$nodes, $edges] = (new ScheduleModule())->load($db, $selectedId, false);
        $parents = $durations = $ganttTasks = [];
        foreach ($edges as [$from, $to]) {
            $parents[$to][$from] = true;
        }
        foreach ($nodes as $key => $node) {
            if ('m' === $key[0]) {
                $durations[$key] = 0;
            } elseif ('t' === $key[0]) {
                $hours = $report['tasks'][$node['id']]['plannedHours'] ?: $nodes['p']['dailyHours'];
                $durations[$key] = $node['milestone'] ? 0 : (int)round(60 * $hours);
            }
        }
        $critical = CriticalPath::nodes($durations, $parents);
        foreach ($durations as $key => $duration) {
            $node = $nodes[$key];
            $start = (int)($node['milestoneDate'] ?? $node['startDate'] ?? 0);
            if (!$start) {
                continue;
            }
            $progress = 'm' === $key[0] ? ('Erledigt' === $node['status'] ? 100 : 0) : $report['tasks'][$node['id']]['progress'];
            $sources = array_filter(array_keys($parents[$key] ?? []), static fn($k) => !empty($nodes[$k]['startDate']) || !empty($nodes[$k]['milestoneDate']));
            $ganttTasks[] = [
                'id' => $key, 'name' => ($duration ? '' : '◆ ') . $node['title'],
                'start' => date('Y-m-d', $start), 'end' => date('Y-m-d', (int)(($node['endDate'] ?? 0) ?: $start)),
                'progress' => $progress, 'dependencies' => implode(',', $sources),
                'custom_class' => !$duration ? 'milestone' : (isset($critical[$key]) ? 'critical' : ''),
            ];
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
