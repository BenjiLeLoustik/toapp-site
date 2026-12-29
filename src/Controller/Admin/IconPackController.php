<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityTracker;
use App\Controller\AdminBaseController;
use App\Entity\WebsiteIconPack;
use App\Form\Admin\Icon\IconPackForm;
use App\Icon\Enum\IconPack;
use App\Icon\IconRenderer;
use App\Icon\IconUsage;
use App\Icon\Pack\IconPackManager;
use App\Repository\WebsiteIconPackRepository;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/icon-packs', name: 'icon_')]
#[IsGranted(AdminPermission::Icons->value)]
class IconPackController extends AdminBaseController
{
    private const SLUG_PATTERN = '[a-z0-9-]+';

    private const SAMPLES = 5;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $rows = [];

        foreach ($this->get(WebsiteIconPackRepository::class)->findAllForAdmin() as $pack) {
            $builtin = IconPack::tryFrom($pack->getSlug());
            $icons = $builtin === null ? null : $this->get(IconRenderer::class)->builder($pack->getSlug())->search([], self::SAMPLES);
            $rows[] = [
                'pack' => $pack,
                'editable' => $builtin?->isStored() ?? false,
                'total' => $icons === null ? $pack->getTotal() : ($builtin === IconPack::Lucide ? null : $icons['total']),
                'samples' => $icons === null || $builtin === IconPack::Lucide ? $pack->getSamples() : array_column($icons['icons'], 'value'),
                'usage' => $this->get(IconUsage::class)->countPack($pack->getSlug()),
            ];
        }

        return $this->renderPage('icon_pack/index.html.twig', ['rows' => $rows]);
    }

    #[Route('/install', name: 'pack_install', methods: ['GET', 'POST'])]
    public function install(Request $request): Response
    {
        $form = $this->createForm(IconPackForm::class);

        if ($this->submit($form, $request, function (array $data): void {
            $this->note($this->packs()->install((string) $data['url']));
        })) {
            $this->addFlash('success', 'icon_pack.installed');

            return $this->redirectToRoute('admin_icon_index');
        }

        return $this->renderPage('icon_pack/install.html.twig', [
            'form' => $form,
            'suggestions' => $this->packs()->suggestions(),
        ]);
    }

    #[Route('/{slug}/install', name: 'pack_suggestion', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function suggestion(Request $request, string $slug): Response
    {
        return $this->change($request, 'icon_pack.installed', fn (): WebsiteIconPack => $this->packs()->installSuggestion($slug));
    }

    #[Route('/{slug}/toggle', name: 'pack_toggle', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function toggle(Request $request, string $slug): Response
    {
        $enabled = $request->request->getString('enabled') === '1';

        return $this->change($request, $enabled ? 'icon_pack.shown' : 'icon_pack.hidden', function () use ($slug, $enabled): WebsiteIconPack {
            $pack = $this->packs()->find($slug);
            $this->packs()->setEnabled($pack, $enabled);

            return $pack;
        });
    }

    #[Route('/{slug}/update', name: 'pack_update', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function update(Request $request, string $slug): Response
    {
        return $this->change($request, 'icon_pack.updated', function () use ($slug): WebsiteIconPack {
            $pack = $this->packs()->find($slug);
            $this->packs()->update($pack);

            return $pack;
        });
    }

    #[Route('/{slug}/delete', name: 'pack_delete', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function delete(Request $request, string $slug): Response
    {
        return $this->change($request, 'icon_pack.deleted', function () use ($slug): WebsiteIconPack {
            $pack = $this->packs()->find($slug);
            $this->packs()->delete($pack);

            return $pack;
        });
    }

    private function change(Request $request, string $success, Closure $action): Response
    {
        return $this->perform($request, $success, fn () => $this->note($action()), 'admin_icon_index');
    }

    private function note(WebsiteIconPack $pack): void
    {
        $this->get(ActivityTracker::class)->note($pack->getName());
    }

    private function packs(): IconPackManager
    {
        return $this->get(IconPackManager::class);
    }
}
