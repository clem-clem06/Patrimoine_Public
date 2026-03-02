<?php

namespace App\Controller;

use App\Repository\PretRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MODERATEUR')]
class AlertesController extends AbstractController
{
    #[Route('/alertes', name: 'app_alertes')]
    public function index(PretRepository $pretRepo): Response
    {
        // Le Repository s'occupe de faire la requête ET de trier les résultats
        $alertes = $pretRepo->findAlertesExpirationTriees(14);

        return $this->render('alertes/index.html.twig', [
            'prets_entrants' => $alertes['entrants'],
            'prets_sortants' => $alertes['sortants'],
        ]);
    }
}
