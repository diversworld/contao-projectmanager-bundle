<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle\Controller\BackendModule;

use Diversworld\ContaoProjectmanagerBundle\ResourcePlan;
use Diversworld\ContaoProjectmanagerBundle\DataContainer\ProjectNavigation;
use Contao\Controller;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Contao\DataContainer;
use Contao\Input;
use Contao\System;
use Contao\Versions;
use Diversworld\ContaoProjectmanagerBundle\ProjectSchedule;
use Doctrine\DBAL\Connection;
use DomainException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class ScheduleModule
{
    private const TABLES = [
        'p' => 'tl_project',
        't' => 'tl_project_task',
        'w' => 'tl_project_task_work',
        'm' => 'tl_project_milestone',
    ];

    public function generate(DataContainer $dc): string
    {
        $container = System::getContainer();
        $db = $container->get('doctrine')->getConnection();
        $request = $container->get('request_stack')->getCurrentRequest();
        $id = (int)Input::get('id');
        $csrf = $container->get('contao.csrf.token_manager');
        $scope = 'project_schedule_' . $id;
        $posted = $request->isMethod('POST') && $scope === $request->request->get('FORM_SUBMIT');
        $post = $request->request;
        if ('tl_project' !== $dc->table || $id <= 0 || ($posted && !$csrf->isTokenValid(new CsrfToken($scope, (string)$post->get('schedule_token'))))) {
            throw new AccessDeniedException();
        }

        $direction = $posted ? (string)$post->get('direction') : 'start';
        $method = $posted ? (string)$post->get('schedule_method') : 'shift';
        $apply = $posted && 'apply' === $post->get('operation');
        $error = '';
        $preview = [];
        $revision = '';
        $saved = false;
        foreach (self::TABLES as $table) {
            Controller::loadDataContainer($table);
        }
        $db->beginTransaction();
        try {
            [$nodes, $edges] = $this->load($db, $id, $apply);
            $project = $nodes['p'];
            $this->checkAccess('tl_project', array_diff_key($project, ['calendars' => true]), []);
            $date = $posted ? (string)$post->get('anchor') : '';
            if ($posted) {
                if ('network' === $method) {
                    $external = ResourcePlan::load($db, $id, $project['calendars'] ?? [], $apply);
                    foreach (ResourcePlan::busy($external) as $member => $slots) {
                        $nodes['p']['calendars'][$member]['busy'] = $slots;
                    }
                }
                $dates = (new ProjectSchedule())->calculate($nodes, $edges, $direction, $method, $date);
                $revision = hash('sha256', serialize([$nodes, $edges, $dates, $direction, $method, $date]));
                if ($apply && !hash_equals($revision, (string)$post->get('revision'))) {
                    throw new DomainException('Plan oder Eingaben wurden geändert. Bitte eine neue Vorschau erstellen.');
                }

                foreach ($dates as $key => $values) {
                    $row = array_diff_key($nodes[$key], ['calendars' => true]);
                    $table = self::TABLES[$key[0]];
                    $this->checkAccess($table, $row, $values);
                    $changes = array_diff_assoc($values, $row);
                    $preview[] = [
                        'kind' => ['p' => 'Projekt', 't' => 'Aufgabe', 'w' => 'Arbeitsschritt', 'm' => 'Meilenstein'][$key[0]],
                        'title' => $row['title'], 'old' => $this->period($row), 'new' => $this->period($values + $row),
                        'changed' => (bool)$changes,
                    ];
                    if ($apply && $changes) {
                        $versions = new Versions($table, (int)$row['id']);
                        $versions->initialize();
                        $db->update($table, $changes + ['tstamp' => time()], ['id' => $row['id']]);
                        $versions->create();
                    }
                }
                $saved = $apply;
            }
            $db->commit();
        } catch (DomainException $e) {
            $db->rollBack();
            $error = $e->getMessage();
            $preview = [];
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        return $container->get('twig')->render('@DiversworldContaoProjectmanager/be_schedule.html.twig', [
            'project' => array_diff_key($project, ['calendars' => true]), 'direction' => $direction, 'method' => $method, 'date' => $date,
            'scope' => $scope, 'action' => $request->getUri(), 'requestToken' => $csrf->getDefaultTokenValue(),
            'token' => $csrf->getToken($scope)->getValue(), 'error' => $error, 'saved' => $saved,
            'preview' => $preview, 'revision' => $revision,
            'navigation' => ProjectNavigation::links($id),
            'back' => $container->get('router')->generate('contao_backend', ['do' => 'project_collection']),
        ]);
    }

    private function checkAccess(string $table, array $row, array $values): void
    {
        $auth = System::getContainer()->get('security.helper');
        if (!$auth->isGranted(ContaoCorePermissions::DC_PREFIX . $table, new UpdateAction($table, $row, $values))) {
            throw new AccessDeniedException();
        }
        foreach (array_keys($values) as $field) {
            if (DataContainer::isFieldExcluded($table, $field)
                && !$auth->isGranted(ContaoCorePermissions::USER_CAN_EDIT_FIELD_OF_TABLE, $table . '::' . $field)) {
                throw new AccessDeniedException();
            }
        }
    }

    private function period(array $row): string
    {
        if (isset($row['milestoneDate'])) {
            return $row['milestoneDate'] ? date('d.m.Y H:i', (int)$row['milestoneDate']) : '–';
        }
        $format = static fn($date) => $date ? date('d.m.Y H:i', (int)$date) : 'offen';
        return $format($row['startDate']) . ' – ' . $format($row['endDate']);
    }

    public function load(Connection $db, int $id, bool $lock): array
    {
        $suffix = $lock ? ' FOR UPDATE' : '';
        $project = $db->fetchAssociative('SELECT * FROM tl_project WHERE id=? AND tstamp>0' . $suffix, [$id]);
        if (!$project) {
            throw new AccessDeniedException();
        }
        $nodes = ['p' => $project];
        $edges = [];
        foreach (['t', 'm'] as $prefix) {
            foreach ($db->fetchAllAssociative('SELECT * FROM ' . self::TABLES[$prefix] . ' WHERE pid=? AND tstamp>0 ORDER BY id' . $suffix, [$id]) as $row) {
                $nodes[$prefix . $row['id']] = $row;
            }
        }
        foreach ($db->fetchAllAssociative('SELECT w.* FROM tl_project_task_work w JOIN tl_project_task t ON t.id=w.pid
            WHERE t.pid=? AND t.tstamp>0 AND w.tstamp>0 ORDER BY w.sorting,w.id' . $suffix, [$id]) as $step) {
            $nodes['w' . $step['id']] = $step;
        }
        foreach ($db->fetchAllAssociative('SELECT d.* FROM tl_project_task_dependency d JOIN tl_project_task t ON t.id=d.pid
            WHERE t.pid=? AND t.tstamp>0 ORDER BY d.id' . $suffix, [$id]) as $edge) {
            foreach (['predecessor' => 't', 'milestonePredecessor' => 'm', 'successor' => 't', 'milestoneSuccessor' => 'm'] as $column => $prefix) {
                if ($edge[$column]) {
                    $pair = [$prefix . $edge[$column], 't' . $edge['pid']];
                    $edges[] = str_ends_with(strtolower($column), 'successor') ? array_reverse($pair) : $pair;
                }
            }
        }
        foreach ($db->fetchAllAssociative('SELECT d.* FROM tl_project_milestone_dependency d JOIN tl_project_milestone m ON m.id=d.milestone_id
            WHERE m.pid=? AND m.tstamp>0 ORDER BY d.id' . $suffix, [$id]) as $edge) {
            $edges[] = ['m' . $edge['depends_on_id'], 'm' . $edge['milestone_id']];
        }
        $ids = array_unique(array_filter(array_map('intval', array_merge(
            array_column($nodes, 'assigned_to'), array_column($nodes, 'member')
        ))));
        if ($ids) {
            $nodes['p']['calendars'] = $db->fetchAllAssociativeIndexed(
                'SELECT id,pmDay1,pmDay2,pmDay3,pmDay4,pmDay5,pmDay6,pmDay7,pmVacation
                 FROM tl_member WHERE id IN (' . implode(',', $ids) . ') ORDER BY id' . $suffix
            );
        }
        return [$nodes, $edges];
    }
}
