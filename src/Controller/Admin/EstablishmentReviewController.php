<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Establishment\Review\EstablishmentReviewManager;
use App\Repository\EstablishmentReviewRepository;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/establishment-reviews', name: 'place_review_')]
#[IsGranted(AdminPermission::EstablishmentReviews->value)]
class EstablishmentReviewController extends AdminBaseController
{
    private const OPINIONS = ['positive' => [4, 5], 'neutral' => [3], 'negative' => [1, 2]];

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $opinion = $request->query->getString('opinion');
        $page = $this->get(Paginator::class)->paginate(
            $this->get(EstablishmentReviewRepository::class)->createSearchQuery($query, self::OPINIONS[$opinion] ?? []),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('establishment_review/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'opinion' => isset(self::OPINIONS[$opinion]) ? $opinion : '',
            'opinions' => array_keys(self::OPINIONS),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'establishment_review.deleted',
            fn () => $this->get(EstablishmentReviewManager::class)->delete($id),
            'admin_place_review_index',
        );
    }
}
