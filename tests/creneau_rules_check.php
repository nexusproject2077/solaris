<?php

require dirname(__DIR__).'/src/Service/CreneauRules.php';

use App\Service\CreneauRules;

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

// 2 adultes à 15 €, 2 enfants à 9 € : 48 € - 15 % = 40,80 €.
check(CreneauRules::quote(2, 2, 1500, 900) === ['subtotal'=>4800, 'discount'=>720, 'total'=>4080], 'Remise de groupe incorrecte.');
check(CreneauRules::quote(1, 2, 1500, 900) === ['subtotal'=>3300, 'discount'=>0, 'total'=>3300], 'Remise appliquée sous le seuil.');
check(CreneauRules::quote(1, 4, 500, 1200) === ['subtotal'=>5300, 'discount'=>795, 'total'=>4505], 'Tarif atelier incorrect.');
check(CreneauRules::quote(1, 3, 1, 3) === ['subtotal'=>10, 'discount'=>2, 'total'=>8], 'Arrondi demi-centime incorrect.');
check(CreneauRules::cents(19.99) === 1999, 'Conversion en centimes incorrecte.');

// Les règles sont évaluées à nouveau après acquisition du verrou SQL.
check(CreneauRules::bookingError(1, 4, 4, 15) === null, 'Famille valide refusée.');
check(CreneauRules::bookingError(1, 5, 4, 15) !== null, 'Ratio dépassé accepté.');
check(CreneauRules::bookingError(0, 4, 4, 15) !== null, 'Enfants seuls acceptés.');
check(CreneauRules::bookingError(101, 0, 4, 150) !== null, 'Quantité excessive acceptée.');
check(CreneauRules::bookingError(1, -1, 4, 15) !== null, 'Quantité négative acceptée.');
check(CreneauRules::available(15, 10, 5) === 10, 'Places après inscription.');
check(CreneauRules::bookingError(2, 8, 4, 10) === null, 'Dernières places refusées.');
check(CreneauRules::bookingError(3, 8, 4, 10) !== null, 'Surbooking accepté.');
check(CreneauRules::available(15, 15, 14) === 1, 'Stock historique surestimé.');
check(CreneauRules::availabilityAfterEdit(15, 10, 5, 20) === 15, 'Places réservées perdues après augmentation.');
check(CreneauRules::availabilityAfterEdit(15, 10, 5, 5) === 0, 'Capacité égale au nombre d’inscrits.');
check(CreneauRules::availabilityAfterEdit(15, 10, 5, 4) === null, 'Capacité inférieure aux inscrits acceptée.');
check(CreneauRules::availabilityAfterEdit(15, 7, 5, 20) === 12, 'Places bloquées non conservées.');

echo "OK : seuil de remise, centimes, capacité, accompagnement et modification des créneaux.\n";
