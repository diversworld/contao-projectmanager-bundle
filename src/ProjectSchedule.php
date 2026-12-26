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
        foreach ($nodes as $key => $node) {
            if (!in_array($key[0], ['m', 't'], true)) {
                continue;
            }
            $start = (int)($node['startDate'] ?? 0);
            $end = (int)($node['endDate'] ?? 0);
            if ($start && $end && $end < $start) {
                throw new DomainException('Ungültiger Zeitraum bei ' . $node['title']);
            }
            $spans[$key] = $start && $end && empty($node['milestone']) ? self::days($start, $end) : 0;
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

        // Calculate earliest starts or latest finishes, preserving the local time across DST changes.
        $offsets = [];
        while ($dependencies) {
            $count = count($dependencies);
            foreach ($dependencies as $key => $parents) {
                if (array_intersect_key($parents, $dependencies)) {
                    continue;
                }
                $offset = 0;
                foreach ($parents as $parent => $_) {
                    $offset = max($offset, $offsets[$parent] + $spans[$parent] + 1);
                }
                $offsets[$key] = $offset;
                unset($dependencies[$key]);
            }
            if ($count === count($dependencies)) {
                throw new DomainException('Die Abhängigkeiten bilden einen Kreis. Bitte Vorgänger und Nachfolger prüfen.');
            }
        }

        $first = PHP_INT_MAX;
        $last = 0;
        foreach ($offsets as $key => $offset) {
            $node = $nodes[$key];
            $startDay = $back ? -$offset - $spans[$key] : $offset;
            $day = $anchor->modify(sprintf('%+d days', $startDay));
            if ('m' === $key[0]) {
                $start = $end = $day->getTimestamp();
                $dates[$key] = ['milestoneDate' => $start];
            } else {
                $startTime = $node['startDate'] ? date('H:i:s', (int)$node['startDate']) : '09:00:00';
                $endTime = $node['endDate'] ? date('H:i:s', (int)$node['endDate']) : '17:00:00';
                $start = $day->modify($startTime)->getTimestamp();
                $end = $day->modify('+' . $spans[$key] . ' days')->modify($endTime)->getTimestamp();
                if (!empty($node['milestone'])) {
                    $end = $start;
                } elseif ($end < $start) {
                    throw new DomainException('Bitte beide Uhrzeiten für ' . $node['title'] . ' ergänzen.');
                }
                $dates[$key] = ['startDate' => $start, 'endDate' => $end];
            }
            $first = min($first, $start);
            $last = max($last, $end);
        }
        $dates['p'] = ['startDate' => $first, 'endDate' => $last];
        return $dates;
    }
}
