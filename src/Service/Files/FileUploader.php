<?php

declare(strict_types=1);

namespace App\Service\Files;

use App\Entity\MediaObject;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validator\ValidatorInterface;

readonly class FileUploader
{
    public function __construct(
        private ValidatorInterface $validator,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @throws FileUploaderException
     */
    public function uploadFile(UploadedFile $file, User $user): MediaObject
    {
        $mediaObject = new MediaObject($user);
        $mediaObject->setFile($file);

        $errors = [];
        foreach ($this->validator->validate($mediaObject) as $violation) {
            $errors[] = $violation->getMessage();
        }

        if (count($errors) > 0) {
            throw new FileUploaderException($errors);
        }

        $this->entityManager->persist($mediaObject);
        $this->entityManager->flush();

        return $mediaObject;
    }
}
