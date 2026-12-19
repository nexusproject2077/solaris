# Recette des contraintes de réservation — Solaris

## Ce que le dépôt garantit

- `/admin/` → Gérer les créneaux : CRUD admin existant conservé, écrans en français. Le nom, le descriptif, la date, la capacité, le ratio et les deux tarifs sont modifiables. Les places restantes résultent de la capacité et des places occupées ; un gestionnaire ne peut pas écraser le compteur. Une date déjà réservée ne peut pas être déplacée ni un créneau réservé supprimé.
- `/creneaux/` : annonce des tarifs et contraintes. Le groupe de quatre personnes ou plus reçoit 15 % sur **les spectacles et ateliers**, pas sur les billets d'entrée. L'aperçu JavaScript ne décide jamais du montant enregistré. PHP recalcule en centimes à partir des prix en base.
- La réservation et l'administration verrouillent la même ligne SQL du créneau dans une transaction. Une réservation valide enregistre le dossier (prix final et montant de remise) et décrémente les places dans la même transaction. En mode enfant, la liste et la réservation restent bloquées côté serveur.
- Les limites techniques d'une demande sont de 100 participants adultes et 100 enfants maximum, dans la limite de la capacité et du ratio du créneau. Ce plafond évite les volumes disproportionnés par dossier ; aucun changement des URL existantes.

## Recette fonctionnelle avant soutenance

Préférer une base de test distincte et un compte adulte et gestionnaire autorisés. Ne pas recharger les fixtures sur la production ni essayer de remplir un vrai créneau sans accord de l'équipe.

1. Créer un créneau futur de 15 places, ratio 4, adulte 5 €, enfant 12 €. Ouvrir le programme public ; le créneau est visible.
2. En adulte, saisir 1 adulte + 4 enfants : sous-total 53 €, remise 7,95 €, total 45,05 €. Confirmer ; le programme affiche 10/15. En admin, les détails du créneau affichent les 5 participants et la remise stockée.
3. Essayer de réserver 3 adultes + 8 enfants alors que 10 places restent : refus. Essayer 1 adulte + 5 enfants : refus de ratio. Après ces refus, vérifier que les disponibilités restent à 10.
4. Sur deux comptes adultes, lancer presque en même temps deux réservations de 6 places chacune sur ce même créneau : une seule doit réussir, la seconde doit être refusée. Vérifier 4 places restantes et le total des participants. Une simple exécution séquentielle ne prouve pas l'absence de concurrence.
5. En admin, augmenter la capacité de 15 à 20 : les places déjà inscrites restent déduites. Tenter de descendre sous le nombre d'inscrits : message d'erreur, aucune modification persistée.
6. Repasser en mode enfant : accès direct aux créneaux et POST de réservation refusés. Aucun paiement réel.

Tests des règles et de l'aperçu (sans base) :

```bash
php tests/creneau_rules_check.php
node tests/reservation_quote_check.cjs
```

**Argument jury :** « La base de données verrouille le créneau pendant la transaction : deux clients ne peuvent pas consommer les mêmes dernières places ; la remise et la disponibilité sont recalculées côté serveur. Les paramètres du créneau sont partagés avec le gestionnaire. »

Les tests ci-dessus vérifient les calculs, pas une exécution concurrente réelle de MariaDB. La recette fonctionnelle reste indispensable.
