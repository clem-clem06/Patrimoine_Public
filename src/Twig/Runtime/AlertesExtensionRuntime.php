<?php

namespace App\Twig\Runtime;

use App\Repository\PretRepository;
use Twig\Extension\RuntimeExtensionInterface;

class AlertesExtensionRuntime implements RuntimeExtensionInterface
{
    private $pretRepository;

    // On injecte le Repository dans le constructeur
    public function __construct(PretRepository $pretRepository)
    {
        $this->pretRepository = $pretRepository;
    }

    // C'est cette fonction qui est appelée par Twig
    public function checkAlertes(): bool
    {
        // On cherche les prêts qui expirent dans 15 jours (ou moins)
        $alertes = $this->pretRepository->findAlertesExpiration(15);

        // Si on en trouve au moins un, on renvoie VRAI (pour afficher le point rouge)
        return count($alertes) > 0;
    }
}
