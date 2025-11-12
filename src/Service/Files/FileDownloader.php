<?php

declare(strict_types=1);

namespace App\Service\Files;

use App\Entity\MediaObject;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FileDownloader
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/media')]
        private readonly string $mediaDirectory,
    ) {
    }

    public function createSecureDownloadResponse(MediaObject $mediaObject): BinaryFileResponse
    {
        $safeFilePath = $this->validateAndResolvePath($mediaObject->getFilePath());

        if (!file_exists($safeFilePath) || !is_readable($safeFilePath)) {
            throw new NotFoundHttpException('file not found');
        }

        return new BinaryFileResponse($safeFilePath);
    }

    private function validateAndResolvePath(?string $filePath): string
    {
        if (!$filePath) {
            throw new NotFoundHttpException('Invalid file path');
        }

        $safeFilename = basename($filePath);
        $fullPath = "{$this->mediaDirectory}/{$safeFilename}";

        $realMediaDir = realpath($this->mediaDirectory);
        $realFullPath = realpath($fullPath);

        if (!$realFullPath || !$realMediaDir || !str_starts_with($realFullPath, $realMediaDir)) {
            throw new NotFoundHttpException('Invalid file path');
        }

        return $realFullPath;
    }
}
