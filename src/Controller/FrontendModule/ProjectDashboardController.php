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

namespace Diversworld\ContaoProjectmanagerBundle\Controller\FrontendModule;

use Contao\ModuleModel;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Diversworld\ContaoProjectmanagerBundle\MemberWorkspace;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsFrontendModule(type: 'project_dashboard', category: 'project_modules', template: 'frontend_module/project_dashboard')]
class ProjectDashboardController extends AbstractFrontendModuleController
{
    public const TYPE = 'project_dashboard';

    public function __construct(private readonly MemberWorkspace $workspace)
    {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        return $this->workspace->render($template, 'pm_dashboard_' . $model->id, 'dashboard', (bool) $model->pmShowCompleted);
    }
}
