<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle\DataContainer;

use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\DataContainer;
use Contao\CoreBundle\DataContainer\RecordLabel;
use Contao\System;
use Diversworld\ContaoProjectmanagerBundle\GermanHolidays;
use Diversworld\ContaoProjectmanagerBundle\ProjectReport;
use Twig\Markup;

final class ProjectNavigation
{
    public function project(array $row): string|RecordLabel
    {
        $info = self::summary($row);
        $title = array_shift($info);
        $lines = [];
        foreach ($info as $label => $value) {
            $lines[] = htmlspecialchars($label . ' ' . $value);
        }
        $html = '<strong>' . htmlspecialchars($title) . '</strong><br>' . implode(' · ', array_slice($lines, 0, 2))
            . '<br>' . implode(' · ', array_slice($lines, 2)) . '<br>' . self::links((int)$row['id']);

        // Contao 6 escapes plain labels. Contao 5.7 expects the HTML string.
        return class_exists(RecordLabel::class) ? RecordLabel::fromHtml($html) : $html;
    }

    public static function summary(array $p): array
    {
        $r = ProjectReport::load((int)$p['id']);
        $done = $late = 0;
        foreach ($r['tasks'] as $t) {
            if ($t['progress'] >= 100) {
                ++$done;
            } elseif ($t['endDate'] && (int)$t['endDate'] < time()) {
                ++$late;
            }
        }
        $lang = $GLOBALS['TL_LANG']['pm'];
        $milestones = System::getContainer()->get('doctrine')->getConnection()->fetchFirstColumn(
            'SELECT status FROM tl_project_milestone WHERE tstamp>0 AND pid=?', [$p['id']]
        );
        $info = [
            $lang['project'] => trim($p['projectNumber'] . ' ' . $p['title']) . ' · ' . $p['projectStatus'],
            $lang['lead'] => $r['manager'] ?: '–',
            $lang['period'] => self::period($p),
            $lang['tasks'] => $done . '/' . count($r['tasks']) . ' · ' . $r['progress'] . ' % · ' . $late . ' ' . $lang['late'],
            $lang['milestones'] => count(array_filter($milestones, static fn($s) => in_array($s, ['Erledigt', '2', 'Done'], true))) . '/' . count($milestones),
            $lang['hours'] => $r['actual'] . ' / ' . $r['plan'] . ' h',
        ];
        if (isset($r['finance'])) {
            $f = $r['finance'];
            $info['Budget'] = $f['cost'] . ' / ' . $f['budget'] . ' ' . $f['currency'] . ($f['remaining'] < 0 ? ' · ' . $lang['over'] : '');
        }
        return $info;
    }

    private static function period(array $p): string
    {
        $format = static fn($v) => $v ? date('d.m.Y H:i', (int)$v) : '–';
        return $format($p['startDate']) . ' – ' . $format($p['endDate']);
    }

    public static function links(int $id): Markup
    {
        $items = [];
        foreach ([
                     ['project_collection', []],
                     ['project_overview', ['project' => $id]],
                     ['project_collection', ['table' => 'tl_project_task', 'id' => $id], 'project_tasks'],
                     ['project_collection', ['table' => 'tl_project_milestone', 'id' => $id], 'project_milestones'],
                     ['project_collection', ['key' => 'schedule', 'id' => $id], 'schedule'],
                     ['project_gantt', ['id' => $id], 'gantt'],
                     ['project_times', ['project' => $id]],
                     ['project_resources', []],
                 ] as $entry) {
            [$module, $params] = $entry;
            if ($url = self::url($module, $params)) {
                $name = $entry[2] ?? $module;
                $label = $GLOBALS['TL_LANG']['MOD'][$name][0] ?? ($GLOBALS['TL_LANG']['pm'][$name] ?? $name);
                $items[] = '<a class="tl_submit" href="' . htmlspecialchars($url) . '">' . htmlspecialchars($label) . '</a>';
            }
        }
        return new Markup('<nav style="display:flex;flex-wrap:wrap;gap:.4rem;margin:.5rem 0">' . implode('', $items) . '</nav>', 'UTF-8');
    }

    public static function url(string $module, array $params = []): ?string
    {
        $container = System::getContainer();
        if (!$container->get('security.helper')->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, $module)) {
            return null;
        }
        return $container->get('router')->generate('contao_backend', ['do' => $module] + $params + [
                'rt' => $container->get('contao.csrf.token_manager')->getDefaultTokenValue(),
            ]);
    }

    public function header(array $fields, DataContainer $dc): array
    {
        $db = System::getContainer()->get('doctrine')->getConnection();
        $id = (int)$dc->id;
        $lang = $GLOBALS['TL_LANG']['pm'];
        $context = [];
        if ('tl_project_time' === $dc->table) {
            $step = $db->fetchAssociative('SELECT * FROM tl_project_task_work WHERE id=?', [$id]);
            if (!$step) {
                return $fields;
            }
            $context[$lang['step']] = $step['title'] . ' · ' . $step['status'] . ' · ' . self::period($step);
            $context[$lang['bookings']] = (float)$db->fetchOne('SELECT SUM(hours) FROM tl_project_time WHERE pid=? AND tstamp>0', [$id]) . ' / ' . $step['plannedHours'] . ' h';
            $id = (int)$step['pid'];
        }
        if (!in_array($dc->table, ['tl_project_task', 'tl_project_milestone'], true)) {
            $task = $db->fetchAssociative("SELECT t.*,CONCAT(m.firstname,' ',m.lastname) person FROM tl_project_task t LEFT JOIN tl_member m ON m.id=t.assigned_to WHERE t.id=?", [$id]);
            if (!$task) {
                return $fields;
            }
            $id = (int)$task['pid'];
            $t = ProjectReport::load($id)['tasks'][$task['id']] ?? null;
            if ($t) {
                $context[$lang['task']] = $task['title'] . ' · ' . $task['person'] . ' · ' . self::period($task) . ' · ' . $t['progress'] . ' %';
                $context[$lang['steps']] = count(array_filter($t['steps'], static fn($s) => $s['progress'] >= 100)) . ' / ' . count($t['steps']);
                $context[$lang['actual']] = self::period(['startDate' => $task['actualStart'], 'endDate' => $task['actualEnd']]);
                $context[$lang['effort']] = $t['actual'] . ' / ' . $t['plannedHours'] . ' h · ' . max(0, $t['plannedHours'] - $t['actual']) . ' h ' . $lang['free'];
            }
        }
        $p = $db->fetchAssociative("SELECT p.*, CONCAT(m.firstname,' ',m.lastname) deputyName FROM tl_project p LEFT JOIN tl_member m ON m.id=p.deputy WHERE p.id=?", [$id]);
        if (!$p) {
            return $fields;
        }
        $days = \Contao\StringUtil::deserialize($p['workDays'], true);
        $week = array_map(static fn($d) => $lang['days'][(int)$d - 1] ?? '', $days);
        return $context + self::summary($p) + [
                $lang['deputy'] => $p['deputyName'] ?: '–',
                $lang['calendar'] => implode(', ', $week) . ' · ' . $p['workStart'] . '–' . $p['workEnd'] . ' · ' . $p['dailyHours'] . ' h · ' . (GermanHolidays::REGIONS[$p['holidayRegion']] ?? ''),
                $lang['links'] => self::links($id),
            ];
    }
}
