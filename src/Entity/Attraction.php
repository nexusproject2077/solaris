<?php

namespace App\Entity;

use App\Repository\AttractionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AttractionRepository::class)]
class Attraction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private ?string $nom = null;

    #[ORM\Column(length: 60, nullable: true, unique: true)]
    private ?string $publicSlug = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $descriptionEnfant = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $descriptionAdulte = null;

    #[ORM\Column]
    private ?int $tailleMin = null;

    #[ORM\Column(length: 50)]
    private ?string $niveauSensations = null;

    #[ORM\Column(nullable: true)]
    private ?int $tempsAttente = null;

    // Supplément par personne, exprimé en centimes pour éviter les arrondis flottants.
    // Dans le prototype, il n'est pas ajouté à une commande de billets.
    #[ORM\Column(options: ['default' => 0])]
    private int $supplementCents = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\ManyToOne(inversedBy: 'attractions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Zone $zone = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPublicSlug(): ?string
    {
        return $this->publicSlug;
    }

    public function setPublicSlug(?string $publicSlug): static
    {
        $this->publicSlug = $publicSlug;
        return $this;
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

    public function getTailleMin(): ?int
    {
        return $this->tailleMin;
    }

    public function setTailleMin(int $tailleMin): static
    {
        $this->tailleMin = $tailleMin;

        return $this;
    }

    public function getNiveauSensations(): ?string
    {
        return $this->niveauSensations;
    }

    public function setNiveauSensations(string $niveauSensations): static
    {
        $this->niveauSensations = $niveauSensations;

        return $this;
    }

    public function getTempsAttente(): ?int
    {
        return $this->tempsAttente;
    }

    public function setTempsAttente(?int $tempsAttente): static
    {
        $this->tempsAttente = $tempsAttente;

        return $this;
    }

    public function getSupplementCents(): int
    {
        return $this->supplementCents;
    }

    public function setSupplementCents(int $supplementCents): static
    {
        $this->supplementCents = $supplementCents;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getZone(): ?Zone
    {
        return $this->zone;
    }

    public function setZone(?Zone $zone): static
    {
        $this->zone = $zone;

        return $this;
    }
}
