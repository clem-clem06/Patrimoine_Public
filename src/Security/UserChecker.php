<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof Utilisateur) {
            return;
        }

        if ($user->getSupprimer() === 'oui') {
            // Le message que l'utilisateur verra sur la page de login
            throw new CustomUserMessageAccountStatusException('Votre compte a été désactivé. Veuillez contacter le service informatique.');
        }
    }

    /**
     * Cette méthode est obligatoire car définie dans l'interface,
     * mais on peut la laisser vide.
     */
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
    }
}
