<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccessControlTest extends WebTestCase
{
    public function testVisitorIsRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/carnet');

        self::assertResponseRedirects('/login');
    }
}