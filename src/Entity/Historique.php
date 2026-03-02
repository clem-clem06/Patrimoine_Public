<?php

namespace App\Entity;

use App\Repository\HistoriqueRepository;
use DateTime;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HistoriqueRepository::class)]
#[ORM\Table(name: 'historique')]
class Historique
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'Id', type: 'integer')]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'Id_utilisateur', referencedColumnName: 'Id', nullable: false)]
    private ?Utilisateur $utilisateur = null;

    #[ORM\Column(name: 'Date_action', type: Types::DATETIME_MUTABLE, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?DateTimeInterface $dateAction;

    #[ORM\Column(name: 'Type_action', length: 10)]
    private ?string $typeAction = null;

    #[ORM\Column(name: 'Table_concernee', length: 50)]
    private ?string $tableConcernee = null;

    #[ORM\Column(name: 'Id_enregistrement', type: 'integer')]
    private ?int $idEnregistrement = null;

    #[ORM\Column(name: 'Champ_modifie', length: 50)]
    private ?string $champModifie = null;

    #[ORM\Column(name: 'Ancienne_valeur', type: Types::TEXT, nullable: true)]
    private ?string $ancienneValeur = null;

    #[ORM\Column(name: 'Nouvelle_valeur', type: Types::TEXT, nullable: true)]
    private ?string $nouvelleValeur = null;

    public function __construct()
    {
        $this->dateAction = new DateTime();
    }

    public function getDateAction(): ?DateTimeInterface
    {
        return $this->dateAction;
    }

    public function setDateAction(DateTimeInterface $dateAction): static
    {
        $this->dateAction = $dateAction;

        return $this;
    }

    public function getTypeAction(): ?string
    {
        return $this->typeAction;
    }

    public function setTypeAction(string $typeAction): static
    {
        $this->typeAction = $typeAction;

        return $this;
    }

    public function getTableConcernee(): ?string
    {
        return $this->tableConcernee;
    }

    public function setTableConcernee(string $tableConcernee): static
    {
        $this->tableConcernee = $tableConcernee;

        return $this;
    }

    public function getIdEnregistrement(): ?int
    {
        return $this->idEnregistrement;
    }

    public function setIdEnregistrement(int $idEnregistrement): static
    {
        $this->idEnregistrement = $idEnregistrement;

        return $this;
    }

    public function getChampModifie(): ?string
    {
        return $this->champModifie;
    }

    public function setChampModifie(string $champModifie): static
    {
        $this->champModifie = $champModifie;

        return $this;
    }

    public function getAncienneValeur(): ?string
    {
        return $this->ancienneValeur;
    }

    public function setAncienneValeur(?string $ancienneValeur): static
    {
        $this->ancienneValeur = $ancienneValeur;

        return $this;
    }

    public function getNouvelleValeur(): ?string
    {
        return $this->nouvelleValeur;
    }

    public function setNouvelleValeur(?string $nouvelleValeur): static
    {
        $this->nouvelleValeur = $nouvelleValeur;

        return $this;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;

        return $this;
    }
}
