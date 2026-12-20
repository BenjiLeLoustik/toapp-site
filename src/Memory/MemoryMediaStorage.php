<?php

declare(strict_types=1);

namespace App\Memory;

use App\Entity\Event;
use App\Entity\MemoryMedia;
use App\Memory\Enum\MemoryMediaType;
use App\Shared\Exception\BadRequestException;
use NeoPHP\Component\Http\Request\UploadedFile;
use NeoPHP\Component\Upload\Exception\UploadException;
use NeoPHP\Component\Upload\UploadManagerInterface;
use NeoPHP\Component\Validator\Constraint\File;
use NeoPHP\Package\Image\Exception\ImageException;
use NeoPHP\Package\Image\ImageManagerInterface;

class MemoryMediaStorage
{
    public const MAX_FILES = 10;

    public const IMAGE_MAX_SIZE = '15M';

    public const VIDEO_MAX_SIZE = '60M';

    public const IMAGE_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public const VIDEO_TYPES = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
    ];

    private const DIRECTORY = 'memories';

    public function __construct(
        private UploadManagerInterface $uploads,
        private ImageManagerInterface $images,
    ) {
    }

    public static function accept(): string
    {
        return implode(',', [...array_keys(self::IMAGE_TYPES), ...array_keys(self::VIDEO_TYPES)]);
    }

    public function store(Event $event, UploadedFile $file, int $position): MemoryMedia
    {
        $video = isset(self::VIDEO_TYPES[(string) $file->getMimeType()]);
        $directory = self::DIRECTORY . '/' . $event->getId();

        try {
            $path = $this->uploads->store($file, $directory, [
                'max_size' => File::parseSize($video ? self::VIDEO_MAX_SIZE : self::IMAGE_MAX_SIZE),
                'mime_types' => $video ? self::VIDEO_TYPES : self::IMAGE_TYPES,
            ]);
        } catch (UploadException $exception) {
            throw new BadRequestException('memory.media_invalid', ['name' => $file->getClientOriginalName()], $exception);
        }

        if (!$video && !str_ends_with($path, '.gif')) {
            try {
                $path = $this->images->optimize($path);
            } catch (ImageException $exception) {
                $this->uploads->delete($path);

                throw new BadRequestException('memory.media_invalid', ['name' => $file->getClientOriginalName()], $exception);
            }
        }

        return (new MemoryMedia())
            ->setType($video ? MemoryMediaType::Video : MemoryMediaType::Image)
            ->setPath($path)
            ->setPosition($position);
    }

    public function remove(MemoryMedia $media): void
    {
        if (!$media->isVideo()) {
            $this->images->forget($this->uploads->path($media->getPath()));
        }

        try {
            $this->uploads->delete($media->getPath());
        } catch (UploadException) {
        }
    }
}
