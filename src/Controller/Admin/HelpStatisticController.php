<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Help\HelpStatistics;
use App\Repository\HelpFeedbackRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Pagination\Paginator;
use App\Statistics\Enum\StatisticsPeriod;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/help-statistics', name: 'help_statistic_')]
#[IsGranted(AdminPermission::HelpStatistics->value)]
class HelpStatisticController extends AdminBaseController
{
    private const ANSWERS = ['helpful' => true, 'unhelpful' => false];

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $period = StatisticsPeriod::tryFrom($request->query->getString('period')) ?? StatisticsPeriod::default();

        return $this->renderPage('help_statistic/index.html.twig', [
            'period' => $period,
            'periods' => StatisticsPeriod::cases(),
        ] + $this->get(HelpStatistics::class)->overview($period));
    }

    #[Route('/comments', name: 'comments', methods: ['GET'])]
    public function comments(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $answer = $request->query->getString('answer');
        $page = $this->get(Paginator::class)->paginate(
            $this->get(HelpFeedbackRepository::class)->createCommentQuery($query, self::ANSWERS[$answer] ?? null),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('help_statistic/comments.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'answer' => isset(self::ANSWERS[$answer]) ? $answer : '',
            'answers' => array_keys(self::ANSWERS),
        ]);
    }

    #[Route('/comments/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform($request, 'help_statistic.comment_deleted', function () use ($id): void {
            $feedback = $this->get(HelpFeedbackRepository::class);
            $vote = $feedback->find($id) ?? throw new NotFoundException('help.comment_not_found');
            $feedback->save($vote->setComment(null), true);
        }, 'admin_help_statistic_comments');
    }
}
