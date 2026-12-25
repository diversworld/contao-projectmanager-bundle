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

    public function render(FragmentTemplate $template, string $instance): Response
    {
        $request = $this->requests->getMainRequest();
        $user = $this->security->getUser();
        $data = ['instance' => $instance, 'loggedIn' => false, 'projects' => [], 'error' => '', 'saved' => false];
        if ($user instanceof FrontendUser && $user->id && $request && $this->security->isGranted('ROLE_MEMBER')) {
            $member = (int)$user->id;
            $session = $request->getSession();
            $key = 'project_listing.' . $instance . '.' . $member;
            $nonce = $session->get($key);
            $post = $request->request;
            if ($request->isMethod('POST') && $post->get('FORM_SUBMIT') === $instance) {
                try {
                    if (!$nonce || !hash_equals($nonce, (string)$post->get('booking'))
                        || !$this->csrf->isTokenValid(new CsrfToken('project_booking', (string)$post->get('project_token')))) {
                        throw new \DomainException('Das Formular ist abgelaufen oder wurde bereits gespeichert. Bitte die Buchungen prüfen.');
                    }
                    $this->projects->book($member, array_filter($post->all(), 'is_string'));
                    $data['saved'] = true;
                    $nonce = null;
                } catch (\DomainException $error) {
                    $data['error'] = $error->getMessage();
                }
            }
            $nonce ??= bin2hex(random_bytes(20));
            $session->set($key, $nonce);
            $data['loggedIn'] = true;
            $data['projects'] = $this->projects->overview($member);
            $data['nonce'] = $nonce;
            $data['token'] = $this->csrf->getToken('project_booking')->getValue();
            $data['requestToken'] = $this->csrf->getDefaultTokenValue();
        }

        $template->workspace = $this->twig->render('@DiversworldContaoProjectmanager/member_projects.html.twig', $data);
        $response = $template->getResponse();
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
