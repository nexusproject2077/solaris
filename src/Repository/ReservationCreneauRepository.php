<?php

namespace App\Repository;

use App\Entity\Creneau;
use App\Entity\ReservationCreneau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ReservationCreneau> */
class ReservationCreneauRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReservationCreneau::class);
    }

    // Compter les personnes, pas seulement les dossiers de réservation.
    public function countParticipants(Creneau $creneau): int
    {
        $totals = $this->createQueryBuilder('r')
            ->select('SUM(r.nbAdultes) AS adults', 'SUM(r.nbEnfants) AS children')
            ->where('r.creneau = :creneau')
            ->setParameter('creneau', $creneau)
            ->getQuery()->getSingleResult();

        return (int) $totals['adults'] + (int) $totals['children'];
    }
}
