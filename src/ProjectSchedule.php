<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

use DateTimeImmutable;
use DomainException;

final class ProjectSchedule
{
    private static function day(int $stamp): DateTimeImmutable
    {
        return (new DateTimeImmutable())->setTimestamp($stamp)->setTime(0, 0);
    }

    private static function days(int $from, int $to): int
    {
        return (int)self::day($from)->diff(self::day($to))->format('%r%a');
    }

    private static function move(int $stamp, int $days): int
    {
        return (new DateTimeImmutable())->setTimestamp($stamp)->modify(sprintf('%+d days', $days))->getTimestamp();
    }

    /** @return array<string, array<string, int>> New timestamps keyed by node, e.g. t12 or m3. */
    public function calculate(array $nodes, array $edges, string $direction, string $method, string $date): array
    {
        $anchor = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$anchor || $anchor->format('Y-m-d') !== $date || $anchor->getTimestamp() <= 0
            || !in_array($direction, ['start', 'end'], true) || !in_array($method, ['shift', 'network'], true)) {
            throw new DomainException('Bitte ein gültiges Datum und eine Planungsrichtung wählen.');
        }
        $back = 'end' === $direction;
        $field = $back ? 'endDate' : 'startDate';
        $result = [];
        $offsets = [];

        if ('shift' === $method) {
            $base = (int)$nodes['p'][$field];
            if (!$base) {
                throw new DomainException('Für das Verschieben muss der bisherige Bezugstermin im Projekt gesetzt sein.');
            }
            $offsets = array_fill_keys(array_keys($nodes), self::days($base, $anchor->getTimestamp()));
        } else {
            $result = $this->network($nodes, $edges, $anchor, $back);
            foreach ($result as $key => $values) {
                if ('t' === $key[0]) {
                    $previous = (int)($nodes[$key]['startDate'] ?: $nodes[$key]['endDate']);
                    if ($previous) {
                        $offsets[$key] = self::days($previous, $values['startDate']);
                    }
                }
            }
        }

        foreach ($nodes as $key => $node) {
            if (isset($result[$key])) {
                continue;
            }
            $parent = 'w' === $key[0] ? 't' . $node['pid'] : $key;
            foreach (['startDate', 'endDate', 'milestoneDate'] as $column) {
                if (!empty($node[$column])) {
                    if (!isset($offsets[$parent])) {
                        throw new DomainException('Für datierte Arbeitsschritte muss die zugehörige Aufgabe zuerst einen Termin erhalten.');
                    }
                    $result[$key][$column] = self::move((int)$node[$column], $offsets[$parent]);
                }
            }
        }
        foreach ($result as $values) {
            if (min($values) <= 0 || max($values) > 9999999999) {
                throw new DomainException('Ein berechneter Termin liegt außerhalb des unterstützten Zeitraums.');
            }
        }
        return $result;
    }

    private function network(array $nodes, array $edges, DateTimeImmutable $anchor, bool $back): array
    {
        $spans = $dependencies = $dates = [];
        $project = $nodes['p'];
        $calendars = [0 => new WorkCalendar($project)];
        $steps = [];
        foreach ($nodes as $key => $node) {
            if ('w' === $key[0] && (float)($node['plannedHours'] ?? 0) > 0) {
                $steps['t' . $node['pid']][$key] = (int)round(60 * (float)$node['plannedHours']);
            }
        }
        foreach ($nodes as $key => $node) {
            if (!in_array($key[0], ['m', 't'], true)) {
                continue;
            }
            $planned = (int)round(60 * (float)($node['plannedHours'] ?? 0));
            $sum = array_sum($steps[$key] ?? []);
            $spans[$key] = 'm' === $key[0] || !empty($node['milestone'])
                ? 0 : ($planned ?: ($sum ?: $calendars[0]->capacity));
            if ($sum > $spans[$key]) {
                throw new DomainException('Die Arbeitsschritte überschreiten die Planstunden der Aufgabe „' . $node['title'] . '“. Bitte Stunden anpassen oder 0 für die automatische Summe wählen.');
            }
            $dependencies[$key] = [];
        }
        if (!$spans) {
            throw new DomainException('Für die Neuberechnung wird mindestens eine Aufgabe oder ein Meilenstein benötigt.');
        }
        foreach ($edges as [$from, $to]) {
            if (!isset($spans[$from], $spans[$to])) {
                throw new DomainException('Eine Abhängigkeit verweist auf einen fehlenden oder projektfremden Termin.');
            }
            if ($back) {
                [$from, $to] = [$to, $from];
            }
            $dependencies[$to][$from] = true;
        }

        $first = PHP_INT_MAX;
        $last = 0;
        $origin = $anchor->setTime($back ? 23 : 0, $back ? 59 : 0)->getTimestamp();
        $bounds = [];
        while ($dependencies) {
            $count = count($dependencies);
            foreach ($dependencies as $key => $parents) {
                if (array_intersect_key($parents, $dependencies)) {
                    continue;
                }
                $limits = array_intersect_key($bounds, $parents);
                $cursor = $limits ? ($back ? min($limits) : max($limits)) : $origin;
                $owner = (int)($nodes[$key]['assigned_to'] ?? 0);
                $parts = $steps[$key] ?? [];
                $rest = $spans[$key] - array_sum($parts);
                if ($rest || !$parts) {
                    $parts[$key] = $rest;
                }
                $start = PHP_INT_MAX;
                $end = 0;
                foreach ($back ? array_reverse($parts, true) : $parts as $part => $minutes) {
                    $id = (int)($nodes[$part]['member'] ?? 0) ?: $owner;
                    $calendars[$id] ??= new WorkCalendar($project, $project['calendars'][$id] ?? []);
                    if (!$minutes && $limits) {
                        $from = $to = $cursor;
                    } else {
                        [$from, $to] = $calendars[$id]->plan($cursor, $minutes, $back, $id > 0);
                    }
                    if ($part !== $key) {
                        $dates[$part] = ['startDate' => $from, 'endDate' => $to];
                    }
                    $cursor = $back ? $from : $to;
                    $start = min($start, $from);
                    $end = max($end, $to);
                }
                $bounds[$key] = $cursor;
                $dates[$key] = 'm' === $key[0]
                    ? ['milestoneDate' => $start]
                    : ['startDate' => $start, 'endDate' => $end];
                $first = min($first, $start);
                $last = max($last, $end);
                unset($dependencies[$key]);
            }
            if ($count === count($dependencies)) {
                throw new DomainException('Die Abhängigkeiten bilden einen Kreis. Bitte Vorgänger und Nachfolger prüfen.');
            }
        }
        $dates['p'] = ['startDate' => $first, 'endDate' => $last];
        return $dates;
    }
}
