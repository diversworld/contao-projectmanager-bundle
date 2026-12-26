<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

use DateTimeImmutable;
use InvalidArgumentException;

final class Availability
{
    public function validateTime($value): string
    {
        self::intervals((string)$value);
        return trim((string)$value);
    }

    public static function intervals(string $value): array
    {
        $slots = [];
        foreach (preg_split('/\s*,\s*/', trim($value), -1, PREG_SPLIT_NO_EMPTY) as $part) {
            if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)\s*-\s*([01]\d|2[0-3]):([0-5]\d)$/D', $part, $m)) {
                throw new InvalidArgumentException('Bitte Zeiten wie 08:00-12:00, 13:00-16:00 eingeben.');
            }
            $start = 60 * $m[1] + $m[2];
            $end = 60 * $m[3] + $m[4];
            if ($start >= $end || ($slots && $start < end($slots)[1])) {
                throw new InvalidArgumentException('Arbeitszeiten müssen aufsteigend und überschneidungsfrei sein.');
            }
            $slots[] = [$start, $end];
        }
        return $slots;
    }

    public function validateDates($value): string
    {
        self::ranges((string)$value);
        return trim((string)$value);
    }

    public static function ranges(string $value): array
    {
        $ranges = [];
        foreach (preg_split('/\R/', trim($value), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $dates = preg_split('/\s*-\s*/', trim($line));
            $pair = [];
            foreach ($dates as $text) {
                $date = DateTimeImmutable::createFromFormat('!d.m.Y', $text);
                if (!$date || $date->format('d.m.Y') !== $text) {
                    throw new InvalidArgumentException('Bitte ein gültiges Datum im Format TT.MM.JJJJ eintragen.');
                }
                $pair[] = $date->format('Y-m-d');
            }
            if (count($pair) > 2 || $pair[0] > end($pair)) {
                throw new InvalidArgumentException('Bitte pro Zeile einen Zeitraum mit Beginn vor Ende eintragen.');
            }
            $ranges[] = [$pair[0], end($pair)];
        }
        return $ranges;
    }
}
