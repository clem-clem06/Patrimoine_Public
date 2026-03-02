<?php

namespace App\Entity;

use App\Repository\TypeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TypeRepository::class)]
#[ORM\Table(name: 'type')]
class Type
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'Id', type: 'integer')]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\Column(name: 'Type', length: 50)]
    private ?string $type = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $Prefix = null;

    public function getType(): ?string { return $this->type; }
    public function setType(string $type): self { $this->type = $type; return $this; }

    public function getPrefix(): ?string { return $this->Prefix; }

    public function setPrefix(?string $Prefix): static { $this->Prefix = $Prefix; return $this; }

}
