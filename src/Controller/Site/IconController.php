<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Icon\IconReference;
use App\Icon\IconRenderer;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Translation\TranslationManagerInterface;

#[Route('/', name: 'icon_')]
class IconController extends BaseController
{
    #[Route('/icon-library', name: 'library', methods: ['GET'])]
    public function library(IconRenderer $icons, TranslationManagerInterface $translator): Response
    {
        return $this->json(['packs' => array_map(static fn (array $entry): array => [
            'name' => $entry['pack']->value,
            'label' => $translator->translate($entry['pack']->label()),
            'icons' => array_map(static fn (array $icon): array => [
                'value' => IconReference::format($entry['pack'], $icon['name']),
                'label' => $icon['label'],
                'svg' => $icon['svg'],
            ], $entry['icons']),
        ], $icons->catalog())]);
    }
}
