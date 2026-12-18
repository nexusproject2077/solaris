# SAE 301 — deuxième soutenance
## Démonstration de 10 minutes
- 0:00–0:45 — rappeler le besoin du client et ouvrir Solaris.
- 0:45–2:45 — parcours enfant : créer un surnom et une taille facultative, sélectionner des envies, réussir le labyrinthe et montrer le badge.
- 2:45–4:30 — deuxième profil avec des choix différents : 145 cm et 125 cm, Foudre de Zeus et Colère de Poséidon. Passer en adulte et montrer les envies communes, les seuils non atteints et les conditions à vérifier.
- 4:30–6:30 — enregistrer le programme, ouvrir la billetterie, choisir les quantités, se connecter, choisir une date future et enregistrer. Montrer la référence et le programme dans Mes commandes. Aucun débit.
- 6:30–8:00 — back-office : modifier une attraction de l'un des quatre mondes, vérifier son affichage public, modifier un prix ou un créneau, montrer le stock et les commandes.
- 8:00–9:15 — mobile, lisibilité, navigation, contact et mentions légales. Montrer les résultats des vrais tests utilisateurs, lorsqu'ils auront été réalisés.
- 9:15–10:00 — bénéfices pour les familles, conclusion.
Répartir la parole selon les membres présents. Ne pas lire de notes ni utiliser de téléphone. Tester la démonstration complète avant l'oral.

## Recette
- [ ] Deux profils séparés, même navigateur : favoris, retrait, sélection, badges sans doublons.
- [ ] Passage enfant/adulte, récupération des envies, choix commun et incompatibilité de taille.
- [ ] Enfant : aucun tarif ni ajout au panier ; POST direct vers le panier refusé/redirigé.
- [ ] Adulte : date future, quantité, stock, référence, historique et programme persisté.
- [ ] Créneaux : capacité, adulte accompagnateur, date future, confirmation.
- [ ] Admin : accès refusé à un visiteur, création/modification d'une attraction, produit et créneau.
- [ ] Vérifier 320, 390, 768 et 1440 px, clavier, focus, contrastes sur images, retour du jeu, navigation active.
- [ ] Faire tester séparément par un enfant accompagné et un adulte, observer sans guider ; noter ce qu'ils comprennent, où ils hésitent, si le parent retrouve les envies et réserve.
- [ ] Comparer les noms des univers et des attractions avec le flyer et la maquette finale.
- [ ] Compléter les informations réelles de l'éditeur et de l'hébergeur dans les mentions légales, avec l'accord de l'établissement.

## Preuves à préparer pour le jury
- SEO : contrôler les 12 URL publiques du sitemap et leurs statuts HTTP. Le carnet familial et les espaces de réservation personnels restent hors index ; /a-propos est un alias canonique de /mentions-legales.
- Performance : vérifier que l’ancien PNG n’est plus servi et redirige vers le WebP si la requête atteint Symfony. Les images du catalogue local ont leurs dimensions intrinsèques calculées, et le hero adulte est une image prioritaire non lazy. Mesurer le CLS et le LCP sur le site effectivement déployé.
- Cohérence narrative : les quatre royaumes restent grecs, les eaux de Poséidon relient volontairement les mythes de Grèce, Rome et Égypte. Vérifier cette phrase et les noms sur le flyer, la maquette et le site.
- Contraste : contrôler le header, le footer, les CTAs, le texte des héros et les trois cartes d’expérience à chaque largeur ; conserver les mesures et captures réelles.
- Enfant accompagné : explorer les quatre mondes, essayer les trois mini-jeux, créer deux envies distinctes sans donnée personnelle réelle. Noter les hésitations observées, sans les inventer.
- Adulte : retrouver les envies, filtrer par taille, manipuler le calendrier au clavier, ouvrir le panier vide puis rempli, trouver les conditions de réservation et confirmer une simulation.
- Pour chaque test réel, noter : date et tranche d’âge, objectif, observation, difficulté éventuelle, correction effectuée et résultat du nouveau test. Ne pas présenter de test non réalisé comme un résultat.

## Déploiement
Après sauvegarde de la base Solaris, appliquer les migrations puis initialiser le catalogue :
```bash
php bin/console doctrine:migrations:migrate --no-interaction --env=prod
php bin/console solaris:catalog:sync --env=prod
php bin/console solaris:catalog:sync --apply --env=prod
php bin/console lint:twig templates --env=prod
php bin/console lint:yaml config --env=prod
php bin/console cache:clear --env=prod
php tests/family_notebook_check.php
```
Le catalogue initial ajoute les quatre zones et leurs attractions sans effacer les anciens enregistrements. Les anciennes zones restent administrables, mais seules les quatre zones publiques sont affichées. Ne pas recharger les fixtures sur la base de production. Les seuils non documentés sont affichés comme conditions à confirmer. Les profils et badges sont conservés dans la session ; le programme de réservation est conservé dans la base sans noms ni tailles des enfants.

Si aucun compte administrateur n’existe, créer un compte neuf avec `php bin/console solaris:admin:create --env=prod` (saisie masquée du mot de passe). Pour les images du back-office, créer le dossier `public/uploads` accessible en écriture à www-data si nécessaire. Vérifier les créneaux futurs dans l’administration avant l’oral.
