<?php

namespace App\Entity;

use App\Repository\ZoneRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ZoneRepository::class)]
class Zone
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $descriptionEnfant = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $descriptionAdulte = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $couleurTheme = null;

    /**
     * @var Collection<int, Attraction>
     */
    #[ORM\OneToMany(targetEntity: Attraction::class, mappedBy: 'zone')]
    private Collection $attractions;

    public function __construct()
    {
        $this->attractions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getDescriptionEnfant(): ?string
    {
        return $this->descriptionEnfant;
    }

    public function setDescriptionEnfant(string $descriptionEnfant): static
    {
        $this->descriptionEnfant = $descriptionEnfant;

        return $this;
    }

    public function getDescriptionAdulte(): ?string
    {
        return $this->descriptionAdulte;
    }

    public function setDescriptionAdulte(string $descriptionAdulte): static
    {
        $this->descriptionAdulte = $descriptionAdulte;

        return $this;
    }

    public function getCouleurTheme(): ?string
    {
        return $this->couleurTheme;
    }

    public function setCouleurTheme(?string $couleurTheme): static
    {
        $this->couleurTheme = $couleurTheme;

        return $this;
    }

    /**
     * @return Collection<int, Attraction>
     */
    public function getAttractions(): Collection
    {
        return $this->attractions;
    }

    public function addAttraction(Attraction $attraction): static
    {
        if (!$this->attractions->contains($attraction)) {
            $this->attractions->add($attraction);
            $attraction->setZone($this);
        }

        return $this;
    }

    public function removeAttraction(Attraction $attraction): static
    {
        if ($this->attractions->removeElement($attraction)) {
            // set the owning side to null (unless already changed)
            if ($attraction->getZone() === $this) {
                $attraction->setZone(null);
            }
        }

        return $this;
    }
}
