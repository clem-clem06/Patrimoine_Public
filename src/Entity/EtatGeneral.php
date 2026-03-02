<?php

namespace App\Entity;

use App\Repository\EtatGeneralRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EtatGeneralRepository::class)]
#[ORM\Table(name: 'etat_general')]
class EtatGeneral
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'Id', type: 'integer')]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\Column(name: 'Etat', length: 25)]
    private ?string $etat = null;

    public function getEtat(): ?string {
        return $this->etat;
    }
    public function setEtat(string $etat): self {
        $this->etat = $etat;
        return $this;
    }

    public function __toString(): string
    {
        // Retourne le champ que tu veux afficher par défaut (nom, libelle...)
        return $this->etat;
    }
}
