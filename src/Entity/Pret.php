<?php

namespace App\Entity;

use App\Repository\PretRepository;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PretRepository::class)]
#[ORM\Table(name: 'pret')]
class Pret
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'Id', type: 'integer')]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\ManyToOne(targetEntity: ObjetCollection::class)]
    #[ORM\JoinColumn(name: 'Id_collection', referencedColumnName: 'Id', nullable: false, onDelete: 'CASCADE')]
    private ?ObjetCollection $objet = null;

    #[ORM\Column(name: 'Sens', length: 20, nullable: false, options: ['default' => 'sortant'])]
    private ?string $sens = 'sortant';

    #[ORM\Column(name: 'Organisme', length: 150, nullable: false)]
    private ?string $organisme = null;

    #[ORM\Column(name: 'Emplacement_exact', length: 200, nullable: true)]
    private ?string $emplacementExact = null;

    #[ORM\Column(name: 'Date_pret', type: Types::DATE_MUTABLE, nullable: false)]
    private ?DateTimeInterface $datePret = null;

    #[ORM\Column(name: 'Date_retour', type: Types::DATE_MUTABLE, nullable: false)]
    private ?DateTimeInterface $dateRetour = null;

    #[ORM\Column(name: 'Statut', length: 20, nullable: false, options: ['default' => 'en_cours'])]
    private ?string $statut = 'en_cours';

    // --- GETTERS & SETTERS ---

    public function getObjet(): ?ObjetCollection
    {
        return $this->objet;
    }

    public function setObjet(?ObjetCollection $objet): static
    {
        $this->objet = $objet;
        return $this;
    }

    public function getSens(): ?string
    {
        return $this->sens;
    }

    public function setSens(string $sens): static
    {
        $this->sens = $sens;
        return $this;
    }

    public function getOrganisme(): ?string
    {
        return $this->organisme;
    }

    public function setOrganisme(string $organisme): static
    {
        $this->organisme = $organisme;
        return $this;
    }

    public function getEmplacementExact(): ?string
    {
        return $this->emplacementExact;
    }

    public function setEmplacementExact(?string $emplacementExact): static
    {
        $this->emplacementExact = $emplacementExact;
        return $this;
    }

    public function getDatePret(): ?DateTimeInterface
    {
        return $this->datePret;
    }

    public function setDatePret(DateTimeInterface $datePret): static
    {
        $this->datePret = $datePret;
        return $this;
    }

    public function getDateRetour(): ?DateTimeInterface
    {
        return $this->dateRetour;
    }

    public function setDateRetour(DateTimeInterface $dateRetour): static
    {
        $this->dateRetour = $dateRetour;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;
        return $this;
    }
}
