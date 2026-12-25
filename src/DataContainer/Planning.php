<?php

namespace Diversworld\ContaoProjectmanagerBundle\DataContainer;

use Contao\DataContainer;
use Contao\DC_Table;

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

    public function row(array $row): string
    {
        $label = isset($row['hours'])
            ? date('d.m.Y', (int)$row['workDate']) . ' · Mitglied #' . $row['member'] . ' · ' . $row['hours'] . ' h'
            : $row['title'] . ' · ' . $row['status'] . ' · ' . $row['plannedHours'] . ' h';

        return htmlspecialchars($label, ENT_QUOTES);
    }
}
