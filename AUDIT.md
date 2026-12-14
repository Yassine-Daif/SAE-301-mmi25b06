# Audit du site Chou'zy (V1 de la DA)

> Cet audit porte sur l'intégration V1, retirée depuis. Il reste utile pour les points
> fonctionnels (SEO, pages ajoutées, parcours sans âge), qui sont gardés. Le style est refait
> avec la bibliothèque (voir `BIBLIOTHEQUE.md`).

Audit fait le 12 décembre 2026 en local (http://localhost:8301), sur un écran de bureau
(1440 × 900) et un téléphone (375 × 812), en invité, en parent connecté (Sophie) et dans la zone
enfants (Léna). Chaque point dit ce qui ne va pas, puis ce qui est fait. La colonne « État » est
mise à jour quand le point est corrigé.

## 1. Ce qui va déjà bien

- Toutes les pages répondent (200, ou 302 vers la connexion pour l'espace parent).
- Un seul `h1` par page, pas de saut de niveau de titre, pas d'image sans `alt`, tous les champs
  ont une étiquette, pas d'identifiant en double.
- Le focus clavier est visible (`:focus-visible`), les animations s'arrêtent avec
  `prefers-reduced-motion`.
- Contraste du texte doux (#736048 sur #F1DDBA) : environ 4,9:1, au-dessus du minimum AA (4,5:1).
- Les polices sont locales : aucune requête vers Google.

## 2. Bugs visuels

| # | Page | Problème | Correction | État |
|---|------|----------|------------|------|
| V1 | `/offrir` | Les choix de carte sont des boutons radio bruts, un par ligne, avec le texte sous le bouton : la page fait 3 écrans de haut. | Choix en tuiles cliquables (grille), comme les tarifs de `/offres`. | Corrigé |
| V2 | Fiche produit | L'illustration prend 60 % de la largeur et n'a pas de rapport avec le produit (un éclair pour le kit cookies). | Illustration choisie par mot-clé (cookie, muffin, tablier…) et taille limitée. | Corrigé |
| V3 | `/partenaires` | Restent des cadres gris « Portrait : Inès Haddad ». | Médaillon festonné avec les initiales. | Corrigé |
| V4 | Fiche atelier | La colonne des créneaux liste tous les créneaux : très longue. | 4 créneaux visibles, les autres dans « Voir plus de dates ». | Corrigé |
| V5 | Fiche recette (grands) | Pas de photo, la page commence par un bloc de texte. | Photo en tête, comme la fiche atelier. | Corrigé |
| V6 | `/enfants/badges` | Tuiles serrées sur 7 colonnes, petits émojis, badges non gagnés juste grisés. | Médaillons ronds citron (maquette « Mes badges »), « ? » pour les badges cachés, compteur « N badges sur M ». | Corrigé |
| V7 | Accueil enfants | Les tuiles « Et aussi… » utilisent des émojis, hors DA. | Pâtisseries dessinées de la DA. | Corrigé |
| V8 | Étape de recette (enfants) | L'illustration est choisie au hasard (une madeleine pour « Râpe la pomme ») et très grande. | Illustration plus petite, choisie d'après la recette. | Corrigé |
| V9 | Labo du poulpe | Le bol en pointillés est immense, les ingrédients sont de petits boutons. | Bol plus petit, ingrédients en grosses pastilles. | Corrigé |
| V10 | Mobile, toutes les pages | L'en-tête prend environ 200 px (logo, 3 boutons, menu qui défile sans indice). | Menu repliable (bouton « Menu ») et en-tête sur une ligne. | Corrigé |
| V11 | Mobile, `/ateliers` | Les filtres remplissent tout le premier écran avant le premier atelier. | Filtres repliés dans « Filtrer les ateliers » sur mobile. | Corrigé |
| V12 | Mobile, espace parent | Le menu du compte (6 liens) est une grande carte avant le contenu. | Menu en ligne qui défile horizontalement. | Corrigé |
| V13 | Fiche produit, boutique | Les cartes sans photo et avec photo n'ont pas la même hauteur d'image. | Même rapport 4/3 partout. | Corrigé |

## 3. Performance

| # | Problème | Correction | État |
|---|----------|------------|------|
| P1 | Plusieurs images sans `width`/`height` : la page saute pendant le chargement (CLS). | Dimensions et `decoding="async"` sur les images des cartes. | Corrigé |
| P2 | Les photos de la DA pèsent jusqu'à 163 Ko (JPEG). | À convertir en WebP/AVIF avant la mise en ligne (gain estimé : 30 à 50 %). | À faire |
| P3 | Les animations (mer, nappages) tournent même hors écran ? | Non : elles s'arrêtent hors écran (IntersectionObserver). Rien à faire. | OK |

## 4. Référencement (SEO)

| # | Problème | Correction | État |
|---|----------|------------|------|
| S1 | Même `meta description` sur toutes les pages. | Description propre pour les pages principales. | Corrigé |
| S2 | Pas de `robots.txt`. | Ajouté, il exclut le compte, le panier, la réservation et le back-office. | Corrigé |
| S3 | Pas de données structurées. | JSON-LD `LocalBusiness` sur l'accueil (adresse, téléphone). | Corrigé |
| S4 | Pas de balises Open Graph (partage sur les réseaux). | `og:title`, `og:description`, `og:image`. | Corrigé |

## 5. Pages manquantes

La maquette « 08 · L'espace adultes » et son pied de page citent des pages qui n'existaient pas.

| Page | Pourquoi | État |
|------|----------|------|
| Espace adultes (`/entre-grands`) | Maquette 08 : la porte « entre grands » ouvrait juste le catalogue filtré. | Ajoutée |
| Qui sommes-nous ? (`/qui-sommes-nous`) | Lien du pied de page de la maquette. | Ajoutée |
| Contact et accès (`/contact`) | Lien du pied de page ; adresse, horaires, accès PMR. | Ajoutée |
| Mentions légales (`/mentions-legales`) | Obligatoire pour un site professionnel (LCEN). | Ajoutée |
| Confidentialité (`/confidentialite`) | Obligatoire (RGPD), d'autant plus avec des comptes d'enfants. | Ajoutée |
| Accessibilité (`/accessibilite`) | Lien du pied de page ; explique le mode confort. | Ajoutée |
| Pages d'erreur 404 et 500 à la DA | Sans elles, la production affiche une page Symfony brute. | Ajoutées |

Les textes légaux sont des modèles à faire relire et compléter (SIRET, hébergeur) avant la
mise en ligne.

## 6. Parcours enfant ou adulte sans demander l'âge

Avant : l'invité qui entrait dans la zone enfants devait choisir « Mode duo 4-5 ans » ou
« Mode apprenti 6-11 ans ». C'est une question d'âge déguisée.

Maintenant, le site ne demande jamais l'âge. Il s'appuie sur trois signaux :

1. **L'intention, sur l'accueil.** Les deux portes parlent d'envie, pas d'âge :
   « Je veux cuisiner et gagner des étoiles » (zone enfants) ou « Je réserve, j'offre, je cuisine
   entre grands » (espace adultes).
2. **L'autonomie, à l'entrée de la zone enfants.** La mascotte demande « Qui tient le fouet ? » :
   « On cuisine à deux » (un grand est à côté : mode duo, consignes lues à voix haute, gros
   pictogrammes) ou « Je me débrouille » (je lis les consignes : mode apprenti). Un enfant de
   4 ans qui ne lit pas encore choisit naturellement la carte avec l'image des deux mains.
   L'enfant peut changer à tout moment avec l'interrupteur « À deux / Tout seul » de l'en-tête.
3. **Le profil, quand la famille est connectée.** La date de naissance est saisie une seule fois
   par le parent, dans l'espace parent. « Qui cuisine aujourd'hui ? » ouvre alors le bon espace
   sans rien demander.

Le site se souvient aussi de la dernière porte choisie (session) : l'accueil propose
« Retourner en cuisine » à un enfant qui revient, au lieu de tout reproposer.
