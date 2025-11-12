<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\MediaObject;
use App\Entity\User;
use App\Security\Voter\MediaObjectVoter;
use App\Service\Files\FileDownloader;
use App\Service\Files\FileUploader;
use App\Service\Files\FileUploaderException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\CssSelector\Exception\InternalErrorException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MediaObjectController extends AbstractController
{
    /**
     * @throws InternalErrorException
     */
    #[Route('/media-object-download/{id}', name: 'app_media_object_download')]
    #[IsGranted(MediaObjectVoter::VIEW, 'mediaObject')]
    public function download(
        MediaObject $mediaObject,
        FileDownloader $fileDownloader,
    ): BinaryFileResponse {
        return $fileDownloader->createSecureDownloadResponse($mediaObject);
    }

    #[Route('/media-object-upload', name: 'app_media_object_upload', methods: ['POST'])]
    public function uploadImage(
        Request $request,
        UrlGeneratorInterface $urlGenerator,
        FileUploader $fileUploader,
    ): JsonResponse {
        /** @var ?UploadedFile $image */
        $image = $request->files->get('file');

        if (!$image) {
            return new JsonResponse(['error' => 'No file uploaded'], 400);
        }
        /** @var User $user */
        $user = $this->getUser();

        try {
            $mediaObject = $fileUploader->uploadFile($image, $user);
        } catch (FileUploaderException $exception) {
            return new JsonResponse(
                [
                    'error' => 'File could not be uploaded',
                    'violations' => $exception->getValidationErrors(),
                ],
                status: 422
            );
        }

        return $this->json([
            'id' => $mediaObject->getId(),
            'link' => $urlGenerator->generate('app_media_object_download', ['id' => $mediaObject->getId()]),
        ]);
    }
}
