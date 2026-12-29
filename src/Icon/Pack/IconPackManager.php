<?php

declare(strict_types=1);

namespace App\Icon\Pack;

use App\Entity\WebsiteIconPack;
use App\Icon\IconCache;
use App\Icon\IconUsage;
use App\Repository\WebsiteIconPackItemRepository;
use App\Repository\WebsiteIconPackRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class IconPackManager
{
    public const SUGGESTIONS = [
        'lucide' => 'Lucide',
        'tabler' => 'Tabler',
        'ph' => 'Phosphor',
        'material-symbols' => 'Material Symbols',
        'fa6-solid' => 'Font Awesome',
        'heroicons' => 'Heroicons',
        'ri' => 'Remix Icon',
        'bi' => 'Bootstrap Icons',
        'simple-icons' => 'Simple Icons',
        'fluent-emoji-flat' => 'Fluent Emoji',
    ];

    private const TIME_LIMIT = 180;

    public function __construct(
        private WebsiteIconPackRepository $packs,
        private WebsiteIconPackItemRepository $items,
        private IconPackDownloader $downloader,
        private IconUsage $usage,
        private IconCache $cache,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function find(string $slug): WebsiteIconPack
    {
        return $this->packs->findOneBy(['slug' => $slug]) ?? throw new NotFoundException('icon_pack.not_found');
    }

    public function suggestions(): array
    {
        $installed = array_map(static fn (WebsiteIconPack $pack): string => $pack->getSlug(), $this->packs->findAllForAdmin());

        return array_diff_key(self::SUGGESTIONS, array_flip($installed));
    }

    public function installSuggestion(string $slug): WebsiteIconPack
    {
        if (!isset(self::SUGGESTIONS[$slug])) {
            throw new NotFoundException('icon_pack.not_found');
        }

        return $this->install($this->downloader->packageUrl($slug));
    }

    public function install(string $url): WebsiteIconPack
    {
        set_time_limit(self::TIME_LIMIT);
        $url = $this->downloader->normalize($url);
        $data = $this->downloader->download($url);

        if ($this->packs->count(['slug' => $data['slug']]) > 0) {
            throw new BadRequestException('icon_pack.already_installed', ['name' => $data['name']]);
        }

        $pack = (new WebsiteIconPack())->setSlug($data['slug'])->setSource($url)->setEnabled(true);
        $this->store($pack, $data);

        return $pack;
    }

    public function update(WebsiteIconPack $pack): void
    {
        $this->assertInstalled($pack);
        set_time_limit(self::TIME_LIMIT);
        $data = $this->downloader->download((string) $pack->getSource());

        if ($data['slug'] !== $pack->getSlug()) {
            throw new BadRequestException('icon_pack.invalid_content');
        }

        $this->store($pack, $data);
    }

    public function setEnabled(WebsiteIconPack $pack, bool $enabled): void
    {
        if (!$enabled && $pack->isEnabled() && $this->packs->count(['enabled' => true]) <= 1) {
            throw new BadRequestException('icon_pack.last');
        }

        $this->packs->save($pack->setEnabled($enabled), true);
    }

    public function delete(WebsiteIconPack $pack): void
    {
        $this->assertInstalled($pack);
        $count = $this->usage->countPack($pack->getSlug());

        if ($count > 0) {
            throw new BadRequestException('icon_pack.in_use', ['count' => $count]);
        }

        $this->packs->delete($pack, true);
        $this->cache->clear($pack->getSlug());
    }

    private function assertInstalled(WebsiteIconPack $pack): void
    {
        if (!$pack->isInstalled()) {
            throw new BadRequestException('icon_pack.included');
        }
    }

    private function store(WebsiteIconPack $pack, array $data): void
    {
        $this->entityManager->getConnection()->transactional(function () use ($pack, $data): void {
            $this->packs->save(
                $pack
                    ->setName($data['name'])
                    ->setVersion($data['version'])
                    ->setAuthor($data['author'])
                    ->setLicense($data['license'])
                    ->setLicenseUrl($data['licenseUrl'])
                    ->setSamples($data['samples'])
                    ->setTotal(max($pack->getTotal(), count($data['svgs']))),
                true,
            );
            $this->items->store($pack, $data['svgs']);
            $this->packs->save($pack->setTotal($this->items->count(['pack' => $pack])), true);
        });
        $this->cache->clear($pack->getSlug());
    }
}
