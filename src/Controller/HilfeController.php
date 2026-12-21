<?php

namespace App\Controller;

use App\Service\HilfeAssistent;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HilfeController extends AbstractController
{
    #[Route('/hilfe', name: 'hilfe', methods: ['GET', 'POST'])]
    public function index(Request $request, HilfeAssistent $assistent, LoggerInterface $logger): Response
    {
        $frage = '';
        $antwort = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('hilfe', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
            }

            $frage = mb_substr(trim((string) $request->request->get('frage')), 0, 300);

            $request->getSession()->save();

            if ($frage !== '') {
                try {
                    $antwort = $assistent->antworten($frage);
                } catch (\RuntimeException $e) {
                    $logger->error($e->getMessage());
                    $antwort = 'Der Assistent ist gerade nicht erreichbar.';
                }
            }
        }

        return $this->render('hilfe/index.html.twig', ['frage' => $frage, 'antwort' => $antwort]);
    }
}
