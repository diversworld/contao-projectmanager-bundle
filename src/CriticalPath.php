<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

final class CriticalPath
{
    /** Union of the longest dependency chains by planned effort, including ties. */
    public static function nodes(array $minutes, array $parents): array
    {
        $lengths = $previous = [];
        foreach ($minutes as $id => $_) {
            $parents[$id] = array_intersect_key($parents[$id] ?? [], $minutes);
        }
        $pending = $minutes;
        while ($pending) {
            $size = count($pending);
            foreach ($pending as $id => $duration) {
                if (array_intersect_key($pending, $parents[$id])) {
                    continue;
                }
                $sources = array_intersect_key($lengths, $parents[$id]);
                $longest = $sources ? max($sources) : 0;
                $lengths[$id] = $duration + $longest;
                $previous[$id] = array_keys($sources, $longest, true);
                unset($pending[$id]);
            }
            if ($size === count($pending)) {
                return [];
            }
        }
        $queue = $lengths ? array_keys($lengths, max($lengths), true) : [];
        $critical = [];
        while ($queue) {
            $id = array_pop($queue);
            if (!isset($critical[$id])) {
                $critical[$id] = true;
                array_push($queue, ...$previous[$id]);
            }
        }
        return $critical;
    }
}
