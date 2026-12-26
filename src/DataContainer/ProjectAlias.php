<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle\DataContainer;

use Contao\DataContainer;
use Contao\Database;
use Contao\System;

final class ProjectAlias
{
    public function generateAlias(mixed $varValue, DataContainer $dc): mixed
    {
        $aliasExists = static function (string $alias) use ($dc): bool {
            $table = match ($dc->table) {
                'tl_project', 'tl_project_task', 'tl_project_milestone' => $dc->table,
            };
            $result = Database::getInstance()
                ->prepare("SELECT id FROM $table WHERE alias=? AND id!=?")
                ->execute($alias, $dc->id);
            return $result->numRows > 0;
        };

        if (!$varValue) {
            $varValue = System::getContainer()->get('contao.slug')->generate(
                $dc->activeRecord->title,
                [],
                $aliasExists
            );
        } elseif (preg_match('/^[1-9]\d*$/', $varValue)) {
            throw new \Exception(sprintf($GLOBALS['TL_LANG']['ERR']['aliasNumeric'], $varValue));
        } elseif ($aliasExists($varValue)) {
            throw new \Exception(sprintf($GLOBALS['TL_LANG']['ERR']['aliasExists'], $varValue));
        }

        return $varValue;
    }
}
