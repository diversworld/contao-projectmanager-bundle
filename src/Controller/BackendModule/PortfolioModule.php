<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle\Controller\BackendModule;

use Contao\Controller;
use Contao\Input;
use Contao\CoreBundle\Exception\RedirectResponseException;
use Contao\System;
use DateTimeImmutable;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation as Nav;
use Diversworld\ContaoProjectmanagerBundle\ProjectReport;
use Diversworld\ContaoProjectmanagerBundle\ResourcePlan;

final class PortfolioModule
{
    public function generate(): string
    {
        $container = System::getContainer();
        $db = $container->get('doctrine')->getConnection();
        Controller::loadLanguageFile('modules');
        Controller::loadLanguageFile('tl_project_task');
        $lang = $GLOBALS['TL_LANG']['pm'];
        $module = (string)Input::get('do');
        $view = substr($module, 8);
        $sidebar = in_array($view, ['tasks', 'milestones'], true);
        $post = $container->get('request_stack')->getCurrentRequest()?->request;
        if ($sidebar && 'tl_filters' === $post?->get('FORM_SUBMIT')) {
            $params = ['do' => $module];
            if (!$post->has('filter_reset')) {
                foreach (['project', 'state', 'priority', 'member', 'visibility', 'issue', 'milestone', 'q'] as $key) {
                    $value = trim((string)$post->get('pm_' . $key));
                    if ('' !== $value) {
                        $params[$key] = $value;
                    }
                }
            }
            throw new RedirectResponseException($container->get('router')->generate('contao_backend', $params));
        }
        $projects = $db->fetchAllAssociativeIndexed('SELECT id,title,projectStatus,projectNumber,startDate,endDate FROM tl_project WHERE tstamp>0 ORDER BY title');
        $pid = 'resources' === $view ? 0 : (int)Input::get('project');
        $people = $db->fetchAllKeyValue("SELECT id,CONCAT(firstname,' ',lastname) FROM tl_member ORDER BY lastname,firstname");
        $filters = $rows = $alerts = $stats = [];
        $date = static fn($v) => $v ? date('d.m.Y H:i', (int)$v) : '–';
        $week = DateTimeImmutable::createFromFormat('!Y-m-d', (string)Input::get('week')) ?: new DateTimeImmutable('today');
        $week = $week->modify('monday this week');
        $today = time();
        $reports = [];
        $selected = $pid ? array_intersect_key($projects, [$pid => true]) : $projects;
        $resources = [];
        if (in_array($view, ['resources', 'overview'], true)) {
            $resources = ResourcePlan::week(ResourcePlan::load($db), $week);
            foreach ($resources as $id => &$person) {
                $person['url'] = Nav::url('member', ['act' => 'edit', 'id' => $id]);
            }
            unset($person);
        }
        if ('overview' === $view) {
            foreach ($selected as $id => $p) {
                $r = $reports[$id] = ProjectReport::load($id);
                $stats[$p['projectStatus']] = ($stats[$p['projectStatus']] ?? 0) + 1;
                $finance = $r['finance'] ?? null;
                $warning = $finance && $finance['percent'] >= 80;
                $rows[] = [
                    'title' => trim($p['projectNumber'] . ' ' . $p['title']), 'url' => Nav::url('project_collection', ['table' => 'tl_project_task', 'id' => $id]),
                    'person' => $r['manager'], 'period' => $date($p['startDate']) . ' – ' . $date($p['endDate']),
                    'state' => $p['projectStatus'], 'hours' => $r['actual'] . ' / ' . $r['plan'], 'progress' => $r['progress'],
                    'warning' => $warning ? $lang['budgetWarning'] . ' ' . $finance['percent'] . ' %' : '',
                    'links' => Nav::links($id),
                ];
            }
        }
        if (in_array($view, ['tasks', 'milestones', 'overview'], true)) {
            $blocked = $db->fetchFirstColumn("SELECT DISTINCT pid FROM tl_project_task_work WHERE tstamp>0 AND status='Blockiert'");
            $pending = [];
            foreach ($db->fetchAllAssociative('SELECT d.milestoneSuccessor milestone,t.pid,t.id FROM tl_project_task_dependency d
                JOIN tl_project_task t ON t.id=d.pid WHERE d.tstamp>0 AND d.milestoneSuccessor>0 AND t.tstamp>0') as $edge) {
                if (isset($selected[$edge['pid']])) {
                    $reports[$edge['pid']] ??= ProjectReport::load((int)$edge['pid']);
                    if (($reports[$edge['pid']]['tasks'][$edge['id']]['progress'] ?? 100) < 100) {
                        $pending[$edge['milestone']] = true;
                    }
                }
            }
            $assignments = [];
            foreach ($db->fetchAllAssociative('SELECT a.task_id,m.id,m.title FROM tl_project_milestone_task a JOIN tl_project_milestone m ON m.id=a.milestone_id WHERE m.tstamp>0') as $a) {
                $assignments[$a['task_id']][$a['id']] = $a['title'];
            }
            foreach (['tasks' => 'tl_project_task', 'milestones' => 'tl_project_milestone'] as $kind => $table) {
                if ('overview' !== $view && $view !== $kind) {
                    continue;
                }
                $task = 'tasks' === $kind;
                $order = $task ? 'endDate' : 'milestoneDate';
                foreach ($db->fetchAllAssociative("SELECT * FROM $table WHERE tstamp>0 ORDER BY $order+0,id") as $item) {
                    $id = (int)$item['pid'];
                    if (!isset($selected[$id])) {
                        continue;
                    }
                    $key = (int)$item['id'];
                    $reports[$id] ??= ProjectReport::load($id);
                    $detail = $task ? ($reports[$id]['tasks'][$key] ?? []) : [];
                    $progress = $task ? (int)($detail['progress'] ?? 0) : (in_array($item['status'], ['Erledigt', 'Done', '2'], true) ? 100 : 0);
                    $deadline = (int)$item[$order];
                    $member = (int)$item[$task ? 'assigned_to' : 'responsible'];
                    $state = $task ? ($GLOBALS['TL_LANG']['tl_project_task']['taskStatus'][$item['status']] ?? $item['status']) : $item['status'];
                    $priority = $GLOBALS['TL_LANG']['tl_project_task']['taskPriority'][$item['priority']] ?? $item['priority'];
                    $flags = [];
                    if ($progress < 100) {
                        if ($deadline && $deadline < $today) {
                            $flags['late'] = $lang['late'];
                        }
                        if ($task ? in_array($key, $blocked) : isset($pending[$key])) {
                            $flags['blocked'] = $lang['blocked'];
                        }
                        if ($deadline >= $today && $deadline <= strtotime('+7 days')) {
                            $flags['soon'] = $lang['soon'];
                        }
                    }
                    $row = [
                        'project' => $selected[$id]['title'], 'title' => $item['title'], 'state' => $state,
                        'person' => $people[$member] ?? '–', 'progress' => $progress,
                        'period' => ($task ? $date($item['startDate']) . ' – ' : '') . $date($deadline),
                        'hours' => $task ? ($detail['actual'] ?? 0) . ' / ' . ($detail['plannedHours'] ?? 0) : '',
                        'priority' => $priority, 'warning' => implode(' · ', $flags),
                        'url' => Nav::url('project_collection', ['table' => $table, 'act' => 'edit', 'id' => $key]),
                        'child' => Nav::url('project_collection', $task ? ['table' => 'tl_project_task_work', 'id' => $key] : ['table' => $table, 'id' => $id]),
                    ];
                    if ('overview' === $view) {
                        if ($flags && in_array($selected[$id]['projectStatus'], ['Aktiv', 'Planung'], true)) {
                            $alerts[] = $row;
                        }
                        continue;
                    }
                    $tags = ['state' => $state, 'priority' => $priority, 'member' => (string)$member,
                        'visibility' => $item['published'] ? $lang['published'] : $lang['hidden']];
                    foreach ($tags as $name => $value) {
                        $filters[$name][$value] = 'member' === $name ? ($people[$member] ?? '–') : $value;
                    }
                    if (!$member) {
                        $flags['unassigned'] = $lang['unassigned'];
                    }
                    if (!$deadline || ($task && !$item['startDate'])) {
                        $flags['undated'] = $lang['undated'];
                    }
                    if ($task && (float)($detail['plannedHours'] ?? 0) <= 0) {
                        $flags['noHours'] = $lang['noHours'];
                    }
                    $filters['issue'] = ($filters['issue'] ?? []) + $flags;
                    if ($task) {
                        $filters['milestone'] = ($filters['milestone'] ?? []) + ($assignments[$key] ?? []);
                    }
                    foreach ($tags as $name => $value) {
                        if (strlen((string)Input::get($name)) && (string)Input::get($name) !== (string)$value) {
                            continue 2;
                        }
                    }
                    if (Input::get('issue') && !isset($flags[Input::get('issue')])) {
                        continue;
                    }
                    if ($task && Input::get('milestone') && !isset($assignments[$key][Input::get('milestone')])) {
                        continue;
                    }
                    $rows[] = $row;
                }
            }
        }
        if ('times' === $view) {
            $sql = 'SELECT b.id,b.member,b.hours,b.workDate,w.title step,t.title,t.pid FROM tl_project_time b
                JOIN tl_project_task_work w ON w.id=b.pid JOIN tl_project_task t ON t.id=w.pid
                WHERE b.tstamp>0 AND w.tstamp>0 AND t.tstamp>0 ORDER BY b.workDate DESC,b.id DESC';
            foreach ($db->fetchAllAssociative($sql) as $b) {
                if (!isset($selected[$b['pid']])) {
                    continue;
                }
                $filters['member'][$b['member']] = $people[$b['member']] ?? '–';
                if (strlen((string)Input::get('member')) && (int)Input::get('member') !== (int)$b['member']) {
                    continue;
                }
                $rows[] = [
                    'project' => $selected[$b['pid']]['title'], 'title' => $b['title'] . ' / ' . $b['step'],
                    'person' => $people[$b['member']] ?? '–', 'period' => date('d.m.Y', (int)$b['workDate']),
                    'hours' => $b['hours'], 'url' => Nav::url('project_collection', ['table' => 'tl_project_time', 'act' => 'edit', 'id' => $b['id']]),
                ];
            }
        }
        $query = trim((string)Input::get('q'));
        if ($query !== '') {
            $rows = array_filter($rows, static fn($r) => mb_stripos($r['title'] . ' ' . ($r['project'] ?? '') . ' ' . $r['person'], $query) !== false);
        }
        $values = [];
        foreach ($filters as $name => $_) {
            $values[$name] = (string)Input::get($name);
        }
        $menus = [];
        $active = '' !== $query;
        $operations = '';
        if ($sidebar) {
            $operations = (string)$container->get('contao.data_container.global_operations_builder')
                ->initialize('tasks' === $view ? 'tl_project_task' : 'tl_project_milestone')
                ->addFilterButton();
            $choices = ['project' => array_column($projects, 'title', 'id')] + $filters;
            foreach ($choices as $key => $options) {
                if (!$options) {
                    continue;
                }
                $current = (string)Input::get($key);
                $selected = '' !== $current;
                $active = $active || $selected;
                $items = [['value' => '', 'label' => $lang['all'], 'selected' => !$selected]];
                foreach ($options as $value => $label) {
                    $items[] = ['value' => $value, 'label' => $label, 'selected' => $current === (string)$value];
                }
                $menus[] = ['name' => 'pm_' . $key, 'placeholder' => $lang[$key], 'active' => $selected, 'options' => $items];
            }
        }
        return $container->get('twig')->render('@DiversworldContaoProjectmanager/be_portfolio.html.twig', [
            'sidebar' => $sidebar, 'menus' => $menus, 'active' => $active, 'operations' => $operations,
            'module' => $module, 'view' => $view, 'projects' => $projects, 'pid' => $pid, 'lang' => $lang,
            'rows' => $rows, 'stats' => $stats, 'alerts' => $alerts, 'people' => $resources, 'query' => $query,
            'week' => $week, 'filters' => $filters, 'values' => $values, 'reset' => Nav::url($module),
            'navigation' => $pid && isset($projects[$pid]) ? Nav::links($pid) : '',
        ]);
    }
}
