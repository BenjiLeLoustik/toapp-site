<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\Product;
use App\Entity\ProductPhoto;
use App\Establishment\EstablishmentManager;
use App\Repository\ProductRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Request\UploadedFile;
use NeoPHP\Component\Upload\Exception\UploadException;
use NeoPHP\Component\Upload\UploadManagerInterface;
use NeoPHP\Component\Validator\Constraint\File;
use NeoPHP\Package\Image\Exception\ImageException;
use NeoPHP\Package\Image\ImageManagerInterface;

class ProductPhotoManager
{
    public const MAX_PHOTOS = EstablishmentManager::MAX_PHOTOS;

    private const DIRECTORY = 'products';

    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private ProductRepository $products,
        private UploadManagerInterface $uploads,
        private ImageManagerInterface $optimizer,
    ) {
    }

    public function add(Product $product, array $files): void
    {
        $files = array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile));
        $count = $product->getPhotos()->count();

        if ($count + count($files) > self::MAX_PHOTOS) {
            throw new BadRequestException('establishment.photos_limit', ['max' => self::MAX_PHOTOS]);
        }

        foreach ($files as $file) {
            $product->addPhoto((new ProductPhoto())->setPath($this->store($product, $file))->setPosition($count++));
        }

        $this->products->save($product, true);
    }

    public function remove(Product $product, int $id): void
    {
        $photo = $this->find($product, $id);
        $product->removePhoto($photo);
        $this->products->save($product, true);
        $this->forget([$photo->getPath()]);
    }

    public function assignColor(Product $product, int $id, string $color): void
    {
        $this->find($product, $id)->setColorName(array_key_exists($color, $product->getColors()) ? $color : null);
        $this->products->save($product, true);
    }

    public function move(Product $product, int $id, int $direction): void
    {
        $photos = array_values(iterator_to_array($product->getPhotos(), false));
        $index = array_search($this->find($product, $id), $photos, true);
        $target = $index + ($direction < 0 ? -1 : 1);

        if (!isset($photos[$target])) {
            return;
        }

        [$photos[$index], $photos[$target]] = [$photos[$target], $photos[$index]];

        foreach ($photos as $position => $photo) {
            $photo->setPosition($position);
        }

        $this->products->save($product, true);
    }

    public function forget(array $paths): void
    {
        foreach ($paths as $path) {
            $this->optimizer->forget($this->uploads->path($path));

            try {
                $this->uploads->delete($path);
            } catch (UploadException) {
                continue;
            }
        }
    }

    private function find(Product $product, int $id): ProductPhoto
    {
        foreach ($product->getPhotos() as $photo) {
            if ($photo->getId() === $id) {
                return $photo;
            }
        }

        throw new NotFoundException('establishment.photo_not_found');
    }

    private function store(Product $product, UploadedFile $file): string
    {
        try {
            $path = $this->uploads->store($file, self::DIRECTORY . '/' . $product->getId(), [
                'max_size' => File::parseSize('8M'),
                'mime_types' => self::TYPES,
            ]);
        } catch (UploadException $exception) {
            throw new BadRequestException('establishment.photo_invalid', ['name' => $file->getClientOriginalName()], $exception);
        }

        try {
            return $this->optimizer->optimize($path);
        } catch (ImageException $exception) {
            $this->uploads->delete($path);

            throw new BadRequestException('establishment.photo_invalid', ['name' => $file->getClientOriginalName()], $exception);
        }
    }
}
