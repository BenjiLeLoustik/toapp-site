<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Entity\Provider;
use App\Establishment\EstablishmentProofStorage;
use App\Form\Admin\Provider\ProviderCreateForm;
use App\Provider\Enum\ProviderStatus;
use App\Provider\ProviderManager;
use App\Repository\ProviderCategoryRepository;
use App\Repository\ProviderRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\BinaryFileResponse;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/providers', name: 'provider_')]
#[IsGranted(AdminPermission::Providers->value)]
class ProviderController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $status = ProviderStatus::tryFrom($request->query->getString('status'));
        $category = $request->query->getInt('category') ?: null;
        $kind = in_array($kind = $request->query->getString('kind'), [ProviderRepository::KIND_INTERNAL, ProviderRepository::KIND_EXTERNAL], true) ? $kind : '';
        $page = $this->get(Paginator::class)->paginate(
            $this->get(ProviderRepository::class)->createSearchQuery($query, $status, $category, $kind ?: null),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('provider/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => ProviderStatus::cases(),
            'category' => $category === null ? '' : (string) $category,
            'categories' => $this->get(ProviderCategoryRepository::class)->findAllForAdmin(),
            'kind' => $kind,
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $manager = $this->providers();
        $form = $this->createForm(ProviderCreateForm::class, [
            'radius' => $manager->displayedRadius(Provider::DEFAULT_RADIUS),
            'capacity' => Provider::DEFAULT_CAPACITY,
            'invite' => true,
        ], ['categories' => $manager->categoryChoices()]);
        $provider = null;

        if ($this->submit($form, $request, function (array $data) use (&$provider): array {
            $manager = $this->providers();
            $errors = array_map(
                fn (string $message): string => $this->translate($message, [], 'validators'),
                $manager->validateLocation($data) + $manager->validateEmail((string) $data['email']),
            );

            if ($errors === []) {
                $provider = $manager->create($data, $this->getUser());
            }

            return $errors;
        })) {
            $this->addFlash('success', $form->get('invite')->getData() ? 'provider.created_invited' : 'provider.created');

            return $this->redirectToRoute('admin_provider_show', ['id' => $provider->getId()]);
        }

        return $this->renderPage('provider/create.html.twig', [
            'form' => $form,
            'locality' => $manager->locality($form->get('locality')->getData()),
            'categoryIcons' => $manager->categoryIcons(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $provider = $this->providers()->find($id);
        $proof = $provider->getProofPath();

        return $this->renderPage('provider/show.html.twig', [
            'provider' => $provider,
            'proofImage' => $proof !== null && !str_ends_with($proof, '.pdf'),
            'proofAvailable' => $this->get(EstablishmentProofStorage::class)->path($proof) !== null,
            'invitationDays' => ProviderManager::INVITATION_DAYS,
        ]);
    }

    #[Route('/{id}/proof', name: 'proof', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function proof(int $id): Response
    {
        $provider = $this->providers()->find($id);
        $path = $this->providers()->proofPath($provider);

        return new BinaryFileResponse(
            $path,
            200,
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
            BinaryFileResponse::DISPOSITION_INLINE,
            $provider->getProofName() ?? basename($path),
        );
    }

    #[Route('/{id}/approve', name: 'approve', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function approve(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'provider.approved',
            fn () => $this->providers()->approve($this->providers()->find($id), $this->getUser()),
            'admin_provider_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/reject', name: 'reject', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function reject(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'provider.rejected',
            fn () => $this->providers()->reject($this->providers()->find($id), $this->getUser(), $request->request->getString('note')),
            'admin_provider_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/suspend', name: 'suspend', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function suspend(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'provider.suspended',
            fn () => $this->providers()->suspend($this->providers()->find($id), $this->getUser(), $request->request->getString('note')),
            'admin_provider_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/invite', name: 'invite', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function invite(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'provider.invited',
            function () use ($id): void {
                if (!$this->providers()->invite($this->providers()->find($id))) {
                    throw new BadRequestException('provider.invitation_not_sent');
                }
            },
            'admin_provider_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/internal', name: 'internal', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function internal(Request $request, int $id): Response
    {
        $provider = $this->providers()->find($id);

        return $this->perform(
            $request,
            $provider->isInternal() ? 'provider.marked_external' : 'provider.marked_internal',
            fn () => $this->providers()->setInternal($provider, !$provider->isInternal()),
            'admin_provider_show',
            ['id' => $id],
        );
    }

    private function providers(): ProviderManager
    {
        return $this->get(ProviderManager::class);
    }
}
