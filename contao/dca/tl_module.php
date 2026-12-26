<?php

declare(strict_types=1);

/*
 * This file is part of Project Manager.
 *
 * (c) Diversworld Eckhard Becker 2025 <info@diversworld.eu>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/diversworld/contao-projectmanager-bundle
 */

foreach (['project_listing', 'project_worklist', 'project_dashboard'] as $projectModule) {
    $GLOBALS['TL_DCA']['tl_module']['palettes'][$projectModule] = '{title_legend},name,headline,type;{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},cssID';
}

$GLOBALS['TL_DCA']['tl_module']['palettes']['project_dashboard'] = str_replace(
    'headline,type;', 'headline,type;{project_dashboard_legend},pmShowCompleted;',
    $GLOBALS['TL_DCA']['tl_module']['palettes']['project_dashboard']
);
$GLOBALS['TL_DCA']['tl_module']['fields']['pmShowCompleted'] = [
    'inputType' => 'checkbox',
    'exclude' => false,
    'eval' => ['tl_class' => 'w50'],
    'sql' => "char(1) NOT NULL default ''",
];
