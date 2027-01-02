<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\MembershipPlan\MembershipPlanTranslationForm;
use App\Membership\MembershipPlanManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/membership-plans/{id}/translations', name: 'plan_translation_')]
#[IsGranted(AdminPermission::MembershipPlans->value)]
class MembershipPlanTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $plan = $this->plans()->find($id);
        $form = $this->createForm(MembershipPlanTranslationForm::class, $this->plans()->translation($plan, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->plans()->saveTranslation($plan, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_plan_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('plan/translation.html.twig', [
            'plan' => $plan,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $plan->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->plans()->removeTranslation($this->plans()->find($id), $locale),
            'admin_plan_edit',
            ['id' => $id],
        );
    }

    private function plans(): MembershipPlanManager
    {
        return $this->get(MembershipPlanManager::class);
    }
}
