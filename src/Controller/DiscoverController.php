<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DiscoverController extends AbstractController
{
    #[Route('/', name: 'app_discover')]
    public function index(): Response
    {
        return $this->render('discover/index.html.twig');
    }
}
