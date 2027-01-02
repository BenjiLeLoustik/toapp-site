<?php

declare(strict_types=1);

namespace App\Help;

use App\Entity\HelpArticle;
use App\Entity\HelpCategory;
use App\Repository\HelpCategoryRepository;
use App\Shared\Exception\BadRequestException;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Package\Orm\OrmManagerInterface;

class HelpStarter
{
    public function __construct(
        private HelpCategoryRepository $categories,
        private OrmManagerInterface $orm,
        #[Autowire('%kernel.root_path%/defaults/help.php')]
        private string $file,
    ) {
    }

    public function create(string $locale): void
    {
        if ($this->categories->count() > 0) {
            throw new BadRequestException('help.already_started');
        }

        $position = 0;

        foreach (require $this->file as $index => $data) {
            $category = (new HelpCategory())->setIcon($data['icon'])->setPosition($index);
            $category->getOrCreateTranslation($locale)
                ->setName($data['name'])
                ->setDescription($data['description']);
            $this->orm->persist($category);

            foreach ($data['articles'] as $item) {
                $article = (new HelpArticle())
                    ->setCategory($category)
                    ->setIcon($item['icon'])
                    ->setFeatured($item['featured'] ?? false)
                    ->setPosition($position++);
                $article->getOrCreateTranslation($locale)
                    ->setTitle($item['title'])
                    ->setExcerpt($item['excerpt'])
                    ->setContent(trim($item['content']));
                $this->orm->persist($article);
            }
        }

        $this->orm->flush();
    }
}
