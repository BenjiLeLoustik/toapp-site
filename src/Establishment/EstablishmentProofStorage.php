<?php

declare(strict_types=1);

namespace App\Establishment;

use App\Helper\StringHelper;
use App\Shared\Exception\BadRequestException;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Component\Http\Request\UploadedFile;

class EstablishmentProofStorage
{
    public const MAX_SIZE = '10M';

    public const MIME_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const DIRECTORY = 'var/private/establishments';

    public function __construct(
        #[Autowire(param: 'kernel.root_path')]
        private string $rootPath,
    ) {
    }

    public function store(UploadedFile $file): array
    {
        $extension = self::MIME_TYPES[(string) $file->getMimeType()] ?? null;

        if ($extension === null) {
            throw new BadRequestException('establishment.proof_invalid');
        }

        $name = StringHelper::token() . '.' . $extension;
        $file->move($this->directory(), $name);

        return [$name, mb_substr($file->getClientOriginalName(), 0, 150)];
    }

    public function path(?string $name): ?string
    {
        if ($name === null || $name !== basename($name)) {
            return null;
        }

        $path = $this->directory() . '/' . $name;

        return is_file($path) ? $path : null;
    }

    public function remove(?string $name): void
    {
        $path = $this->path($name);

        if ($path !== null) {
            unlink($path);
        }
    }

    private function directory(): string
    {
        return rtrim($this->rootPath, '/') . '/' . self::DIRECTORY;
    }
}
