<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;

#[AsCallback(table: 'tl_project_task', target: 'fields.successor.options')]
class SuccessorOptionsCallback
{

    public function __invoke(DataContainer $dc): array
    {
        return PredecessorOptionsCallback::projectOptions($dc);
    }
}
