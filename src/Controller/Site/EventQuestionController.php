<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Event\EventManager;
use App\Form\Question\PublicQuestionsForm;
use App\Membership\Enum\PlanFeature;
use App\Membership\MembershipPlans;
use App\Question\PublicQuestionManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class EventQuestionController extends BaseController
{
    #[Route('/my-events/{slug}/questions', name: 'event_question_index', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function index(Request $request, string $slug): Response
    {
        $event = $this->get(EventManager::class)->find($slug, $this->getUser());
        $manager = $this->get(PublicQuestionManager::class);
        $form = $this->createForm(PublicQuestionsForm::class, $manager->data($event));
        $form->handleRequest($request);
        $allowed = $this->get(MembershipPlans::class)->allows($event->getOrganizer(), PlanFeature::Questions);

        if ($allowed && $form->isSubmitted() && $form->isValid()) {
            $manager->save($event, $form->getData());
            $this->addFlash('success', 'question.saved');

            return $this->redirectToRoute('event_question_index', ['slug' => $slug]);
        }

        return $this->renderPage('my_event/questions.html.twig', [
            'event' => $event,
            'form' => $form,
            'allowed' => $allowed,
        ]);
    }
}
