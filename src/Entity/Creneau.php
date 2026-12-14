<?php

namespace App\Entity;

use App\Repository\CreneauRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CreneauRepository::class)]
class Creneau
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateHeure = null;

    #[ORM\Column]
    private ?int $capaciteMax = null;

    #[ORM\Column]
    private ?int $placesRestantes = null;

    #[ORM\Column]
    private ?int $maxEnfantsParAdulte = null;

    #[ORM\Column]
    private ?float $prixAdulte = null;

    #[ORM\Column]
    private ?float $prixEnfant = null;

    /**
     * @var Collection<int, ReservationCreneau>
     */
    #[ORM\OneToMany(targetEntity: ReservationCreneau::class, mappedBy: 'creneau')]
    private Collection $reservationCreneaus;

    public function __construct()
    {
        $this->reservationCreneaus = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDateHeure(): ?\DateTimeImmutable
    {
        return $this->dateHeure;
    }

    public function setDateHeure(\DateTimeImmutable $dateHeure): static
    {
        $this->dateHeure = $dateHeure;

        return $this;
    }

    public function getCapaciteMax(): ?int
    {
        return $this->capaciteMax;
    }

    public function setCapaciteMax(int $capaciteMax): static
    {
        $this->capaciteMax = $capaciteMax;

        return $this;
    }

    public function getPlacesRestantes(): ?int
    {
        return $this->placesRestantes;
    }

    public function setPlacesRestantes(int $placesRestantes): static
    {
        $this->placesRestantes = $placesRestantes;

        return $this;
    }

    public function getMaxEnfantsParAdulte(): ?int
    {
        return $this->maxEnfantsParAdulte;
    }

    public function setMaxEnfantsParAdulte(int $maxEnfantsParAdulte): static
    {
        $this->maxEnfantsParAdulte = $maxEnfantsParAdulte;

        return $this;
    }

    public function getPrixAdulte(): ?float
    {
        return $this->prixAdulte;
    }

    public function setPrixAdulte(float $prixAdulte): static
    {
        $this->prixAdulte = $prixAdulte;

        return $this;
    }

    public function getPrixEnfant(): ?float
    {
        return $this->prixEnfant;
    }

    public function setPrixEnfant(float $prixEnfant): static
    {
        $this->prixEnfant = $prixEnfant;

        return $this;
    }

    /**
     * @return Collection<int, ReservationCreneau>
     */
    public function getReservationCreneaus(): Collection
    {
        return $this->reservationCreneaus;
    }

    public function addReservationCreneau(ReservationCreneau $reservationCreneau): static
    {
        if (!$this->reservationCreneaus->contains($reservationCreneau)) {
            $this->reservationCreneaus->add($reservationCreneau);
            $reservationCreneau->setCreneau($this);
        }

        return $this;
    }

    public function removeReservationCreneau(ReservationCreneau $reservationCreneau): static
    {
        if ($this->reservationCreneaus->removeElement($reservationCreneau)) {
            // set the owning side to null (unless already changed)
            if ($reservationCreneau->getCreneau() === $this) {
                $reservationCreneau->setCreneau(null);
            }
        }

        return $this;
    }
}
