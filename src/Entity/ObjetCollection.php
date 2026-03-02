<?php

namespace App\Entity;

use App\Repository\ObjetCollectionRepository;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ObjetCollectionRepository::class)]
#[ORM\Table(name: 'collection')]
class ObjetCollection
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'Id', type: 'integer')]
    public ?int $id = null;
    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\Column(name: 'Numero_inventaire', length: 15, nullable: false)]
    #[Assert\Length(max: 15, maxMessage: 'Le numéro d\'inventaire ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $numeroInventaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'Localisation', referencedColumnName: 'Id', nullable: true)]
    private ?Localisation $localisation = null;

    #[ORM\Column(name: 'Emplacement_exact', length: 200, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: 'L\'emplacement exact ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $emplacementExact = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'Type', referencedColumnName: 'Id', nullable: true)]
    #[Assert\NotNull(message: 'Vous devez choisir un type d\'objet pour générer le numéro d\'inventaire.')]
    private ?Type $type = null;

    #[ORM\Column(name: 'Description_Visuel', length: 300, nullable: true)]
    #[Assert\Length(max: 300, maxMessage: 'La description visuelle ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $descriptionVisuel = null;

    #[ORM\Column(name: 'Description', type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'Materiau', length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'Le champ Matériau est limité à {{ limit }} caractères.')]
    private ?string $materiau = null;

    #[ORM\Column(name: 'Technique', length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'Le champ Technique est limité à {{ limit }} caractères.')]
    private ?string $technique = null;

    #[ORM\Column(name: 'Dimensions', length: 200, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: 'Les dimensions ne peuvent pas dépasser {{ limit }} caractères.')]
    private ?string $dimensions = null;

    #[ORM\Column(name: 'Auteur_atelier', length: 200, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: 'L\'auteur/atelier ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $auteurAtelier = null;

    #[ORM\Column(name: 'Datation', length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'La datation ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $datation = null;

    #[ORM\Column(name: 'Emplacement_Datation', length: 200, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: 'L\'emplacement de datation ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $emplacementDatation = null;

    #[ORM\Column(name: 'Type_contenu', length: 300, nullable: true)]
    #[Assert\Length(max: 300, maxMessage: 'Le type de contenu ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $typeContenu = null;

    #[ORM\Column(name: 'Date_entree', length: 100, nullable: true)]
    private ?string $dateEntree = null;

    #[ORM\Column(name: 'Provenance_statut', length: 300, nullable: true)]
    #[Assert\Length(max: 300, maxMessage: 'La provenance ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $provenanceStatut = null;

    #[ORM\Column(name: 'Bibliographie', length: 300, nullable: true)]
    #[Assert\Length(max: 300, maxMessage: 'La bibliographie ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $bibliographie = null;

    #[ORM\Column(name: 'Date_constat', length: 100, nullable: true)]
    private ?string $dateConstat = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'Etat_general', referencedColumnName: 'Id', nullable: true)]
    private ?EtatGeneral $etatGeneral = null;

    #[ORM\Column(name: 'Precision_etat', length: 300, nullable: true)]
    #[Assert\Length(max: 300, maxMessage: 'La précision sur l\'état ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $precisionEtat = null;

    #[ORM\Column(name: 'Restauration', length: 3, nullable: true)]
    private ?string $restauration = null;

    #[ORM\Column(name: 'Date_restauration', length: 100, nullable: true)]
    private ?string $dateRestauration = null;

    #[ORM\Column(name: 'Commentaire', type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(name: 'Liens_photo', length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $liensPhoto = null;
    //ICI POUR CHANGE LA TAILLE DE LA PHOTO

    #[ORM\Column(name: 'Supprimer', length: 3, nullable: false, options: ['default' => 'non'])]
    private ?string $supprimer = 'non';

    #[ORM\Column(name: 'Date_Supp', type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?DateTimeInterface $dateSupp = null;

    #[ORM\Column(name: 'Code_POP', length: 15, nullable: true)]
    #[Assert\Length(max: 15, maxMessage: 'Le code POP est limité à {{ limit }} caractères.')]
    private ?string $codePop = null;

    #[ORM\Column(name: 'Liens_POP', length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'Le lien POP est trop long (max {{ limit }}).')]
    private ?string $liensPop = null;

    #[ORM\Column(name: 'Alerte', length: 3, nullable: false, options: ['default' => 'non'])]
    private ?string $alerte = 'non';

    #[ORM\Column(name: 'Classe', length: 10, nullable: true)]
    private ?string $classe = 'inconnu';

    #[ORM\Column(name: 'Inscrit', length: 10, nullable: true)]
    private ?string $inscrit = 'inconnu';

    // --- GETTERS & SETTERS ---

    public function getNumeroInventaire(): ?string
    {
        return $this->numeroInventaire;
    }

    public function setNumeroInventaire(string $numeroInventaire): static
    {
        $this->numeroInventaire = $numeroInventaire;
        return $this;
    }

    public function getLocalisation(): ?Localisation
    {
        return $this->localisation;
    }

    public function setLocalisation(?Localisation $localisation): static
    {
        $this->localisation = $localisation;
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

    public function getType(): ?Type
    {
        return $this->type;
    }

    public function setType(?Type $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getDescriptionVisuel(): ?string
    {
        return $this->descriptionVisuel;
    }

    public function setDescriptionVisuel(?string $descriptionVisuel): static
    {
        $this->descriptionVisuel = $descriptionVisuel;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getMateriau(): ?string
    {
        return $this->materiau;
    }

    public function setMateriau(?string $materiau): static
    {
        $this->materiau = $materiau;
        return $this;
    }

    public function getTechnique(): ?string
    {
        return $this->technique;
    }

    public function setTechnique(?string $technique): static
    {
        $this->technique = $technique;
        return $this;
    }

    public function getDimensions(): ?string
    {
        return $this->dimensions;
    }

    public function setDimensions(?string $dimensions): static
    {
        $this->dimensions = $dimensions;
        return $this;
    }

    public function getAuteurAtelier(): ?string
    {
        return $this->auteurAtelier;
    }

    public function setAuteurAtelier(?string $auteurAtelier): static
    {
        $this->auteurAtelier = $auteurAtelier;
        return $this;
    }

    public function getDatation(): ?string
    {
        return $this->datation;
    }

    public function setDatation(?string $datation): static
    {
        $this->datation = $datation;
        return $this;
    }

    public function getEmplacementDatation(): ?string
    {
        return $this->emplacementDatation;
    }

    public function setEmplacementDatation(?string $emplacementDatation): static
    {
        $this->emplacementDatation = $emplacementDatation;
        return $this;
    }

    public function getTypeContenu(): ?string
    {
        return $this->typeContenu;
    }

    public function setTypeContenu(?string $typeContenu): static
    {
        $this->typeContenu = $typeContenu;
        return $this;
    }

    public function getDateEntree(): ?string
    {
        return $this->dateEntree;
    }

    public function setDateEntree(?string $dateEntree): static
    {
        $this->dateEntree = $dateEntree;
        return $this;
    }

    public function getProvenanceStatut(): ?string
    {
        return $this->provenanceStatut;
    }

    public function setProvenanceStatut(?string $provenanceStatut): static
    {
        $this->provenanceStatut = $provenanceStatut;
        return $this;
    }

    public function getBibliographie(): ?string
    {
        return $this->bibliographie;
    }

    public function setBibliographie(?string $bibliographie): static
    {
        $this->bibliographie = $bibliographie;
        return $this;
    }

    public function getDateConstat(): ?string
    {
        return $this->dateConstat;
    }

    public function setDateConstat(?string $dateConstat): static
    {
        $this->dateConstat = $dateConstat;
        return $this;
    }

    public function getEtatGeneral(): ?EtatGeneral
    {
        return $this->etatGeneral;
    }

    public function setEtatGeneral(?EtatGeneral $etatGeneral): static
    {
        $this->etatGeneral = $etatGeneral;
        return $this;
    }

    public function getPrecisionEtat(): ?string
    {
        return $this->precisionEtat;
    }

    public function setPrecisionEtat(?string $precisionEtat): static
    {
        $this->precisionEtat = $precisionEtat;
        return $this;
    }

    public function getRestauration(): ?string
    {
        return $this->restauration;
    }

    public function setRestauration(?string $restauration): static
    {
        $this->restauration = $restauration;
        return $this;
    }

    public function getDateRestauration(): ?string
    {
        return $this->dateRestauration;
    }

    public function setDateRestauration(?string $dateRestauration): static
    {
        $this->dateRestauration = $dateRestauration;
        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): static
    {
        $this->commentaire = $commentaire;
        return $this;
    }

    public function getLiensPhoto(): ?string
    {
        return $this->liensPhoto;
    }

    public function setLiensPhoto(?string $liensPhoto): static
    {
        $this->liensPhoto = $liensPhoto;
        return $this;
    }

    public function getSupprimer(): ?string
    {
        return $this->supprimer ?? 'non';
    }

    public function setSupprimer(string $supprimer): static
    {
        $this->supprimer = $supprimer;
        return $this;
    }

    public function getDateSupp(): ?DateTimeInterface
    {
        return $this->dateSupp;
    }

    public function setDateSupp(?DateTimeInterface $dateSupp): static
    {
        $this->dateSupp = $dateSupp;
        return $this;
    }

    public function getCodePop(): ?string
    {
        return $this->codePop;
    }

    public function setCodePop(?string $codePop): static
    {
        $this->codePop = $codePop;
        return $this;
    }

    public function getLiensPop(): ?string
    {
        return $this->liensPop;
    }

    public function setLiensPop(?string $liensPop): static
    {
        $this->liensPop = $liensPop;
        return $this;
    }

    public function getAlerte(): ?string
    {
        return $this->alerte;
    }

    public function setAlerte(string $alerte): static
    {
        $this->alerte = $alerte;
        return $this;
    }

    public function getClasse(): ?string
    {
        return $this->classe ?? 'inconnu';
    }

    public function setClasse(?string $classe): static
    {
        $this->classe = $classe;
        return $this;
    }

    public function getInscrit(): ?string
    {
        return $this->inscrit ?? 'inconnu';
    }

    public function setInscrit(?string $inscrit): static
    {
        $this->inscrit = $inscrit;
        return $this;
    }
}
