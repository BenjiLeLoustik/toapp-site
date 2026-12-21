<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityTracker;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Country\CountryLocalities;
use App\Country\CountryManager;
use App\Country\Enum\LocalityStatus;
use App\Entity\WebsiteCountry;
use App\Form\Admin\Country\CountryCreateForm;
use App\Form\Admin\Country\CountryEditForm;
use App\Repository\CityRepository;
use App\Repository\LocalityRepository;
use App\Repository\WebsiteCountryRepository;
use App\Shared\Exception\AppException;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Csrf\CsrfManagerInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Http\Response\StreamedResponse;
use NeoPHP\Component\Logger\Contract\LoggerInterface;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Component\Session\SessionManagerInterface;
use NeoPHP\Package\Security\Attribute\IsGranted;
use Throwable;

#[Route('/countries', name: 'country_')]
#[IsGranted(AdminPermission::Countries->value)]
class CountryController extends AdminBaseController
{
    private const DETAIL_LENGTH = 400;

    private const QUERY_MAX_LENGTH = 100;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('country/index.html.twig', [
            'rows' => $this->get(WebsiteCountryRepository::class)->findBy([], ['position' => 'ASC', 'code' => 'ASC']),
            'localityCounts' => $this->get(LocalityRepository::class)->countByCountry(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(CountryCreateForm::class, ['enabled' => true]);

        if ($this->submit($form, $request, function (array $data): void {
            $this->countryManager()->create($data);
        })) {
            $this->addFlash('success', 'country.created');

            return $this->redirectToRoute('admin_country_index');
        }

        return $this->renderPage('country/create.html.twig', ['form' => $form]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, WebsiteCountryRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $country = $this->countryManager()->find($id);
        $form = $this->createForm(CountryEditForm::class, $this->countryManager()->data($country));

        if ($this->submit($form, $request, fn (array $data) => $this->countryManager()->update($country, $data))) {
            $this->addFlash('success', 'country.saved');

            return $this->redirectToRoute('admin_country_index');
        }

        return $this->renderPage('country/edit.html.twig', ['form' => $form, 'country' => $country]);
    }

    #[Route('/{id}/localities', name: 'localities', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function localities(Request $request, int $id): Response
    {
        $country = $this->countryManager()->find($id);
        $query = mb_substr(trim($request->query->getString('q')), 0, self::QUERY_MAX_LENGTH);
        $status = LocalityStatus::tryFrom($request->query->getString('status'));
        $page = $this->get(CountryLocalities::class)->paginate($country, $query, $status, $this->pageNumber($request), $this->pageSize($request));

        return $this->renderPage('country/localities.html.twig', [
            'country' => $country,
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'localityCount' => $query === '' && $status === null
                ? $page->getTotal()
                : $this->get(LocalityRepository::class)->countGroups($country->getCode()),
            'cityCount' => $this->get(CityRepository::class)->count(['countryCode' => $country->getCode()]),
        ]);
    }

    #[Route('/{id}/import', name: 'import', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function import(Request $request, int $id): Response
    {
        if (!$request->isXmlHttpRequest()) {
            return $this->perform(
                $request,
                'country.imported',
                function () use ($id): void {
                    $this->countryManager()->import($this->countryManager()->find($id));
                    $this->get(ActivityTracker::class)->note();
                },
                'admin_country_index',
            );
        }

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            return $this->json(['error' => $this->errorMessage(null)], 403);
        }

        $country = $this->countryManager()->find($id);
        $token = $this->get(CsrfManagerInterface::class)->getToken(self::CSRF_ID);

        return new StreamedResponse(fn () => $this->streamImport($country, $token), 200, [
            'Content-Type' => 'application/x-ndjson',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'country.deleted',
            fn () => $this->countryManager()->delete($this->countryManager()->find($id)),
            'admin_country_index',
        );
    }

    private function streamImport(WebsiteCountry $country, string $token): void
    {
        ignore_user_abort(true);
        set_time_limit(0);
        $this->get(SessionManagerInterface::class)->save();

        $previous = null;

        try {
            $this->countryManager()->import($country, static function (string $stage, int $percent) use (&$previous): void {
                if ($previous !== [$stage, $percent]) {
                    $previous = [$stage, $percent];
                    self::write(['stage' => $stage, 'percent' => $percent]);
                }
            });

            $tracker = $this->get(ActivityTracker::class);
            $tracker->note();
            $tracker->record();

            self::write(['html' => $this->renderView('admin/pages/country/_localities.html.twig', [
                'country' => $country,
                'token' => $token,
                'count' => $this->get(LocalityRepository::class)->countGroups($country->getCode()),
            ])]);
        } catch (Throwable $exception) {
            $cause = $exception instanceof AppException ? $exception->getPrevious() : $exception;

            if ($cause !== null) {
                $this->get(LoggerInterface::class)->error($cause->getMessage(), ['exception' => $cause, 'country' => $country->getCode()]);
            }

            self::write([
                'error' => $this->errorMessage($exception instanceof AppException ? $exception : null),
                'detail' => $cause === null ? null : mb_strimwidth(mb_scrub($cause->getMessage()), 0, self::DETAIL_LENGTH, '…'),
            ]);
        }
    }

    private static function write(array $message): void
    {
        echo json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
        StreamedResponse::flushOutput();
    }

    private function countryManager(): CountryManager
    {
        return $this->get(CountryManager::class);
    }
}
