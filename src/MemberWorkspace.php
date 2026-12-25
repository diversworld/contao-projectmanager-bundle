<?php

declare(strict_types=1);

namespace Diversworld\ContaoProjectmanagerBundle;

use Contao\CoreBundle\Csrf\ContaoCsrfTokenManager;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Twig\Environment;

final class MemberWorkspace
{
    public function __construct(
        private readonly MemberProjects $projects,
        private readonly Security    $security,
        private readonly RequestStack $requests,
        private readonly ContaoCsrfTokenManager $csrf,
        private readonly Environment $twig,
    )
    {
    }

    public function render(FragmentTemplate $template, string $instance, string $view = 'listing'): Response
    {
        $request = $this->requests->getMainRequest();
        $user = $this->security->getUser();
        $data = ['view' => $view, 'instance' => $instance, 'loggedIn' => false, 'projects' => [], 'error' => '', 'saved' => false];
        $data['pageUrl'] = $request?->getUri() ?? '';
        $data['activeTask'] = 0;
        $data['draft'] = [];
        if ($user instanceof FrontendUser && $user->id && $request && $this->security->isGranted('ROLE_MEMBER')) {
            $member = (int)$user->id;
            $data['loggedIn'] = true;
            if ('dashboard' === $view) {
                $data['projects'] = $this->projects->dashboard($member);
            } else {
                $session = $request->getSession();
                $key = 'project_listing.' . $instance . '.' . $member;
                $nonce = $session->get($key);
                $post = $request->request;
                if ($request->isMethod('POST') && $post->get('FORM_SUBMIT') === $instance) {
                    $input = array_filter($post->all(), 'is_string');
                    $data['activeTask'] = (int)($input['task'] ?? 0);
                    try {
                        if (!$nonce || !hash_equals($nonce, (string)$post->get('booking'))
                            || !$this->csrf->isTokenValid(new CsrfToken('project_booking', (string)$post->get('project_token')))) {
                            throw new \DomainException('Das Formular ist abgelaufen oder wurde bereits gespeichert. Bitte die Buchungen prüfen.');
                        }
                        if ('content' === ($input['operation'] ?? '')) {
                            $this->projects->editTask($member, $input);
                            $data['saved'] = 'Aufgabeninhalt gespeichert.';
                        } else {
                            $this->projects->book($member, $input);
                            $data['saved'] = 'Arbeitsbericht und Fortschritt gespeichert.';
                        }
                        $nonce = null;
                    } catch (\DomainException $error) {
                        $data['error'] = $error->getMessage();
                        $data['draft'] = $input;
                    }
                }
                $nonce ??= bin2hex(random_bytes(20));
                $session->set($key, $nonce);
                $data['projects'] = 'worklist' === $view ? $this->projects->worklist($member) : $this->projects->overview($member);
                $data['nonce'] = $nonce;
                $data['token'] = $this->csrf->getToken('project_booking')->getValue();
                $data['requestToken'] = $this->csrf->getDefaultTokenValue();
            }
        }

        $template->set('searchable', false);
        $template->set('workspace', $this->twig->render('@DiversworldContaoProjectmanager/member_projects.html.twig', $data));
        $response = $template->getResponse();
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
