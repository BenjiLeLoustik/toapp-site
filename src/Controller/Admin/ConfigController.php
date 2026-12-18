<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Website\ConfigEditForm;
use App\Website\ConfigManager;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/config', name: 'config_')]
#[IsGranted(AdminPermission::Config->value)]
class ConfigController extends AdminBaseController
{
    #[Route('', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ConfigManager $configs): Response
    {
        $config = $configs->get();
        $form = $this->createForm(ConfigEditForm::class, $configs->data($config));

        if ($this->submit($form, $request, static fn (array $data, FormInterface $form) => $configs->update($config, $data, [
            'logo' => $form->get('logo')->getData(),
            'favicon' => $form->get('favicon')->getData(),
        ]))) {
            $this->addFlash('success', 'config.saved');

            return $this->redirectToRoute('admin_config_edit');
        }

        return $this->renderPage('config/edit.html.twig', [
            'config' => $config,
            'form' => $form,
            'locales' => $this->locales()->all(),
        ]);
    }
}
