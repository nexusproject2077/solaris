<?php

namespace App\Service;

/**
 * Hypothèses éditoriales de la maquette : aucune donnée de sécurité réelle.
 * La base reste prioritaire pour les seuils et attentes renseignés.
 */
final class ExperienceFacts
{
    public const RIDES = [
        'vol-pegase' => [
            'route' => 'pegase', 'height' => 120, 'wait' => 35, 'duration' => 3, 'intensity' => 5,
            'accessibility' => 'Embarquement nécessitant un transfert vers le siège ; assistance à étudier avec l’équipe du parc.',
            'conditions' => 'Montées, virages rapides et fortes accélérations. Conditions de maintien à vérifier.',
            'adult' => 'Au-dessus des colonnes de l’Olympe, embarquez à bord d’un char ailé. Le ciel et les temples dessinent le parcours de cette aventure à sensations.',
            'child' => 'Au-dessus des temples de Zeus, un char ailé traverse les nuages et enchaîne les virages.',
        ],
        'odyssee-nil' => [
            'route' => 'nil', 'height' => 100, 'wait' => 15, 'duration' => 8, 'intensity' => 2,
            'accessibility' => 'Transfert dans l’embarcation à prévoir ; modalités d’assistance à confirmer.',
            'conditions' => 'Parcours calme. Dans le scénario du projet, accompagnement non obligatoire à partir de 1,00 m ; conditions réelles à vérifier.',
            'adult' => 'Embarquez sur le fleuve sacré : au fil de l’eau, les palmiers laissent place aux statues monumentales et aux portes des temples. Une aventure à partager en famille.',
            'child' => 'Une traversée paisible du fleuve sacré mène aux statues et aux temples du dieu Râ.',
        ],
        'bouees-neptune' => [
            'route' => 'neptune', 'height' => 110, 'wait' => 25, 'duration' => 5, 'intensity' => 3,
            'accessibility' => 'Accès à la bouée et transfert à vérifier selon les capacités de chaque visiteur.',
            'conditions' => 'Éclaboussures et rapides. Savoir nager est recommandé dans le scénario ; règles aquatiques à confirmer.',
            'adult' => 'Laissez-vous porter par le courant en bouée, entre rapides, cascades et vestiges antiques. Une parenthèse aquatique au cœur du royaume marin.',
            'child' => 'Des bouées suivent les rapides entre cascades et ruines romaines, au cœur du royaume marin.',
        ],
    ];

    public static function forRide(string $id): array
    {
        return self::RIDES[$id] ?? [];
    }
}
