<?php

namespace App\Service;

/** Règles communes à l'administration et à la réservation des spectacles. */
final class CreneauRules
{
    public const GROUP_THRESHOLD = 4;
    public const GROUP_PERCENT = 15;
    public const MAX_PER_CATEGORY = 100;

    public static function cents(float $price): int
    {
        return (int) round($price * 100);
    }

    /** @return array{subtotal: int, discount: int, total: int} Montants en centimes. */
    public static function quote(int $adults, int $children, int $adultCents, int $childCents): array
    {
        $subtotal = $adults * $adultCents + $children * $childCents;
        // Calcul en centimes, arrondi commercial au centime le plus proche.
        $discount = $adults + $children >= self::GROUP_THRESHOLD
            ? intdiv($subtotal * self::GROUP_PERCENT + 50, 100) : 0;

        return ['subtotal' => $subtotal, 'discount' => $discount, 'total' => $subtotal - $discount];
    }

    public static function available(int $capacity, int $stored, int $booked): int
    {
        // Respecter les places déjà occupées et les éventuelles places bloquées.
        return max(0, min($stored, $capacity - $booked));
    }

    public static function occupied(int $capacity, int $stored, int $booked): int
    {
        return max(0, $booked, $capacity - $stored);
    }

    public static function availabilityAfterEdit(int $capacity, int $stored, int $booked, int $newCapacity): ?int
    {
        $occupied = self::occupied($capacity, $stored, $booked);
        return $newCapacity < $occupied ? null : $newCapacity - $occupied;
    }

    public static function bookingError(int $adults, int $children, int $ratio, int $available): ?string
    {
        if ($adults < 1 || $children < 0 || $adults > self::MAX_PER_CATEGORY || $children > self::MAX_PER_CATEGORY) {
            return 'Indiquez un nombre valide de participants avec au moins un adulte.';
        }
        if ($children > $adults * $ratio) {
            return 'Le nombre d’enfants par adulte dépasse la limite de ce créneau.';
        }
        if ($adults + $children > $available) {
            return 'Il ne reste pas suffisamment de places.';
        }
        return null;
    }
}
