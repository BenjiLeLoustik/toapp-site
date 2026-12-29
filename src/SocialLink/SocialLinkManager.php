<?php

declare(strict_types=1);

namespace App\SocialLink;

use App\Entity\WebsiteSocialLink;
use App\Icon\SvgSanitizer;
use App\Repository\WebsiteSocialLinkRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;

class SocialLinkManager
{
    public function __construct(
        private WebsiteSocialLinkRepository $links,
        private PositionSorter $sorter,
        private SvgSanitizer $sanitizer,
    ) {
    }

    public function find(int $id): WebsiteSocialLink
    {
        return $this->links->find($id) ?? throw new NotFoundException('social_link.not_found');
    }

    public function data(WebsiteSocialLink $link): array
    {
        return [
            'name' => $link->getName(),
            'url' => $link->getUrl(),
            'icon' => $link->getIcon(),
            'enabled' => $link->isEnabled(),
        ];
    }

    public function create(array $data): void
    {
        $this->update((new WebsiteSocialLink())->setPosition($this->sorter->next($this->links)), $data);
    }

    public function update(WebsiteSocialLink $link, array $data): void
    {
        $icon = trim((string) $data['icon']);
        $icon = (str_starts_with($icon, '<') ? $this->sanitizer->sanitize($icon) : $icon)
            ?? throw new BadRequestException('social_link.invalid_icon');

        $this->links->save(
            $link
                ->setName((string) $data['name'])
                ->setUrl((string) $data['url'])
                ->setIcon($icon)
                ->setEnabled((bool) $data['enabled']),
            true,
        );
    }

    public function setEnabled(WebsiteSocialLink $link, bool $enabled): void
    {
        $this->links->save($link->setEnabled($enabled), true);
    }

    public function delete(WebsiteSocialLink $link): void
    {
        $this->links->delete($link, true);
    }
}
