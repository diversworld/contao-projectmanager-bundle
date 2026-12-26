<?php

namespace Diversworld\ContaoProjectmanagerBundle\DataContainer;

use Contao\DataContainer;
use Contao\DC_Table;
use Contao\System;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Diversworld\ContaoProjectmanagerBundle\ProjectReport;
use Doctrine\DBAL\Connection;

final class Planning
{
    public static function member(): array
    {
        return ['inputType' => 'select', 'foreignKey' => "tl_member.CONCAT(firstname, ' ', lastname)",
            'eval' => ['chosen' => true, 'includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql' => 'int unsigned NOT NULL default 0'];
    }

    public static function amount(bool $restricted = false): array
    {
        return ['inputType' => 'text', 'exclude' => $restricted, 'default' => '0.00',
            'eval' => ['mandatory' => true, 'tl_class' => 'w50'],
            'save_callback' => [[self::class, 'decimal']], 'sql' => 'decimal(12,2) NOT NULL default 0.00'];
    }

    public function decimal($value, DataContainer $dc): string
    {
        $number = str_replace(',', '.', trim((string)$value));
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $number) || ('tl_project_time' === $dc->table && (float)$number <= 0)) {
            throw new \InvalidArgumentException('Bitte einen gültigen Betrag mit bis zu zwei Nachkommastellen eingeben. Buchungen müssen positiv sein.');
        }

        return $number;
    }

    public function dailyHours($value, DataContainer $dc): string
    {
        $hours = $this->decimal($value, $dc);
        try {
            new \Diversworld\ContaoProjectmanagerBundle\WorkCalendar([
                'workStart' => (string)\Contao\Input::post('workStart'),
                'workEnd' => (string)\Contao\Input::post('workEnd'),
                'dailyHours' => $hours,
            ]);
        } catch (\DomainException $e) {
            throw new \InvalidArgumentException($e->getMessage());
        }
        return $hours;
    }

    public function endDate($value, DataContainer $dc)
    {
        if ($value && (int)$value < (int)$dc->activeRecord->startDate) {
            throw new \InvalidArgumentException('Das Ende liegt vor dem Beginn.');
        }

        return $value;
    }

    public static function choice(array $options): array
    {
        return ['inputType' => 'select', 'options' => $options, 'default' => $options[0],
            'eval' => ['tl_class' => 'w50'], 'sql' => "varchar(32) NOT NULL default ''"];
    }

    public static function child(string $parent, string $palette): array
    {
        $integer = ['sql' => 'int unsigned NOT NULL default 0'];

        return [
            'config' => ['dataContainer' => DC_Table::class, 'ptable' => $parent, 'enableVersioning' => true,
                'sql' => ['keys' => ['id' => 'primary', 'pid,sorting' => 'index']]],
            'list' => [
                'sorting' => ['mode' => DataContainer::MODE_PARENT, 'fields' => ['sorting'], 'headerFields' => ['title'],
                    'child_record_callback' => [self::class, 'row']],
                'operations' => ['edit', 'cut', 'delete', 'show'],
            ],
            'palettes' => ['default' => $palette],
            'fields' => ['id' => ['sql' => 'int unsigned NOT NULL auto_increment'], 'pid' => $integer,
                'sorting' => $integer, 'tstamp' => $integer, 'member' => self::member()],
        ];
    }

    public static function addTracking(array &$dca): void
    {
        foreach (['actualStart' => 'Ist-Beginn', 'actualEnd' => 'Ist-Ende'] as $key => $label) {
            $dca['fields'][$key] = [
                'label' => [$label, 'Automatisch aus den gebuchten Arbeitstagen berechnet.'],
                'exclude' => false,
                'input_field_callback' => [self::class, 'actualDate'],
                'eval' => ['doNotCopy' => true, 'rgxp' => 'date'],
                'sql' => 'int unsigned NOT NULL default 0',
            ];
        }
        $dca['fields']['workReports'] = [
            'label' => ['Arbeitsberichte', ''],
            'exclude' => false,
            'eval' => ['doNotShow' => true, 'doNotCopy' => true],
            'input_field_callback' => [self::class, 'reports'],
        ];
    }

    private function db(): Connection
    {
        return System::getContainer()->get('doctrine')->getConnection();
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function person(int $id): string
    {
        if (!$id) {
            return 'Nicht zugewiesen';
        }
        $name = $this->db()->fetchOne("SELECT TRIM(CONCAT(firstname, ' ', lastname)) FROM tl_member WHERE id=?", [$id]);

        return $this->escape($name ?: 'Mitglied #' . $id);
    }

    private function date($value, bool $withTime = false): string
    {
        return $value ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', (int)$value) : 'offen';
    }

    public function actualDate(DataContainer $dc): string
    {
        $label = 'actualStart' === $dc->field ? 'Ist-Beginn' : 'Ist-Ende';
        return '<div class="widget w50"><h3>' . $label . '</h3>' . $this->date($dc->activeRecord->{$dc->field} ?? 0) . '</div>';
    }

    private function mayReadReports(): bool
    {
        return System::getContainer()->get('security.helper')->isGranted(
            ContaoCorePermissions::USER_CAN_EDIT_FIELD_OF_TABLE, 'tl_project_time::notes'
        );
    }

    public function reports(DataContainer $dc): string
    {
        if (!$this->mayReadReports()) {
            return '';
        }
        $field = 'tl_project_task' === $dc->table ? 'w.pid' : 'w.id';
        $rows = $this->db()->fetchAllAssociative("SELECT b.*,w.title FROM tl_project_time b
            JOIN tl_project_task_work w ON w.id=b.pid WHERE $field=? AND b.tstamp>0
            ORDER BY b.workDate DESC,b.id DESC", [$dc->id]);
        $out = '<div class="widget clr"><h3>Arbeitsberichte (' . count($rows) . ')</h3>';
        foreach ($rows as $row) {
            $out .= '<div style="padding:.6rem 0"><b>' . $this->escape($row['title']) . '</b><br>' . $this->row($row) . '</div>';
        }
        return $out . '</div>';
    }

    private function hours(float $value): string
    {
        return number_format($value, 2, ',', '.') . ' h';
    }

    private function card(array $row, int $percent, string $info, string $details): string
    {
        $late = $row['endDate'] && (int)$row['endDate'] < time() && $percent < 100;
        $color = $late ? '#bb4b26' : ($percent >= 100 ? '#248457' : '#397bb5');
        $planned = $this->date($row['startDate'], true) . ' – ' . $this->date($row['endDate'], true);
        $actual = empty($row['actualStart']) ? 'Noch nicht begonnen'
            : $this->date($row['actualStart']) . ' – ' . ($row['actualEnd'] ? $this->date($row['actualEnd']) : 'laufend');

        return '<div style="border-left:3px solid ' . $color . ';padding:4px 12px;line-height:1.7;overflow-wrap:anywhere">'
            . '<strong>' . $this->escape($row['title']) . '</strong> · ' . $info
            . ($late ? ' · <strong style="color:' . $color . '">Überfällig</strong>' : '')
            . '<br><progress style="accent-color:' . $color . ';width:9rem" max="100" value="' . $percent . '"></progress> '
            . $percent . ' % · ' . $details
            . '<br>Plan: ' . $planned . ' &nbsp; · &nbsp; Ist: ' . $actual . '</div>';
    }

    public function task(array $row): string
    {
        $steps = $this->db()->fetchAllAssociative('SELECT w.progress,w.status,w.plannedHours,
            (SELECT SUM(b.hours) FROM tl_project_time b WHERE b.pid=w.id AND b.tstamp>0) actual
            FROM tl_project_task_work w WHERE w.pid=? AND w.tstamp>0', [$row['id']]);
        $percent = $row['autoProgress'] ? ProjectReport::progress($steps, (int)$row['progress']) : (int)$row['progress'];
        $lang = $GLOBALS['TL_LANG']['tl_project_task'] ?? [];
        $priority = $lang['taskPriority'][$row['priority']] ?? $row['priority'];
        $status = $lang['taskStatus'][$row['status']] ?? $row['status'];
        $done = count(array_filter($steps, static fn($step) => ProjectReport::progress([$step]) >= 100));
        $details = $done . '/' . count($steps) . ' Schritte erledigt · Ist/Soll: '
            . $this->hours(array_sum(array_column($steps, 'actual'))) . ' / ' . $this->hours((float)$row['plannedHours'] ?: array_sum(array_column($steps, 'plannedHours')));

        $relations = $this->db()->fetchAllAssociative('SELECT d.* FROM tl_project_task_dependency d WHERE d.pid=? AND d.tstamp>0 ORDER BY d.sorting,d.id', [$row['id']]);
        if ($relations) {
            $labels = array_map([new Dependencies(), 'label'], $relations);
            $details .= '<br>' . implode(' · ', array_filter($labels));
        }
        return $this->card($row, $percent, $this->person((int)$row['assigned_to']) . ' · '
            . $this->escape($status . ' · Priorität ' . $priority), $details);
    }

    public function milestone(array $row): string
    {
        $db = $this->db();
        $tasks = ProjectReport::load((int)$row['pid'])['tasks'] ?? [];
        $ids = $db->fetchFirstColumn('SELECT task_id FROM tl_project_milestone_task WHERE milestone_id=?', [$row['id']]);
        $assigned = array_intersect_key($tasks, array_flip($ids));
        $done = count(array_filter($assigned, static fn($task) => $task['progress'] >= 100));
        $sources = $db->fetchFirstColumn('SELECT DISTINCT pid FROM tl_project_task_dependency WHERE milestoneSuccessor=? AND tstamp>0', [$row['id']]);
        $pending = count(array_filter(array_intersect_key($tasks, array_flip($sources)), static fn($task) => $task['progress'] < 100));
        $lang = $GLOBALS['TL_LANG']['pm'];
        $finished = in_array($row['status'], ['Erledigt', 'Done', '2'], true);
        $late = $row['milestoneDate'] && (int)$row['milestoneDate'] < time() && !$finished;
        $percent = $finished ? 100 : ProjectReport::progress($assigned);
        return '<strong>◆ ' . $this->escape($row['title']) . '</strong> · ' . $this->date($row['milestoneDate'], true)
            . ($late ? ' · <strong class="tl_red">' . $lang['late'] . '</strong>' : '')
            . '<br>' . $this->person((int)$row['responsible']) . ' · ' . $this->escape($row['status'] ?: '–')
            . ' · ' . $lang['priority'] . ' ' . $this->escape($row['priority'] ?: '–')
            . ' · ' . $done . '/' . count($assigned) . ' ' . $lang['tasks'] . ' · ' . $percent . ' %'
            . ($pending && !$finished ? ' · ' . $lang['blocked'] . ' (' . $pending . ')' : '');
    }

    public function row(array $row): string
    {
        if (isset($row['hours'])) {
            $text = $this->date($row['workDate']) . ' · ' . $this->person((int)$row['member']) . ' · ' . $this->hours((float)$row['hours']);
            if ($this->mayReadReports() && !empty($row['notes'])) {
                $text .= '<br>' . nl2br($this->escape($row['notes']));
            }
            return $text;
        }

        $stats = $this->db()->fetchAssociative('SELECT SUM(hours) actual,COUNT(*) bookings FROM tl_project_time WHERE pid=? AND tstamp>0', [$row['id']]);
        $details = 'Ist/Soll: ' . $this->hours((float)$stats['actual']) . ' / ' . $this->hours((float)$row['plannedHours'])
            . ' · ' . $stats['bookings'] . ' Buchungen';
        return $this->card($row, ProjectReport::progress([$row]), $this->person((int)$row['member'])
            . ' · ' . $this->escape($row['status'] . ' · Priorität ' . $row['priority']), $details);
    }
}
