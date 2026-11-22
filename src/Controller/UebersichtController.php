<?php

namespace App\Controller;

use App\Entity\Verfuegbarkeit;
use App\Repository\MitarbeiterRepository;
use App\Repository\VerfuegbarkeitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class UebersichtController extends AbstractController
{
    private const ARBEITSTAGE = [6, 7];

    private const ANZAHL_TAGE = 8;

    #[Route('/', name: 'uebersicht', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        MitarbeiterRepository $mitarbeiterRepo,
        VerfuegbarkeitRepository $verfuegbarkeitRepo,
        EntityManagerInterface $em,
    ): Response {
        $istAdmin = $this->isGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            if ($istAdmin) {
                throw $this->createAccessDeniedException('Admins können nicht abstimmen.');
            }

            if (!$this->isCsrfTokenValid('abstimmen', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
            }

            $mitarbeiter = $this->getUser();
            $tag = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->request->get('tag'));
            $status = (string) $request->request->get('status');

            if ($mitarbeiter && $tag && $this->istArbeitstag($tag) && array_key_exists($status, Verfuegbarkeit::STATUS)) {
                $stimme = $verfuegbarkeitRepo->findOneBy(['mitarbeiter' => $mitarbeiter, 'tag' => $tag])
                    ?? (new Verfuegbarkeit())->setMitarbeiter($mitarbeiter)->setTag($tag);

                $stimme->setStatus($status);
                $em->persist($stimme);
                $em->flush();
            }

            return $this->redirectToRoute('uebersicht');
        }

        $tage = $this->naechsteArbeitstage();

        if (!$istAdmin) {
            $meineStimmen = [];
            foreach ($verfuegbarkeitRepo->findBy(['mitarbeiter' => $this->getUser()]) as $v) {
                $meineStimmen[$v->getTag()->format('Y-m-d')] = $v->getStatus();
            }

            return $this->render('uebersicht/meine.html.twig', [
                'tage' => $tage,
                'stimmen' => $meineStimmen,
                'optionen' => Verfuegbarkeit::STATUS,
            ]);
        }

        $tag = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->query->get('datum'));
        if (!$tag || !$this->istArbeitstag($tag)) {
            $tag = $tage[0];
        }

        $mitarbeiter = array_values(array_filter(
            $mitarbeiterRepo->findBy([], ['benutzername' => 'ASC']),
            fn ($m) => !$m->isAdmin(),
        ));

        $stimmen = [];
        foreach ($verfuegbarkeitRepo->findAmTag($tag) as $v) {
            if (!$v->getMitarbeiter()->isAdmin()) {
                $stimmen[$v->getMitarbeiter()->getId()] = $v->getStatus();
            }
        }

        return $this->render('uebersicht/index.html.twig', [
            'tag' => $tag,
            'tage' => $tage,
            'mitarbeiter' => $mitarbeiter,
            'stimmen' => $stimmen,
            'optionen' => Verfuegbarkeit::STATUS,
            'anzahl' => array_count_values($stimmen),
            'offen' => count($mitarbeiter) - count($stimmen),
        ]);
    }

    private function istArbeitstag(\DateTimeImmutable $tag): bool
    {
        return in_array((int) $tag->format('N'), self::ARBEITSTAGE, true);
    }

    private function naechsteArbeitstage(): array
    {
        $tage = [];
        $tag = new \DateTimeImmutable('today');

        while (count($tage) < self::ANZAHL_TAGE) {
            if ($this->istArbeitstag($tag)) {
                $tage[] = $tag;
            }
            $tag = $tag->modify('+1 day');
        }

        return $tage;
    }
}
