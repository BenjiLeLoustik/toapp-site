<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Reset\SiteResetForm;
use App\Reset\SiteReset;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;
use NeoPHP\Package\Security\SecurityManagerInterface;

#[Route('/config/reset', name: 'config_')]
#[IsGranted(AdminPermission::Roles->value)]
class SiteResetController extends AdminBaseController
{
    #[Route('', name: 'reset', methods: ['GET', 'POST'])]
    public function reset(Request $request, SiteReset $reset, SecurityManagerInterface $security): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(SiteResetForm::class);

        if ($this->submit($form, $request, static fn (array $data) => $reset->reset($user, (string) $data['siteName'], (string) $data['currentPassword']))) {
            $security->setToken(null);
            $security->logout();
            $this->addFlash('success', 'security.login.site_reset');

            return $this->redirectToRoute('security_login');
        }

        return $this->renderPage('config/reset.html.twig', [
            'form' => $form,
        ]);
    }
}
