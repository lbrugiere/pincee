<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Constraints\File;

class RecipeImageManager
{
    public function __construct(
        private readonly string $recipesDirectory,
        private readonly ValidatorInterface $validator
    ) {
    }

    public function upload(UploadedFile $imageFile): string
    {
        $errors = $this->validator->validate($imageFile, [
            new File(
                maxSize: '5M',
                mimeTypes: [
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                ],
                mimeTypesMessage: 'Veuillez choisir une image au format JPEG, PNG ou WebP.',
                maxSizeMessage: 'Votre image ne doit pas dépasser 5 Mo.'
            ),
        ]);

        if (count($errors) > 0) {
            throw new \InvalidArgumentException($errors[0]->getMessage());
        }

        $newFilename = bin2hex(random_bytes(16)) . '.' . $imageFile->guessExtension();

        $imageFile->move($this->recipesDirectory, $newFilename);

        return $newFilename;
    }

    public function delete(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        // Empêcher toute suppression en dehors du dossier des recettes
        if (basename($filename) !== $filename) {
            return;
        }

        $filePath = $this->recipesDirectory . '/' . $filename;

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }
}
