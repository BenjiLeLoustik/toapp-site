<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Access\Enum\AdminPermission;
use App\Controller\BaseController;
use App\Establishment\EstablishmentManager;
use App\Establishment\EstablishmentSchedule;
use App\Establishment\Review\EstablishmentReviewManager;
use App\Form\Establishment\EstablishmentReviewForm;
use App\Form\Profile\UserReportForm;
use App\Profile\Report\Enum\UserReportReason;
use App\Repository\EventRepository;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

class EstablishmentController extends BaseController
{
    private const UPCOMING_LIMIT = 6;

    private const PAST_LIMIT = 4;

    #[Route('/places/{slug}', name: 'establishment_show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(Request $request, string $slug): Response
    {
        $user = $this->getUser();
        $establishment = $this->get(EstablishmentManager::class)->findVisible($slug, $user, $this->isGranted(AdminPermission::Establishments->value));
        $schedule = $this->get(EstablishmentSchedule::class);
        $events = $this->get(EventRepository::class);
        $reviews = $this->get(EstablishmentReviewManager::class)->overview($establishment, $user, $request->query->getString('reviews') === 'all');
        $mine = $reviews['mine'];

        return $this->renderPage('establishment/show.html.twig', [
            'establishment' => $establishment,
            'amenities' => $this->get(EstablishmentManager::class)->selectedAmenities($establishment),
            'own' => $establishment->isOwnedBy($user),
            'week' => $schedule->week($establishment),
            'opening' => $schedule->status($establishment),
            'menu' => $this->get(EstablishmentManager::class)->menu($establishment),
            'upcoming' => $events->findUpcomingByEstablishment($establishment, self::UPCOMING_LIMIT),
            'past' => $events->findHeldByEstablishment($establishment, self::PAST_LIMIT),
            'reviews' => $reviews,
            'reviewForm' => $reviews['canReview'] ? $this->createForm(EstablishmentReviewForm::class, $mine === null ? null : [
                'rating' => (string) $mine->getRating(),
                'comment' => $mine->getComment(),
            ]) : null,
            'reportForm' => $user === null ? null : $this->createForm(UserReportForm::class),
            'reasons' => UserReportReason::cases(),
            'csrfRemove' => EstablishmentReviewController::CSRF_REMOVE,
            'csrfReply' => EstablishmentReviewController::CSRF_REPLY,
        ]);
    }
}
