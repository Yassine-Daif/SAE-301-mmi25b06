# Bibliothèque Chou'zy : inventaire page par page

Ce document liste, pour chaque page, l'interface dont elle a besoin et les composants qui la
forment. L'équipe le valide avant que les composants soient codés.

## Principes

- **Deux univers, une base commune.** Les tokens (`assets/styles/tokens.css`) donnent la
  palette, les polices, les espacements et les formes. `data-univers="enfants"` ou
  `data-univers="adultes"` sur `<body>` change les rôles des couleurs, les tailles et la force
  des animations.
  - Enfants : couleurs vives (burlywood, pâte dorée, citron), formes rondes et grosses, texte
    22 px minimum, boutons 64 px, animations expressives, peu de texte, des pictogrammes.
  - Adultes : couleurs douces (fond, crème, chocolat), formes sobres, texte 16 px minimum,
    boutons 48 px, plus d'espace, des photos, des animations discrètes.
- **Un composant appartient à un univers**, sauf les éléments de base. Un bouton enfant et un
  bouton adulte sont deux composants : ils n'ont ni la même forme ni le même comportement.
- **Chaque page a son interface.** Les Créneaux ont un agenda, pas un héros. Le style reste le
  même, les composants changent.
- **Les concepts de Lilian sont une banque d'idées.** Chaque concept retenu est réécrit en
  composant unique, dans la palette officielle. Pas de fusion de deux concepts. Quand deux
  concepts font la même chose (deux vagues, deux carrousels), les deux sont codés et l'équipe
  choisit.
- **Préfixes.** `b-` éléments de base (communs), `e-` composants enfants, `a-` composants
  adultes, `anim-` animations, `bloc-` blocs de page (utilisables dans le constructeur).
- **Statut.** Chaque composant est « à faire », « à valider » (dans le labo) ou « validé ».
  Seuls les composants validés entrent dans le constructeur.

## 1. Éléments de base (communs aux deux univers)

| Code | Rôle | Remarque |
|------|------|----------|
| `b-texte` | Titres h1 à h4, paragraphe, surtitre, texte doux | Échelle `--t-*` |
| `b-lien` | Lien dans le texte, lien fléché « Tout voir » | |
| `b-icone` | Icônes SVG au trait (panier, menu, flèche, fermer, horloge, personnes…) | Une seule famille d'icônes |
| `b-champ` | Champ texte, e-mail, mot de passe, nombre, zone de texte | États : vide, rempli, erreur, désactivé |
| `b-choix` | Case à cocher, bouton radio, interrupteur | |
| `b-liste-deroulante` | Sélection | |
| `b-message` | Message flash : succès, alerte, erreur, info | |
| `b-fil-ariane` | Fil d'Ariane | Adultes surtout |
| `b-pagination` | Pages précédentes et suivantes | |
| `b-chargement` | Indicateur de chargement | Concept « Chargement au favicon » (vol. 3) |
| `b-dialogue` | Fenêtre de confirmation (annuler une réservation…) | Accessible au clavier |
| `b-logo` | Logo fixe | Le logo animé est `anim-toque-vivante` |

## 2. Univers adultes

### Composants adultes

| Code | Rôle |
|------|------|
| `a-entete` | Logo, navigation, bouton Aa (confort), panier, compte. Menu repliable sur téléphone. |
| `a-pied` | Pied de page en 4 colonnes |
| `a-bouton` | Bouton principal (chocolat lait), secondaire (crème), petit, pleine largeur |
| `a-pastille` | Bouton rond secondaire de l'en-tête (Aa, panier) |
| `a-etiquette` | Public, niveau, « bio », « −40 % de sucre » |
| `a-carte-atelier` | Photo, public, titre, accroche, durée, prix, places, prochain créneau |
| `a-carte-produit` | Photo ou illustration, nom, prix, stock, ajout au panier |
| `a-carte-recette` | Photo, titre, durée, parts, sucre en moins |
| `a-carte-partenaire` | Portrait, métier, code de réduction |
| `a-places` | Places restantes : « 6 places », « Plus que 2 », « Complet » |
| `a-prix` | Prix, prix barré, « dès » |
| `a-filtres` | Panneau de filtres (public, jour, niveau), replié sur téléphone |
| `a-agenda-semaine` | Semaine en colonnes, créneaux dans les jours, semaine précédente et suivante |
| `a-ligne-creneau` | Date, atelier, heure, places, bouton Réserver |
| `a-etapes-reservation` | Indicateur « Étape 1 sur 3 » |
| `a-participant` | Ligne participant : profil, tarif |
| `a-recapitulatif` | Lignes, réductions, total |
| `a-tableau` | Tableau de données (réservations, commandes), en cartes sur téléphone |
| `a-menu-compte` | Menu de l'espace parent |
| `a-profil` | Carte d'un profil de la famille (avatar, prénom, type) |
| `a-demande-enfant` | « Léna aimerait faire… » avec Accepter et Refuser |
| `a-tuile-choix` | Choix en tuiles (montant de la carte cadeau, mode d'envoi) |
| `a-carte-cadeau` | Visuel de la carte cadeau |
| `a-faq` | Questions et réponses |

### Blocs adultes (pour le constructeur)

| Code | Rôle |
|------|------|
| `bloc-a-heros` | Surtitre, grand titre, texte, 2 boutons, chiffres clés, photo |
| `bloc-a-prochains-cours` | 3 cartes de cours avec date et Réserver (données réelles) |
| `bloc-a-trois-points` | 3 cartes numérotées (« Moins de sucre, sans perdre le goût ») |
| `bloc-a-bandeau-photo` | Photo à gauche, texte et bouton à droite |
| `bloc-a-bandeau-chocolat` | Section chocolat avec texte, bouton et visuel (Offrir) |
| `bloc-a-grille` | Grille de cartes : ateliers, recettes, produits (données réelles) |
| `bloc-a-texte` | Texte long (pages légales, qui sommes-nous) |
| `bloc-a-contact` | Téléphone, adresse, accès |
| `bloc-a-faq` | Questions fréquentes |

### Pages adultes

| Page | Route | Interface | Composants |
|------|-------|-----------|------------|
| Accueil commun | `/` | Choisir sa porte selon son envie | `bloc-a-heros`, bloc « portes » (une porte enfants en style enfants, une porte adultes), `bloc-a-prochains-cours`, `bloc-a-bandeau-chocolat` |
| Espace adultes | `/entre-grands` | Vitrine des cours | `bloc-a-heros`, `bloc-a-prochains-cours`, `bloc-a-trois-points`, `bloc-a-bandeau-photo`, `bloc-a-bandeau-chocolat`, `bloc-a-grille` |
| Catalogue | `/ateliers` | Chercher et filtrer | `a-filtres`, `a-carte-atelier`, compteur de résultats |
| Fiche atelier | `/ateliers/{slug}` | Décider et réserver | Photo, `a-etiquette`, description, `a-prix`, liste de `a-ligne-creneau` (4 puis « voir plus »), `b-fil-ariane` |
| Créneaux | `/creneaux` | Agenda de la semaine | `a-agenda-semaine`, filtre public, navigation entre semaines |
| Offres et tarifs | `/offres` | Comparer les tarifs | Grille de tarifs, conditions (`a-faq`) |
| Réservation 1, 2, 3 | `/reservation/...` | Tunnel en 3 étapes | `a-etapes-reservation`, `a-participant`, `a-recapitulatif`, paiement, `b-message` |
| Réservation : détail, report, attente | `/reservation/{numero}` | Gérer une réservation | Résumé, `b-dialogue` (annulation), choix d'un autre créneau |
| Recettes | `/recettes` | Parcourir | `a-carte-recette` |
| Fiche recette | `/recettes/{slug}` | Lire et cuisiner | Photo, ingrédients, étapes numérotées, astuce |
| Boutique | `/boutique` | Parcourir | Filtres par catégorie, `a-carte-produit` |
| Fiche produit | `/boutique/{slug}` | Acheter | Visuel, prix, stock, quantité |
| Panier, commande, confirmation | `/panier`, `/commande` | Acheter | `a-tableau`, `a-recapitulatif` |
| Offrir | `/offrir` | Composer une carte cadeau | `a-tuile-choix`, champs, aperçu `a-carte-cadeau` |
| Partenaires | `/partenaires` | Découvrir | `a-carte-partenaire` |
| Espace parent | `/compte/...` | Gérer la famille | `a-menu-compte`, `a-demande-enfant`, `a-profil`, `a-tableau` |
| Qui cuisine aujourd'hui ? | `/profils` | Choisir un profil | Cartes de profil (grandes, avatar) |
| Connexion, inscription | `/connexion`, `/inscription` | Formulaires | `b-champ`, `a-bouton` |
| Confort | `/confort` | Régler l'affichage | `b-choix`, aperçu de la taille |
| Pages d'information | `/qui-sommes-nous`, `/contact`, `/accessibilite`, `/mentions-legales`, `/confidentialite` | Lire | `bloc-a-texte`, `bloc-a-contact` |
| Erreurs | 404, 500 | Retrouver son chemin | Message, mascotte, 2 liens |

## 3. Univers enfants

### Composants enfants

| Code | Rôle |
|------|------|
| `e-entete` | Grosse mascotte, gros onglets (Recettes, Étoiles, Défi, Jeux, Labo, Ateliers), « À deux / Tout seul », compteur d'étoiles, Espace parents |
| `e-bouton` | Gros bouton doré (64 px), bouton « Écouter » |
| `e-onglet` | Onglet de navigation, actif en pâte dorée |
| `e-bulle` | Bulle de parole de la mascotte |
| `e-carte-recette` | Grande photo dans un cadre, titre, difficulté en étoiles, durée |
| `e-cadre-photo` | Cadre photo enfant (concept « Cadre tartelette ») |
| `e-etoiles` | Étoiles de difficulté et de progression |
| `e-jauge-etapes` | Progression dans la recette |
| `e-etape` | Une consigne en gros, image, bouton Écouter, aide d'un adulte |
| `e-minuteur` | Minuteur visuel (concept « Minuteur donut », vol. 1) |
| `e-ingredients` | Liste à cocher (concept « Liste de courses », vol. 1) |
| `e-medaillon-badge` | Badge gagné ou caché (« ? ») |
| `e-carte-defi` | Défi de la semaine, récompense |
| `e-tuile` | Grande tuile vers une rubrique |
| `e-choix-fouet` | « On cuisine à deux » ou « Je me débrouille » |
| `e-profil` | Choix du prénom de l'enfant |
| `e-code-parent` | Clavier du code parent pour sortir |

### Blocs enfants

| Code | Rôle |
|------|------|
| `bloc-e-accueil` | Mascotte, bulle, « Salut, petit chef ! », bouton |
| `bloc-e-carte-etoiles` | Progression vers le diplôme |
| `bloc-e-choisis-dessert` | 3 recettes (données réelles) |
| `bloc-e-tuiles` | Défi, jeux, labo |
| `bloc-e-montre-parents` | « Tu as trouvé ton atelier ? Montre à tes parents » |

### Pages enfants

| Page | Route | Interface | Composants |
|------|-------|-----------|------------|
| Entrée | `/enfants` (sans session) | Qui cuisine, et comment | `e-bulle`, `e-profil`, `e-choix-fouet` |
| Accueil | `/enfants` | Repartir vers une activité | `bloc-e-accueil`, `bloc-e-carte-etoiles`, `bloc-e-choisis-dessert`, `bloc-e-tuiles`, `bloc-e-montre-parents` |
| Recettes | `/enfants/recettes` | Choisir | `e-carte-recette` |
| Présentation recette | `/enfants/recettes/{slug}` | Se préparer | `e-ingredients`, `e-bouton` « C'est parti » |
| Étape | `.../etape/{n}` | Cuisiner pas à pas (duo ou apprenti) | `e-jauge-etapes`, `e-etape`, `e-minuteur` |
| Bravo | `.../bravo` | Fêter | `anim-explosion-chou`, badge gagné |
| Mes badges | `/enfants/badges` | Collection | `e-medaillon-badge`, compteur |
| Défi | `/enfants/defi` | Relever le défi | `e-carte-defi` |
| Labo du poulpe | `/enfants/labo` | Jeu du sucre | Ingrédients à glisser, bol, jauge (concept « Jauge pâte à tartiner », vol. 2) |
| Jeux | `/enfants/jeux` | Shou'zy Games (Jovany) | Cadre du jeu |
| Ateliers | `/enfants/ateliers` | Montrer aux parents | `e-carte-recette` adaptée, bouton « Je veux le faire » |
| Quitter | `/enfants/quitter` | Code parent | `e-code-parent` |

## 4. Banque de concepts de Lilian

Chaque concept retenu devient une animation `anim-*` codée seule, dans la palette officielle,
avec une version enfants (amplitude forte) et une version adultes (amplitude faible) quand il
sert aux deux. Les vermicelles et l'enseigne néon sont écartés.

| Concept (volume) | Composant | Univers | Utilisé dans |
|------------------|-----------|---------|--------------|
| Toque vivante, humeurs de la toque, toque aux six bras (3) ; chef aux huit bras (2) | `anim-toque-vivante` | les deux | En-têtes, accueil enfants |
| Chargement au favicon (3) ; Chargements (1) | `anim-chargement` | les deux | `b-chargement` |
| Lettres en pâte (2 et 3) | `anim-lettres-pate` | enfants | Titres enfants |
| Titre qui fond (2) | `anim-titre-fond` | adultes | Grand titre adultes |
| Boutons nappage (3) | `anim-bouton-nappage` | adultes | `a-bouton` |
| Boutons glacés (1) ; Boutons éclaboussure (2) | `anim-bouton-glace`, `anim-bouton-eclaboussure` | enfants | `e-bouton` (l'équipe choisit) |
| Champ à tentacule (3) | `anim-champ-tentacule` | les deux | `b-champ` |
| Étoiles de progression (3) | `anim-etoiles` | enfants | `e-etoiles` |
| Cadre tartelette (3) | `e-cadre-photo` | enfants | Cartes recette |
| Photo à tentacule (3) | `anim-photo-tentacule` | adultes | `bloc-a-bandeau-photo` |
| Carrousel présentoir (2 et 3) | `anim-presentoir` | adultes | Boutique, recettes |
| Tablette à gratter (2 et 3) | `anim-tablette-gratter` | enfants | Bravo, défi |
| Explosion de chou (3) ; Explosion de chocolat (2) | `anim-explosion-chou`, `anim-explosion-chocolat` | enfants | Bravo, badge gagné |
| Verrine des places (3) ; Jauge pâte à tartiner (2) | `anim-verrine-places`, `anim-jauge-pate` | adultes, enfants | `a-places`, labo |
| Ruban de nappage (3) ; Texte sur nappage (2) | `anim-ruban-nappage` | adultes | Bandeaux |
| Tour de pâtisseries (3) ; Tour de donuts (2) | `anim-tour` | enfants | Progression |
| Note en choux (3) ; Note en donuts (2) ; Miam ou bof ? (2) | `anim-note` | les deux | Avis sur un atelier ou une recette |
| Créneaux qui se réservent (3) | `anim-creneau-reserve` | adultes | `a-ligne-creneau` |
| FAQ à tentacule (3) ; Questions à tentacule (2) | `anim-faq-tentacule` | adultes | `a-faq` |
| Mer de chocolat (3) ; Rivière de chocolat (2) | `anim-mer`, `anim-riviere` | les deux | Pied de page (l'équipe choisit) |
| Nappages qui coulent (1) | `anim-nappage-coule` | enfants | Séparation de sections enfants |
| Vague simple (3, séparateurs) | `anim-vague` | adultes | Séparation de sections adultes |
| Transition glacée (2) | `anim-transition-glacee` | les deux | Passage d'une page à l'autre |
| Encre de poulpe (2) | `anim-encre` | enfants | Passage vers la zone enfants |
| Pas à pas (1) | `e-jauge-etapes` | enfants | Étapes de recette |
| Minuteur donut (1) | `e-minuteur` | enfants | Étapes de recette |
| Liste de courses (1) | `e-ingredients` | enfants | Présentation recette |
| Pour combien ? (1) | `anim-portions` | adultes | Fiche recette |
| Pastilles filtres (1) | `a-filtres` | adultes | Catalogue, boutique |
| Petites mains, grandes mains (1) | `e-choix-fouet` | enfants | Entrée de la zone enfants |
| Notifications (1) | `b-message` | les deux | Messages flash |
| Curseurs (1) | `anim-curseur` | enfants | Zone enfants (option) |
| Autocollants (1) | `e-medaillon-badge` | enfants | Badges |
| Lettres cookies (2), Machine à poulpes (1), Fabrique à donuts (2), Chef qui jongle (1) | à décider | enfants | Jeux ou accueil enfants, si l'équipe les garde |

## 5. Ordre de construction

1. Éléments de base et tokens, dans le labo (page « Bibliothèque »).
2. Composants adultes, puis composants enfants.
3. Animations, une par une, chacune à valider.
4. Blocs, puis le constructeur (labo, puis back-office).
5. Pages : l'équipe assemble les pages vitrines, le reste est branché sur ses contrôleurs.
