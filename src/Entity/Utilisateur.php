<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\Table(name: 'utilisateur')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'Id', type: 'integer')]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\Column(name: 'Identifiant', length: 50)]
    private ?string $identifiant = null;

    #[ORM\Column(name: 'Mot_de_passe', length: 255)]
    private ?string $motDePasse = null;

    #[ORM\Column(name: 'Supprimer', length: 3, options: ["default" => "non"])]
    private ?string $supprimer = 'non';

    #[ORM\Column(name: 'Date_Supp', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $dateSupp = null;

    #[ORM\Column(name: 'Role', length: 20, options: ["default" => "utilisateur"])]
    private ?string $roleString = 'utilisateur';

    public function getIdentifiant(): ?string { return $this->identifiant; }
    public function setIdentifiant(string $identifiant): self { $this->identifiant = $identifiant; return $this; }

    // Méthodes obligatoires pour Symfony Security
    public function getUserIdentifier(): string { return (string) $this->identifiant; }
    public function getRoles(): array
    {
        // Par défaut, tout le monde a le rôle USER
        $roles = ['ROLE_USER'];

        if ($this->roleString === 'admin') {
            $roles[] = 'ROLE_ADMIN';
        } elseif ($this->roleString === 'moderateur') {
            $roles[] = 'ROLE_MODERATEUR';
        }

        return array_unique($roles);
    }
    public function eraseCredentials(): void {}
    public function getPassword(): ?string { return $this->motDePasse; }
    public function setPassword(string $password): self { $this->motDePasse = $password; return $this; }
    // Getters/Setters pour les autres champs à générer plus tard

    public function getMotDePasse(): ?string
    {
        return $this->motDePasse;
    }

    public function setMotDePasse(string $motDePasse): static
    {
        $this->motDePasse = $motDePasse;

        return $this;
    }

    public function getSupprimer(): ?string
    {
        return $this->supprimer;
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

    public function getRoleString(): ?string
    {
        return $this->roleString;
    }

    public function setRoleString(string $roleString): static
    {
        $this->roleString = $roleString;

        return $this;
    }
}
