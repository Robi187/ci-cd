<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DatenschutzController extends AbstractController
{
    #[Route('/datenschutz', name: 'datenschutz', methods: ['GET'])]
    public function index(
        #[Autowire('%app.aufbewahrung_tage%')] int $aufbewahrungTage,
    ): Response {
        return $this->render('datenschutz/index.html.twig', [
            'aufbewahrung_tage' => $aufbewahrungTage,
        ]);
    }
}
