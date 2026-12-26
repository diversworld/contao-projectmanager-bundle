<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

use DateTimeImmutable;
use DomainException;

final class WorkCalendar
{
    public readonly int $capacity;
    private int $opening;
    private int $pause;
    private array $days;

    private array $week = [];
    private array $absences;
    private string $region;
    private array $holidays = [];

    public function __construct(array $project, array $member = [])
    {
        $this->reserved = $member['busy'] ?? [];
        $days = $project['workDays'] ?? range(1, 5);
        if (is_string($days)) {
            $days = @unserialize($days, ['allowed_classes' => false]);
        }
        $this->days = is_array($days) ? array_intersect(range(1, 7), $days) : [];
        $this->opening = self::minutes($project['workStart'] ?? '08:00');
        $window = self::minutes($project['workEnd'] ?? '17:00') - $this->opening;
        $this->capacity = (int)round(60 * (float)($project['dailyHours'] ?? 8));
        $this->pause = $window - $this->capacity;
        if (!$this->days || $this->capacity < 1 || $this->pause < 0) {
            throw new DomainException('Bitte Arbeitstage wählen und positive Tagesstunden innerhalb der Arbeitszeit angeben.');
        }
        $this->region = $project['holidayRegion'] ?? 'DE';
        $this->absences = array_merge(
            Availability::ranges((string)($project['extraDaysOff'] ?? '')),
            Availability::ranges((string)($member['pmVacation'] ?? ''))
        );
        foreach (range(1, 7) as $day) {
            $slots = Availability::intervals($member['pmDay' . $day] ?? '');
            if ($slots) {
                $this->week[$day] = $slots;
            }
        }
        if (!$this->week) {
            $middle = $this->opening + intdiv($this->capacity, 2);
            foreach ($this->days as $day) {
                $this->week[$day] = [[$this->opening, $middle], [$middle + $this->pause, $this->opening + $window]];
            }
        }
    }

    private static function minutes(string $time): int
    {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/D', $time, $parts)) {
            throw new DomainException('Bitte Arbeitsbeginn und Arbeitsende im Format HH:MM angeben.');
        }
        return 60 * (int)$parts[1] + (int)$parts[2];
    }

    private array $reserved = [];

    public function plan(int $boundary, int $minutes, bool $back, bool $reserve = false): array
    {
        $cursor = (new DateTimeImmutable())->setTimestamp($boundary);
        $day = $cursor->setTime(0, 0);
        $limit = (int)$cursor->format('H') * 60 + (int)$cursor->format('i');
        $first = null;
        while ($day->getTimestamp() > 0 && $day->getTimestamp() <= 9999999999) {
            $slots = $this->slots($day);
            foreach ($back ? array_reverse($slots) : $slots as [$from, $to]) {
                if ($back) {
                    $to = min($limit, $to);
                } else {
                    $from = max($limit, $from);
                }
                if ($to <= $from) {
                    continue;
                }
                $at = static fn(int $m) => $day->setTime(intdiv($m, 60), $m % 60)->getTimestamp();
                $first ??= $at($back ? $to : $from);
                if ($reserve && $minutes > 0) {
                    $used = min($minutes, $to - $from);
                    $this->reserved[$day->format('Y-m-d')][] = $back ? [$to - $used, $to] : [$from, $from + $used];
                }
                if ($minutes <= $to - $from) {
                    return $back ? [$at($to - $minutes), $first] : [$first, $at($from + $minutes)];
                }
                $minutes -= $to - $from;
            }
            $day = $day->modify($back ? '-1 day' : '+1 day');
            $limit = $back ? 1440 : 0;
        }
        throw new DomainException('Der Aufwand überschreitet den unterstützten Planungszeitraum.');
    }

    public function reservations(): array
    {
        return $this->reserved;
    }

    public function slots(DateTimeImmutable $day): array
    {
        $year = (int)$day->format('Y');
        $this->holidays[$year] ??= GermanHolidays::dates($year, $this->region);
        if (isset($this->holidays[$year][$day->format('m-d')])) {
            return [];
        }
        $date = $day->format('Y-m-d');
        foreach ($this->absences as [$from, $to]) {
            if ($from <= $date && $date <= $to) {
                return [];
            }
        }
        $slots = $this->week[$day->format('N')] ?? [];
        foreach ($this->reserved[$date] ?? [] as [$start, $end]) {
            $free = [];
            foreach ($slots as [$from, $to]) {
                if ($from < $start) {
                    $free[] = [$from, min($to, $start)];
                }
                if ($to > $end) {
                    $free[] = [max($from, $end), $to];
                }
            }
            $slots = $free;
        }
        return $slots;
    }
}
