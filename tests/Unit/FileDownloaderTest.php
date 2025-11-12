<?php

namespace App\Tests\Unit;

use App\Entity\MediaObject;
use App\Service\Files\FileDownloader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FileDownloaderTest extends TestCase
{
    private string $testMediaDirectory;
    private FileDownloader $fileDownloader;

    protected function setUp(): void
    {
        $this->testMediaDirectory = __DIR__ . '/../fixtures';
        $this->fileDownloader = new FileDownloader($this->testMediaDirectory);

    }

    /**
     * @dataProvider maliciousPathProvider
     */
    public function testCannotAccessFileFromDifferentDirectory(?string $maliciousPath): void
    {

        $mediaObjectMock = $this->createMock(MediaObject::class);
        $mediaObjectMock->method('getFilePath')->willReturn($maliciousPath);

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Invalid file path');

        $this->fileDownloader->createSecureDownloadResponse($mediaObjectMock);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function maliciousPathProvider(): array
    {
        return [
            'classic path traversal' => ['../../../etc/passwd'],
            'Windows path traversal' => ['..\\..\\..\\windows\\system32\\drivers\\etc\\hosts'],
            'Null byte injection' => ['../../../etc/passwd%00.png'],
            'Encoded path traversal' => ['..%2F..%2F..%2Fetc%2Fpasswd'],
            'Double encoded' => ['..%252F..%252F..%252Fetc%252Fpasswd'],
            'Absolute path' => ['/etc/passwd'],
            'Mixed separators' => ['../..\\../etc/passwd'],
            'path outside the media folder' => ['../data/photo_2.png'],
            'empty string' => [''],
            'null' => [null],
        ];
    }

    /**
     * @dataProvider validFilePathProvider
     */
    public function testDownloadFileWithValidPath($validFilePath)
    {
        $mockMediaObject = $this->createMock(MediaObject::class);
        $mockMediaObject->method('getFilePath')->willReturn($validFilePath);

        $response = $this->fileDownloader->createSecureDownloadResponse($mockMediaObject);

        $this->assertTrue($response->isSuccessful());
    }

    /**
     * @return array<string, string[]>
     */
    public static function validFilePathProvider(): array
    {
        return [
            'simple file path' => ['photo.png'],
            'previous path should be removed' => ['path/to/photo.png'],
            'file with whitespace' => ['photo new.png'],
        ];
    }


}
