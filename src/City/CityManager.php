<?php

declare(strict_types=1);

namespace App\City;

use App\Entity\City;
use App\Event\EventEditor;
use App\Repository\CityRepository;
use App\Repository\EventRepository;
use App\Service\ImageStorage;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use NeoPHP\Component\Http\Request\UploadedFile;
use Throwable;

class CityManager
{
    private const IMAGE_DIRECTORY = 'uploads/cities';

    private const IMAGE_WIDTH = 1200;

    private const IMAGE_HEIGHT = 900;

    public function __construct(
        private CityRepository $cities,
        private EventRepository $events,
        private EventEditor $editor,
        private ImageStorage $images,
        private PositionSorter $sorter,
        private CityImageFinder $finder,
    ) {
    }

    public function find(int $id): City
    {
        return $this->cities->find($id) ?? throw new NotFoundException('city.not_found');
    }

    public function create(array $data, ?UploadedFile $image): City
    {
        $locality = $this->editor->locality($data['locality']) ?? throw new NotFoundException('city.not_found');
        $city = $this->cities->findOrCreate($locality);

        if ($city->getId() !== null) {
            throw new BadRequestException('city.already_added');
        }

        $this->save($city, $data, $image);

        return $city;
    }

    public function data(City $city): array
    {
        return [
            'featured' => $city->isFeatured(),
            'removeImage' => false,
        ];
    }

    public function update(City $city, array $data, ?UploadedFile $image): void
    {
        $this->save($city, $data, $image);
    }

    public function chooseImage(City $city, int $fileId): void
    {
        $image = $this->finder->find($fileId);
        $file = $this->finder->download($image);

        try {
            $path = $this->images->storeCroppedFile($file, self::IMAGE_DIRECTORY, self::IMAGE_WIDTH, self::IMAGE_HEIGHT);
        } finally {
            $this->finder->discard($file);
        }

        $previous = $city->getImagePath();

        try {
            $this->cities->save($city->setImagePath($path)->setImageCredit($image->author, $image->license, $image->source), true);
        } catch (Throwable $exception) {
            $this->images->remove($path, self::IMAGE_DIRECTORY);

            throw $exception;
        }

        $this->images->remove($previous, self::IMAGE_DIRECTORY);
    }

    public function delete(City $city): void
    {
        if ($this->events->count(['city' => $city]) > 0) {
            throw new BadRequestException('city.in_use');
        }

        $image = $city->getImagePath();
        $this->cities->delete($city, true);
        $this->images->remove($image, self::IMAGE_DIRECTORY);
    }

    private function save(City $city, array $data, ?UploadedFile $image): void
    {
        $featured = (bool) $data['featured'];

        if ($featured !== $city->isFeatured()) {
            $city->setPosition($featured ? $this->sorter->next($this->cities, ['featured' => true]) : 0);
        }

        $previous = $city->getImagePath();
        $stored = $image === null
            ? null
            : $this->images->storeCropped($image, self::IMAGE_DIRECTORY, self::IMAGE_WIDTH, self::IMAGE_HEIGHT);
        $path = $stored ?? (!empty($data['removeImage']) ? null : $previous);

        if ($path !== $previous) {
            $city->setImageCredit(null, null, null);
        }

        try {
            $this->cities->save($city->setFeatured($featured)->setImagePath($path), true);
        } catch (Throwable $exception) {
            $this->images->remove($stored, self::IMAGE_DIRECTORY);

            throw $exception;
        }

        if ($path !== $previous) {
            $this->images->remove($previous, self::IMAGE_DIRECTORY);
        }
    }
}
