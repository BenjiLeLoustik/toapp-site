<?php

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', 'security_')]
class SecurityController extends BaseController
{
    #[Route('/login', name: 'login', methods: ['GET', 'POST'])]
    public function login(): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('home_index');
        }

        return $this->renderPage('security/login.html.twig', [
            'lastUsername' => $this->getLastUsername(),
            'error' => $this->getLastAuthenticationError(),
        ]);
    }

    #[Route('/logout', name: 'logout', methods: ['POST'])]
    public function logout(): Response
    {
        throw new RuntimeException('security.logout_handled_by_firewall');
    }
}