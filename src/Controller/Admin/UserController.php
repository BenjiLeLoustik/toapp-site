<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityTracker;
use App\Controller\AdminBaseController;
use App\Export\AdminExport;
use App\Form\Admin\User\UserCreateForm;
use App\Form\Admin\User\UserEditForm;
use App\Repository\AdminRoleRepository;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Repository\UserRepository;
use App\Repository\UserVoteRepository;
use App\Security\PasswordResetManager;
use App\Shared\Pagination\Paginator;
use App\User\UserLocation;
use App\User\UserManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/users', name: 'user_')]
#[IsGranted(AdminPermission::Users->value)]
class UserController extends AdminBaseController
{
    private const REVIEWS_LIMIT = 50;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $filter = $request->query->getString('filter');
        $page = $this->get(Paginator::class)->paginate(
            $this->get(UserRepository::class)->createSearchQuery($query, $filter),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('user/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'filter' => $filter,
            'roles' => $this->get(AdminRoleRepository::class)->findAllOrdered(),
            'eventCounts' => $this->get(EventRepository::class)->countBy('organizer'),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(UserCreateForm::class, null, ['roles' => $this->users()->roleChoices()]);
        $user = null;

        if ($this->submit($form, $request, function (array $data) use (&$user): void {
            $user = $this->users()->create($data);
        })) {
            $this->addFlash('success', 'user.created');

            return $this->redirectToRoute('admin_user_show', ['id' => $user->getId()]);
        }

        return $this->renderPage('user/create.html.twig', ['form' => $form]);
    }

    #[Route('/export', name: 'export', methods: ['POST'])]
    public function exportList(Request $request): Response
    {
        return $this->download($request, fn (): Response => $this->get(AdminExport::class)->members(
            trim($request->request->getString('q')),
            $request->request->getString('filter'),
        ), 'admin_user_index');
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $user = $this->users()->find($id);

        return $this->renderPage('user/show.html.twig', [
            'user' => $user,
            'events' => $this->get(EventRepository::class)->findByOrganizer($user),
            'reservations' => $this->get(EventReservationRepository::class)->findByUser($user),
            'places' => array_map(
                static fn (array $counts): int => $counts['held'],
                $this->get(EventReservationRepository::class)->countByOrganizer($user),
            ),
            'reviews' => $this->get(UserVoteRepository::class)->findReviews($user, self::REVIEWS_LIMIT),
            'current' => $this->users()->isCurrent($user),
            'manageable' => $this->users()->isManageable($user),
            'deletable' => $this->users()->isDeletable($user),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $user = $this->users()->find($id);
        $this->users()->assertManageable($user);
        $form = $this->createForm(UserEditForm::class, $this->users()->data($user), ['roles' => $this->users()->roleChoices()]);

        if ($this->submit($form, $request, fn (array $data) => $this->users()->update($user, $data))) {
            $this->addFlash('success', 'user.saved');

            return $this->redirectToRoute('admin_user_show', ['id' => $id]);
        }

        return $this->renderPage('user/edit.html.twig', [
            'form' => $form,
            'user' => $user,
            'locality' => $this->get(UserLocation::class)->find($form->get('locality')->getData()),
        ]);
    }

    #[Route('/{id}/block', name: 'block', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function block(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'user.blocked',
            fn () => $this->users()->block($this->users()->find($id)),
            'admin_user_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/unblock', name: 'unblock', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function unblock(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'user.unblocked',
            fn () => $this->users()->unblock($this->users()->find($id)),
            'admin_user_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/password', name: 'password', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function password(Request $request, int $id): Response
    {
        return $this->perform($request, 'user.password_sent', function () use ($id): void {
            $user = $this->users()->find($id);
            $this->users()->assertManageable($user);
            $this->get(PasswordResetManager::class)->send($user);
            $this->get(ActivityTracker::class)->note();
        }, 'admin_user_show', ['id' => $id]);
    }

    #[Route('/{id}/two-factor', name: 'two_factor', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function resetTwoFactor(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'user.two_factor_reset',
            fn () => $this->users()->resetTwoFactor($this->users()->find($id)),
            'admin_user_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'user.deleted',
            fn () => $this->users()->delete($this->users()->find($id)),
            'admin_user_index',
        );
    }

    #[Route('/{id}/reviews/{review}/delete', name: 'review_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'review' => self::ID_PATTERN])]
    public function deleteReview(Request $request, int $id, int $review): Response
    {
        return $this->perform(
            $request,
            'user.review_deleted',
            fn () => $this->users()->removeReview($this->users()->find($id), $review),
            'admin_user_show',
            ['id' => $id],
        );
    }

    private function users(): UserManager
    {
        return $this->get(UserManager::class);
    }
}
