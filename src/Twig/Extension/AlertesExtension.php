<?php

namespace App\Twig\Extension;

use App\Twig\Runtime\AlertesExtensionRuntime;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AlertesExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [];
    }

    public function getFunctions(): array
    {
        return [
            // On déclare notre fonction 'has_alertes'
            // Elle va appeler la méthode 'checkAlertes' dans le fichier Runtime
            new TwigFunction('has_alertes', [AlertesExtensionRuntime::class, 'checkAlertes']),
        ];
    }
}
