<?php

namespace Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;

#[AsCallback(table: 'tl_project_task', target: 'fields.endDate.save')]
class StartDateSaveCallback
{
    public function __invoke($value, DataContainer $dc)
    {
        $isMilestone = (string) ($dc->activeRecord->milestone ?? '') === '1';

        // Ein Meilenstein hat keine Dauer.
        if ($isMilestone) {
            $start = (string) ($dc->activeRecord->startDate ?? '');
            if ($start !== '') {
                return $start;
            }
        }
        // Return the processed value
        return (new \Diversworld\ContaoProjectmanagerBundle\DataContainer\Planning())->endDate($value, $dc);
    }
}
