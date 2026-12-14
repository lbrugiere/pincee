<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Constraints\File;

class RecipeImageManager
{
    public function __construct(
        private readonly string $recipesDirectory,
        private readonly ValidatorInterface $validator,
        private readonly CloudinaryClient $cloudinary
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

        // Production : le disque est éphémère, l'image est envoyée chez Cloudinary
        if ($this->cloudinary->isConfigured()) {
            return $this->cloudinary->upload($imageFile->getPathname(), 'pincee/recipes');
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

        // Image hébergée chez Cloudinary
        if (str_starts_with($filename, 'https://')) {
            if ($this->cloudinary->isConfigured()) {
                $this->cloudinary->deleteByUrl($filename);
            }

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
