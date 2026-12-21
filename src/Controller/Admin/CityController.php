<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\City\CityImageFinder;
use App\City\CityManager;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Event\EventEditor;
use App\Form\Admin\City\CityCreateForm;
use App\Form\Admin\City\CityEditForm;
use App\Repository\CityRepository;
use App\Repository\EventRepository;
use App\Shared\Exception\AppException;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/cities', name: 'city_')]
#[IsGranted(AdminPermission::Cities->value)]
class CityController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $country = strtoupper($request->query->getString('country'));
        $page = $this->get(Paginator::class)->paginate(
            $this->get(CityRepository::class)->createSearchQuery($query, $country ?: null),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('city/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'country' => $country,
            'countries' => $this->website()->countries(),
            'eventCounts' => $this->get(EventRepository::class)->countBy('city'),
        ]);
    }

    #[Route('/featured', name: 'featured', methods: ['GET'])]
    public function featured(): Response
    {
        return $this->renderPage('city/featured.html.twig', [
            'rows' => $this->get(CityRepository::class)->findFeatured(),
            'eventCounts' => $this->get(EventRepository::class)->countUpcomingByCity(),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, CityRepository::class, ['featured' => true]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(CityCreateForm::class);
        $city = null;

        if ($this->submit($form, $request, function (array $data, FormInterface $form) use (&$city): void {
            $city = $this->cities()->create($data, $form->get('image')->getData());
        })) {
            $this->addFlash('success', 'city.created');

            return $this->redirectToRoute('admin_city_edit', ['id' => $city->getId()]);
        }

        return $this->renderPage('city/create.html.twig', [
            'form' => $form,
            'locality' => $this->get(EventEditor::class)->locality($form->get('locality')->getData()),
        ]);
    }

    #[Route('/localities/{locality}', name: 'locality_create', methods: ['POST'], requirements: ['locality' => self::ID_PATTERN])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function createFromLocality(int $locality): Response
    {
        try {
            $city = $this->cities()->create(['locality' => $locality, 'featured' => false], null);
        } catch (AppException $exception) {
            return $this->json(['error' => $this->errorMessage($exception)], $exception->getStatusCode());
        }

        return $this->json([
            'status' => $this->renderView('admin/pages/country/_locality_status.html.twig', ['city' => $city]),
            'actions' => $this->renderView('admin/pages/country/_locality_actions.html.twig', [
                'city' => $city,
                'country' => $this->website()->findCountry($city->getCountryCode()),
            ]),
        ], 201);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $city = $this->cities()->find($id);
        $form = $this->createForm(CityEditForm::class, $this->cities()->data($city));

        if ($this->submit($form, $request, fn (array $data, FormInterface $form) => $this->cities()->update(
            $city,
            $data,
            $form->get('image')->getData(),
        ))) {
            $this->addFlash('success', 'city.saved');

            return $this->redirectToRoute('admin_city_edit', ['id' => $id]);
        }

        return $this->renderPage('city/edit.html.twig', ['form' => $form, 'city' => $city]);
    }

    #[Route('/{id}/images', name: 'images', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function images(Request $request, int $id): Response
    {
        $city = $this->cities()->find($id);
        $query = trim($request->query->getString('q'));
        $images = [];
        $error = null;

        try {
            $images = $this->get(CityImageFinder::class)->search($city, $query);
        } catch (AppException $exception) {
            $error = $this->errorMessage($exception);
        }

        return $this->renderPage('city/images.html.twig', [
            'city' => $city,
            'images' => $images,
            'query' => $query,
            'error' => $error,
        ]);
    }

    #[Route('/{id}/image', name: 'image', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function image(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'city.image_fetched',
            fn () => $this->cities()->chooseImage($this->cities()->find($id), (int) $request->request->getString('file')),
            'admin_city_edit',
            ['id' => $id],
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'city.deleted',
            fn () => $this->cities()->delete($this->cities()->find($id)),
            'admin_city_index',
        );
    }

    private function cities(): CityManager
    {
        return $this->get(CityManager::class);
    }
}
