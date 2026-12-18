# Solaris — dossier technique des finitions de soutenance

**18 décembre 2026 — Symfony 7.4, Twig, Doctrine ORM et MariaDB/MySQL.**

Ce document décrit ce qui a changé, les décisions prises pour le prototype et les contrôles à réaliser avant la soutenance. Les valeurs d'accès sont des hypothèses éditoriales et non des consignes de sécurité validées pour un parc réel. Aucun paiement réel.

## 1. Fiches expériences

| Attraction | Royaume | Taille indicative | Attente | Durée | Sensations |
|---|---|---:|---:|---:|---:|
| Le Vol de Pégase | Olympe | 1,20 m | 35 min | 3 min | 5/5 |
| L’Odyssée du Nil | Poséidon | 1,00 m | 15 min | 8 min | 2/5 |
| Les Bouées de Neptune | Poséidon | 1,10 m | 25 min | 5 min | 3/5 |

Les trois seuils et attentes sont des valeurs de secours dans `ExperienceFacts` ; une valeur positive déjà présente dans Doctrine reste prioritaire. La migration n’initialise que les champs manquants et remplace les anciennes descriptions courtes uniquement si elles correspondent exactement au texte initial. Le filtre et le carnet lisent les mêmes données via `ParkCatalog`. Les fiches ajoutent les modalités PMR à vérifier (transfert), les particularités du parcours, le lore et deux liens vers les autres expériences. Les valeurs réelles de sécurité restent à établir avant toute ouverture.

**Choix éditorial :** les eaux de Poséidon ouvrent aussi le passage vers les légendes de Rome et d’Égypte. Le Nil et Neptune demeurent dans ce royaume ; aucun changement d’URL.

**Argument oral :** « Nous avons rendu les fiches utilisables pour préparer une visite, en distinguant les données connues du catalogue des hypothèses du prototype. »

## 2. Accessibilité et contrastes

Le script `node tests/contrast_check.cjs` applique la formule de luminance relative sRGB. Pour les photos, le calcul prend un pixel blanc sous le voile à l’opacité minimale de la zone de texte. La partie de l'image sans texte reste visible, grâce au dégradé. Les ratios cités sont ceux des couleurs et des fonds de texte définis dans le code, pas un score Lighthouse global.

| Usage | Texte | Fond | Ratio |
|---|---|---|---:|
| Terre cuite sur sable | #913F28 | #F7E9C9 | 5,93:1 |
| Bouton terre cuite | #FFF9EF | #913F28 | 6,81:1 |
| Bouton adulte | #4A2511 | #FFB511 | 7,59:1 |
| Bouton enfant | #25183F | #FFDA50 | 12,02:1 |
| Texte du parcours enfant | #25183F | #FFF3DC | 14,91:1 |
| Hero : texte crème | #FFF9EF | #594F49 | 7,60:1 |
| Hero : texte doré | #FFE08A | #594F49 | 6,17:1 |
| Attraction : texte crème | #FFF9ED | #4B4744 | 8,77:1 |
| Attraction : texte doré | #FFDF9A | #4B4744 | 7,13:1 |
| Moments : texte crème | #FFF1D8 | #48413E | 8,96:1 |
| Erreur billetterie | #982C29 | #FFE0D2 | 6,18:1 |
| Accent du Nil | #86521D | #F7E9C9 | 5,39:1 |
| Accent Neptune | #1F6470 | #F7E9C9 | 5,60:1 |

La terre cuite claire #BB5A39 et le bouton spectacle #BE5A38 deviennent #913F28 pour les textes et boutons (couleur plus sombre, identité préservée). Le niveau de terre le plus sombre devient #843721. Les titres, dates, boutons et erreurs demeurent lisibles ; les voiles sont plus opaques sous la copie. Les alternatives des quatre royaumes décrivent les éléments visuels plutôt que répéter le nom. Le clavier dispose d’un focus visible, les quantités portent un label et un texte d’aide, et l’état invalide est indiqué par un message et `aria-invalid` ; le retrait d'un article a son nom accessible. Les boutons désactivés ne reposent plus sur une forte baisse d’opacité. Les attributs HTML `style` statiques ont été déplacés en CSS ; les propriétés générées par JavaScript pour le mouvement restent nécessaires aux animations déjà existantes. Les pictogrammes interactifs de favoris et badges sont des SVG. Les textes modifiés évitent le tutoiement ; les données rédigées personnellement dans l’administration ne sont pas écrasées.

**Argument oral :** « Nous avons calculé les contrastes en tenant compte du cas le plus défavorable sur une photo, et le clavier dispose des mêmes informations de validation. »

**Recette visuelle à réaliser :** bureau 1440 px, mobile 390 px, zoom 200 %, focus Tab/Shift+Tab, sélection calendrier, quantité vide/négative/au-delà du stock, panier vide, panier rempli, mode enfant. Tester les états de survol, textes sur photos, spectacles, trois jeux et le contraste des images réelles avec Axe/Lighthouse. Le calcul seul ne remplace pas un audit complet des écrans rendus.

## 3. Maillage, référencement, confidentialité

Le sitemap contient 14 adresses. L’URL /a-propos a désormais son contenu propre et sa propre canonique ; les anciens fragments /a-propos#conditions et /a-propos#confidentialite gardent des sections redirigeant par lien vers le détail légal correspondant. /carnet-familial est découvrable dans son état vierge ; un carnet avec profils conserve Cache-Control: private, no-store et reçoit noindex, nofollow en en-tête et dans la page. Chaque fiche relie les deux autres fiches et le filtre de taille adapté au parcours. Aucun lien de la navigation principale ni aucune URL de route n'a été changé.

**Argument oral :** « Le maillage relie les usages ; le carnet peut être découvert, mais les informations de session ne doivent pas apparaître dans les résultats de recherche. »

## 4. Socle commun et gestionnaire

L’administration existante est conservée (attractions, produits, créneaux, commandes, protection ROLE_ADMIN, CSRF, routes existantes). Les écrans du CRUD attractions ont été adaptés en français : liste synthétique, actions nommées, groupes de champs, prix lisible, validation de bornes, confirmation de suppression et lien vers la fiche publique existante. Les descriptions adulte et enfant restent distinctes dans le même enregistrement. Le tarif d'attraction est un **supplément indicatif simulé**, stocké en centimes dans `Attraction.supplementCents` et rendu dans la fiche adulte ; 0 € signifie inclus au billet. Il n'est jamais ajouté aux commandes, la billetterie ne vend pas d'option d'attraction dans le périmètre actuel. Le mode enfant n'affiche pas de montant ni de bouton d'achat.

Symfony MoneyType utilise divisor 100 pour convertir euros en centimes ; Doctrine persiste la valeur entière. Les fiches lisent le catalogue à chaque requête, donc pas de seconde base ni de cache applicatif de ce tarif. Cette migration ajoute un champ ; ne pas refaire les fixtures sur la base de production.

### Démonstration en 30 secondes (à préparer avec un compte administrateur autorisé)
- 0–5 s : onglet 1, tableau de bord /admin/ → Gérer les attractions ; onglet 2, fiche publique /le-parc/experience/pegase en mode adulte.
- 5–15 s : ouvrir Pégase → « Supplément indicatif par personne », passer provisoirement de 0 à 2,50 € et enregistrer.
- 15–23 s : rafraîchir la fiche publique ; afficher « + 2,50 € / personne ».
- 23–30 s : expliquer le trajet formulaire → contrôleur → Doctrine → ParkCatalog → Twig ; remettre ensuite la valeur à 0 € (ou à la valeur qui était enregistrée avant la démo).

**Argument oral :** « La donnée est saisie une seule fois dans le back-office et réutilisée par le parcours adulte et le catalogue commun ; le gestionnaire constitue un troisième persona. »

## 5. Images et cache

Les images de contenu passent par `_responsive_image.html.twig`. Le `source` AVIF n’est émis que si un fichier valide de ce format existe ; le WebP d'origine reste dans `img` avec dimensions et alt. Les héros ont fetchpriority=high, les autres illustrations sont différées. Le préchargement du hero suit le format AVIF quand il est présent. Les dix conversions ont été réalisées via FFmpeg libaom-av1, CRF 26 (image fixe) et leurs dimensions ont été vérifiées par ffprobe ; comparaison visuelle du hero WebP/AVIF à largeur 640 px.

| Fichier AVIF | WebP (octets) | AVIF (octets) | Dimensions |
|---|---:|---:|---|
| hero-solaris.avif | 385938 | 199030 | 1920 × 1074 |
| apollon-adulte.avif | 34866 | 27600 | 306 × 412 |
| bouees-neptune.avif | 146104 | 94795 | 1746 × 518 |
| enfant/panorama-parc.avif | 69834 | 57796 | 651 × 330 |
| enfant/pegase-accueil.avif | 111336 | 89581 | 760 × 422 |
| hades-adulte.avif | 34966 | 27850 | 306 × 412 |
| odyssee-nil.avif | 142080 | 92463 | 1746 × 518 |
| olympe-adulte.avif | 37142 | 29459 | 306 × 412 |
| poseidon-adulte.avif | 37504 | 30190 | 306 × 412 |
| vol-pegase-experience.avif | 283444 | 164649 | 1440 × 900 |

Hero : 385 938 → 199 030 octets, soit –48,4 %. Total des dix images : 1 283 214 → 813 413 octets, soit –36,6 %. Le fichier PNG du favicon reste volontairement : il ne s'agit pas d'une image hero.

Le cache Symfony des URLs statiques suit désormais une version commune `20261218-5` (`framework.assets.version`). Il faut l’incrémenter à chaque publication qui modifie un actif. Apache met en cache les actifs versionnés un an, immutable ; les fichiers sans version restent revalidables après 5 minutes. Les pages HTML personnalisées ne sont pas concernées. Le fichier public/.htaccess ne change pas les règles de réécriture existantes. Apache doit autoriser les directives Header dans ce répertoire et avoir mod_headers chargé.

**Argument oral :** « Le navigateur compatible télécharge l’AVIF plus léger et les autres gardent le WebP ; le cache long est sûr parce que la version des URLs change quand les actifs sont publiés. »

## Avant fusion et déploiement

Vérifier la base de préproduction ou réaliser une sauvegarde MariaDB avant la migration. Déployer la branche avec les migrations existantes appliquées, sans charger de fixtures :

```bash
cd /var/www/solaris
git status --short
git pull --ff-only origin main
sudo -u www-data php bin/console doctrine:migrations:status --env=prod
sudo -u www-data php bin/console doctrine:migrations:migrate --env=prod --no-interaction
sudo -u www-data php bin/console cache:clear --env=prod
sudo -u www-data php bin/console lint:twig templates --env=prod
sudo -u www-data php bin/console doctrine:schema:validate --env=prod
php tests/experience_facts_check.php
php tests/image_dimensions_check.php
php tests/visit_date_check.php
php tests/asset_versions_check.php
node tests/contrast_check.cjs
curl -I 'https://sae301.mmi25b11.mmi-troyes.fr/images/hero-solaris.avif?v=20261218-5'
```

Si le catalogue n’est pas encore initialisé : `sudo -u www-data php bin/console solaris:catalog:sync --env=prod` (aperçu), puis `--apply` seulement après vérification des créations prévues. Aucun enregistrement existant n'est supprimé.

En cas d’erreur « fonction Twig inconnue », le cache doit être vidé AVANT de lancer lint:twig. Si Header n'est pas appliqué vérifier `apachectl -M`, le VirtualHost et AllowOverride FileInfo ; ne pas réécrire le VirtualHost sans vérifier la configuration. Les changements de schéma et l'intégration Symfony nécessitent la validation sur un environnement PHP 8.2+ équipé de Doctrine et de la base. Node n'est nécessaire que pour le test de contraste, pas pour servir le site.
