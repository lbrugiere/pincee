<?php

namespace App\Tests\Service;

use App\Service\CloudinaryClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CloudinaryClientTest extends TestCase
{
    public function testServiceIsInactiveWithoutConfiguration(): void
    {
        $client = new CloudinaryClient(new MockHttpClient(), '');

        self::assertFalse($client->isConfigured());
    }

    public function testUploadReturnsPublicUrl(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($file, 'contenu-image');

        $httpClient = new MockHttpClient(new MockResponse(
            json_encode(['secure_url' => 'https://res.cloudinary.com/demo/image/upload/v1/pincee/recipes/abc.jpg']),
            ['response_headers' => ['content-type: application/json']]
        ));

        $client = new CloudinaryClient($httpClient, 'cloudinary://123:secret@demo');

        self::assertTrue($client->isConfigured());
        self::assertSame(
            'https://res.cloudinary.com/demo/image/upload/v1/pincee/recipes/abc.jpg',
            $client->upload($file, 'pincee/recipes')
        );

        unlink($file);
    }

    public function testPublicIdIsExtractedFromUrl(): void
    {
        $client = new CloudinaryClient(new MockHttpClient(), 'cloudinary://123:secret@demo');

        self::assertSame(
            'pincee/recipes/abc',
            $client->extractPublicId('https://res.cloudinary.com/demo/image/upload/v1700000000/pincee/recipes/abc.jpg')
        );
    }
}
