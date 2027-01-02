<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Audience\AudienceRecorder;
use App\Audience\Enum\AudienceSubject;
use App\Controller\AjaxController;
use App\Controller\BaseController;
use App\Repository\EstablishmentRepository;
use App\Repository\EventRepository;
use App\Repository\ProviderRepository;
use App\Repository\UserRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

class ShareController extends BaseController
{
    private const REPOSITORIES = [
        'event' => EventRepository::class,
        'establishment' => EstablishmentRepository::class,
        'provider' => ProviderRepository::class,
        'profile' => UserRepository::class,
    ];

    #[Route('/share/{subject}/{id}', name: 'share_record', methods: ['POST'], requirements: ['subject' => AudienceSubject::SHARED, 'id' => '[1-9][0-9]*'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function record(Request $request, string $subject, int $id): Response
    {
        $known = $this->get(self::REPOSITORIES[$subject])->count(['id' => $id]) > 0;

        if ($known) {
            $this->get(AudienceRecorder::class)->share(AudienceSubject::from($subject), $id, $request);
        }

        return $this->json(['recorded' => $known]);
    }
}
