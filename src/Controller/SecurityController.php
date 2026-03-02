<?php

namespace App\Controller;

use LogicException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Si l'utilisateur est DÉJÀ connecté, on le redirige directement
        if ($this->getUser()) {
            return $this->redirectToRoute('app_collection');
        }

        // Récupère l'erreur de connexion s'il y en a une (ex: Mauvais mot de passe)
        $error = $authenticationUtils->getLastAuthenticationError();

        // Récupère le dernier identifiant tapé (pour pré-remplir le champ et lui éviter de retaper)
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        // Cette méthode ne sera jamais exécutée directement.
        // Symfony intercepte cette route en arrière-plan et détruit la session utilisateur tout seul
        throw new LogicException('Cette méthode peut rester vide - elle sera interceptée par le firewall.');
    }
}
