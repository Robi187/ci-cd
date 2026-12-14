<?php

namespace App\Controller;

use App\Entity\Mitarbeiter;
use App\Repository\MitarbeiterRepository;
use App\Repository\VerfuegbarkeitRepository;
use App\Service\UebersichtCache;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class MitarbeiterController extends AbstractController
{
    #[Route('/mitarbeiter', name: 'mitarbeiter_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        MitarbeiterRepository $repo,
        EntityManagerInterface $em,
        UebersichtCache $uebersichtCache,
        UserPasswordHasherInterface $hasher,
    ): Response {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('mitarbeiter_anlegen', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
            }

            $benutzername = trim((string) $request->request->get('benutzername'));
            $passwort = (string) $request->request->get('passwort');

            $vergeben = $repo->findOneBy(['benutzername' => $benutzername]) !== null;

            if ($benutzername !== '' && $passwort !== '' && !$vergeben) {
                $mitarbeiter = (new Mitarbeiter())
                    ->setBenutzername($benutzername)
                    ->setRoles($request->request->has('admin') ? ['ROLE_ADMIN'] : []);
                $mitarbeiter->setPassword($hasher->hashPassword($mitarbeiter, $passwort));

                $em->persist($mitarbeiter);
                $em->flush();
                $uebersichtCache->leeren();
            }

            return $this->redirectToRoute('mitarbeiter_index');
        }

        return $this->render('mitarbeiter/index.html.twig', [
            'mitarbeiter' => $repo->findBy([], ['benutzername' => 'ASC']),
        ]);
    }

    #[Route('/mitarbeiter/{id}/loeschen', name: 'mitarbeiter_loeschen', methods: ['POST'])]
    public function loeschen(
        Request $request,
        Mitarbeiter $mitarbeiter,
        VerfuegbarkeitRepository $verfuegbarkeitRepo,
        EntityManagerInterface $em,
        UebersichtCache $uebersichtCache,
    ): Response {
        if (!$this->isCsrfTokenValid('mitarbeiter_loeschen', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
        }

        if ($mitarbeiter !== $this->getUser()) {
            $verfuegbarkeitRepo->loescheVonMitarbeiter($mitarbeiter);
            $em->remove($mitarbeiter);
            $em->flush();
            $uebersichtCache->leeren();
        }

        return $this->redirectToRoute('mitarbeiter_index');
    }
}
