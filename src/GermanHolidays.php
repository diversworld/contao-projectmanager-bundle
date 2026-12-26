<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

use DateTimeImmutable;

final class GermanHolidays
{
    public const REGIONS = [
        'DE' => 'Deutschland', 'BW' => 'Baden-Württemberg', 'BY' => 'Bayern', 'BE' => 'Berlin',
        'BB' => 'Brandenburg', 'HB' => 'Bremen', 'HH' => 'Hamburg', 'HE' => 'Hessen',
        'MV' => 'Mecklenburg-Vorpommern', 'NI' => 'Niedersachsen', 'NW' => 'Nordrhein-Westfalen',
        'RP' => 'Rheinland-Pfalz', 'SL' => 'Saarland', 'SN' => 'Sachsen', 'ST' => 'Sachsen-Anhalt',
        'SH' => 'Schleswig-Holstein', 'TH' => 'Thüringen',
    ];

    public static function dates(int $year, string $region): array
    {
        $dates = ['01-01', '05-01', '10-03', '12-25', '12-26'];
        foreach ([
                     '01-06' => ['BW', 'BY', 'ST'], '03-08' => ['BE', 'MV'], '08-15' => ['SL'],
                     '09-20' => ['TH'], '10-31' => ['BB', 'HB', 'HH', 'MV', 'NI', 'SN', 'ST', 'SH', 'TH'],
                     '11-01' => ['BW', 'BY', 'NW', 'RP', 'SL'],
                 ] as $date => $states) {
            if (in_array($region, $states, true)) {
                $dates[] = $date;
            }
        }
        if ('SN' === $region) {
            $dates[] = (new DateTimeImmutable("$year-11-23"))->modify('previous Wednesday')->format('m-d');
        }
        // Gregorian Easter (Meeus/Jones/Butcher), independent of the PHP calendar extension.
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $g = intdiv($b - intdiv($b + 8, 25) + 1, 3);
        $h = (19 * $a + $b - intdiv($b, 4) - $g + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $n = $h + $l - 7 * intdiv($a + 11 * $h + 22 * $l, 451) + 114;
        $easter = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, intdiv($n, 31), 1 + $n % 31));
        $offsets = [-2, 1, 39, 50];
        if ('BB' === $region) {
            array_push($offsets, 0, 49);
        }
        if (in_array($region, ['BW', 'BY', 'HE', 'NW', 'RP', 'SL'], true)) {
            $offsets[] = 60;
        }
        foreach ($offsets as $offset) {
            $dates[] = $easter->modify(sprintf('%+d days', $offset))->format('m-d');
        }
        return array_fill_keys($dates, true);
    }
}
