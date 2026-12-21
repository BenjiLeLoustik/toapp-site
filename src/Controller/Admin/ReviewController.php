<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Repository\UserVoteRepository;
use App\Shared\Pagination\Paginator;
use App\User\UserManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/reviews', name: 'review_')]
#[IsGranted(AdminPermission::Reviews->value)]
class ReviewController extends AdminBaseController
{
    private const OPINIONS = ['positive' => [4, 5], 'neutral' => [3], 'negative' => [1, 2]];

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $opinion = $request->query->getString('opinion');
        $page = $this->get(Paginator::class)->paginate(
            $this->get(UserVoteRepository::class)->createSearchQuery($query, self::OPINIONS[$opinion] ?? []),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('review/index.html.twig', [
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
            'review.deleted',
            fn () => $this->get(UserManager::class)->deleteReview($id),
            'admin_review_index',
        );
    }
}
