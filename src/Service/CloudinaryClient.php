<?php

namespace App\Service;

use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Envoi et suppression d'images sur Cloudinary via son API HTTP.
 *
 * En production, le disque du serveur est éphémère : les photos ne peuvent pas
 * y rester. Si CLOUDINARY_URL n'est pas renseignée (développement), le service
 * est inactif et RecipeImageManager continue d'utiliser le dossier local.
 */
class CloudinaryClient
{
    private const API_URL = 'https://api.cloudinary.com/v1_1/%s/image/%s';

    private ?string $cloudName = null;
    private ?string $apiKey = null;
    private ?string $apiSecret = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        ?string $cloudinaryUrl = null
    ) {
        // Format : cloudinary://API_KEY:API_SECRET@CLOUD_NAME
        if ($cloudinaryUrl !== null && $cloudinaryUrl !== '') {
            $parts = parse_url($cloudinaryUrl);

            if (
                ($parts['scheme'] ?? null) === 'cloudinary'
                && isset($parts['user'], $parts['pass'], $parts['host'])
            ) {
                $this->apiKey = urldecode($parts['user']);
                $this->apiSecret = urldecode($parts['pass']);
                $this->cloudName = $parts['host'];
            }
        }
    }

    public function isConfigured(): bool
    {
        return $this->cloudName !== null;
    }

    /**
     * Envoie un fichier et retourne son adresse HTTPS publique.
     */
    public function upload(string $filePath, string $folder): string
    {
        $timestamp = time();

        $formData = new FormDataPart([
            'file' => DataPart::fromPath($filePath),
            'folder' => $folder,
            'api_key' => $this->apiKey,
            'timestamp' => (string) $timestamp,
            'signature' => $this->sign(['folder' => $folder, 'timestamp' => $timestamp]),
        ]);

        try {
            $response = $this->httpClient->request(
                'POST',
                sprintf(self::API_URL, $this->cloudName, 'upload'),
                [
                    'headers' => $formData->getPreparedHeaders()->toArray(),
                    'body' => $formData->bodyToIterable(),
                ]
            );

            $data = $response->toArray();
        } catch (\Throwable) {
            throw new \InvalidArgumentException(
                'L’image n’a pas pu être enregistrée. Veuillez réessayer.'
            );
        }

        if (!isset($data['secure_url']) || !is_string($data['secure_url'])) {
            throw new \InvalidArgumentException(
                'L’image n’a pas pu être enregistrée. Veuillez réessayer.'
            );
        }

        return $data['secure_url'];
    }

    /**
     * Supprime une image à partir de son adresse publique.
     * Une erreur de suppression ne doit jamais bloquer l'utilisateur.
     */
    public function deleteByUrl(string $url): void
    {
        $publicId = $this->extractPublicId($url);

        if ($publicId === null) {
            return;
        }

        $timestamp = time();

        try {
            $this->httpClient->request(
                'POST',
                sprintf(self::API_URL, $this->cloudName, 'destroy'),
                [
                    'body' => [
                        'public_id' => $publicId,
                        'api_key' => $this->apiKey,
                        'timestamp' => (string) $timestamp,
                        'signature' => $this->sign(['public_id' => $publicId, 'timestamp' => $timestamp]),
                    ],
                ]
            )->getStatusCode();
        } catch (\Throwable) {
            // L'image restera orpheline chez Cloudinary : sans gravité.
        }
    }

    /**
     * https://res.cloudinary.com/nom/image/upload/v123/pincee/recipes/abc.jpg
     * donne pincee/recipes/abc
     */
    public function extractPublicId(string $url): ?string
    {
        if (preg_match('#/upload/(?:[^/]+,[^/]+/)?(?:v\d+/)?(.+)\.[a-zA-Z0-9]+$#', $url, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    /**
     * Signature Cloudinary : paramètres triés par nom, joints par « & »,
     * suivis du secret, puis hachés en SHA-1.
     *
     * @param array<string, string|int> $params
     */
    private function sign(array $params): string
    {
        ksort($params);

        $toSign = implode('&', array_map(
            static fn (string $key, string|int $value): string => $key . '=' . $value,
            array_keys($params),
            $params
        ));

        return sha1($toSign . $this->apiSecret);
    }
}
