<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\WebsiteIconPack;
use App\Icon\Enum\IconPack;
use App\Icon\Pack\IconSearch;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Translation\TranslationManagerInterface;

#[Route('/icon-library', name: 'icon_')]
class IconController extends BaseController
{
    #[Route('', name: 'library', methods: ['GET'])]
    public function library(IconSearch $search, TranslationManagerInterface $translator): Response
    {
        return $this->json(['packs' => array_map(static fn (WebsiteIconPack $pack): array => [
            'name' => $pack->getSlug(),
            'label' => ($builtin = IconPack::tryFrom($pack->getSlug())) === null ? $pack->getName() : $translator->translate($builtin->label()),
        ], $search->packs())]);
    }

    #[Route('/{pack}', name: 'search', methods: ['GET'], requirements: ['pack' => '[a-z0-9-]+'])]
    public function search(Request $request, string $pack, IconSearch $search): Response
    {
        try {
            return $this->json($search->search($pack, $request->query->getString('q')));
        } catch (AppException $exception) {
            return $this->json(['error' => $this->get(ExceptionTranslator::class)->translate($exception)], $exception->getStatusCode());
        }
    }
}
