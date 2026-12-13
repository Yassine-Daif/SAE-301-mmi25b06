# Chou'zy · Bake it healthy & easy

SAE 301 MMI Troyes, sujet 4 « école de cuisine ».
Application Symfony d'un atelier de pâtisserie healthy à Troyes : zone enfants, zone grands
(ateliers, créneaux, réservation, boutique, compte), mode confort et back-office du gérant.

## Stack

| Élément | Choix | Pourquoi |
|---|---|---|
| PHP | 8.4 | même version que le VPS |
| Framework | Symfony 8.2 | dernière version stable |
| Base de données | MariaDB 10.11 | même version que le VPS |
| Serveur web | Apache | comme le VPS ; le site ne sert que `public/` |
| Assets | AssetMapper + Stimulus | pas de Node ni de Webpack |
| Back-office | EasyAdmin 5 | demandé par le sujet |
| E-mails en local | Mailpit | attrape tous les e-mails, rien ne part vraiment |

## Démarrer en local

Prérequis : Docker Desktop et Git.

Le jeu des enfants (Shou'zy Games, de Jovany) est un dépôt à part, branché en sous-module
dans `public/jeux/shouzy-games`. Cloner le projet avec `--recurse-submodules`, ou après un
clone simple :

```powershell
git submodule update --init
```

```powershell
docker compose up -d
```

Au premier lancement, le conteneur installe les dépendances, crée les tables et charge les
données de démo. Compter environ 1 à 2 minutes, puis :

| Service | Adresse |
|---|---|
| Site | http://localhost:8301 |
| Back-office | http://localhost:8301/admin |
| phpMyAdmin | http://localhost:8302 |
| Mailpit (e-mails reçus) | http://localhost:8025 |

## Comptes de démo

Créés par les fixtures (données fictives, uniquement en local).

| Rôle | E-mail | Mot de passe | Pour tester |
|---|---|---|---|
| Gérant | gerant@chouzy.fr | gerant2026 | back-office `/admin` |
| Parent | sophie@exemple.fr | chouzy2026 | 2 enfants (Léna 8 ans, Théo 5 ans), réservations, commande, code parent `1234` |
| Grand-mère | martine@exemple.fr | chouzy2026 | profil mode confort, en liste d'attente |
| Adulte | lucas@exemple.fr | chouzy2026 | compte sans enfant |

Paiement simulé : carte `4242 4242 4242 4242` (acceptée), `4000 0000 0000 0002` (refusée),
date future et code à 3 chiffres au choix. Codes partenaires : `COACHJULIE`, `COACHTOM`,
`INESHEALTHY`. Carte cadeau : `CHZ-4F7K-2026`.

Situations prêtes à montrer : mercredi 14 h presque complet (6/8), mercredi 16 h complet avec
2 personnes en liste d'attente, ateliers du jour pour l'appel, stocks bas, commandes à préparer.

Suivre le démarrage :

```powershell
docker compose logs -f web
```

## Commandes utiles

Toutes les commandes Symfony se lancent dans le conteneur `web` :

```powershell
docker compose exec web php bin/console debug:router
```

```powershell
docker compose exec web php bin/console make:migration
```

```powershell
docker compose exec web php bin/console doctrine:migrations:migrate
```

```powershell
docker compose exec web composer require nom/du-paquet
```

Mettre à jour le jeu des enfants avec la dernière version poussée par Jovany, puis
enregistrer la nouvelle version dans le projet :

```powershell
git submodule update --remote public/jeux/shouzy-games
```

```powershell
git commit -m "Mise à jour de Shou'zy Games" public/jeux/shouzy-games
```

Lancer les tests automatiques (base séparée `chouzy_test`, recréée à chaque classe de test) :

```powershell
docker compose exec web php bin/phpunit
```

Repartir d'une base vide (supprime toutes les données locales) :

```powershell
docker compose down -v
```

## Bibliothèque de composants (en cours, branche `refonte-bibliotheque`)

La bibliothèque se consulte dans le labo : http://localhost:8301/labo/bibliotheque (dev seulement). Chaque fiche montre le composant dans un cadre, en largeur téléphone, tablette ou bureau, et dans l'univers adultes ou enfants. Le registre est `src/Bibliotheque/Catalogue.php`. Les composants sont dans `templates/components/Base` et `Adulte`, leur CSS dans `assets/bibliotheque/`.

- L'intégration V1 de la DA est retirée : le site revient à un style neutre pendant que la
  bibliothèque se construit.
- Tokens (palette, polices, espacements, formes, mouvement) : `assets/styles/tokens.css`.

### Constructeur de pages

Le constructeur est dans le back-office : http://localhost:8301/admin/constructeur. Une page est une liste de blocs, rangée dans la table `page`. Le projet n'a pas de migrations, donc la table se crée avec cette commande :

```powershell
docker compose exec web php bin/console doctrine:schema:update --force
```

Les pages vitrines (accueil, espace adultes, qui sommes-nous, contact, accessibilité, mentions légales, confidentialité) se créent en brouillon avec la commande suivante. Une page publiée remplace l'ancienne page à la même adresse (`src/Bibliotheque/PagesDuSite.php`). Si on la dépublie, l'ancienne page revient.

```powershell
docker compose exec web php bin/console app:pages-du-site
```
  `data-univers="enfants"` ou `"adultes"` sur `<body>` choisit l'univers.
- L'inventaire des composants, page par page, et la banque de concepts de Lilian :
  `BIBLIOTHEQUE.md`.

## Labo des maquettes

En dev seulement, http://localhost:8301/labo regroupe ce qui vient du Figma :

- la DA officielle (page « Composition final DA ») : couleurs, polices, éléments et SVG.
  Les variables CSS sont dans `assets/styles/da-chouzy.css` ;
- les composants animés de Lilian (calques de code du Figma), copiés sans modification dans
  `public/labo-fichiers/lilian/` ;
- les 11 écrans « zone grands » de Lilian convertis en Twig, à modifier dans
  `templates/labo/zone-grands/` (l'alias Apache de `docker/apache/vhost.conf` sert leurs
  dossiers `assets/` et `js/`) ;
- 151 captures des écrans Figma, par parcours et par version, dans `public/labo-fichiers/maquettes/`
  (liste dans `manifeste.json`).

En test et en prod, `/labo` répond 404 (`#[Route('/labo', env: 'dev')]`).

## Organisation

- `docker/` : image PHP + Apache, vhost, script de démarrage (local uniquement).
- `src/Entity` : les données (ateliers, créneaux, tarifs, réservations, produits, recettes…).
- `src/Service` : les règles métier. `ReservationService` contient toutes les règles de
  réservation (places, âge, accompagnement, date limite, liste d'attente, annulation, report) ;
  `TarifCalculateur` le calcul du prix ; `CommandeService` la boutique.
- `src/Controller` : une classe par domaine ; `src/Controller/Admin` pour EasyAdmin.
- `templates/` : un layout par parcours (`layouts/grands`, `layouts/enfants`, `layouts/compte`)
  et des composants (`templates/components/`) pour brancher les maquettes sans toucher au PHP.
- `public/jeux/shouzy-games` : le jeu de Jovany (HTML/JS statique, sous-module git), affiché
  dans la page `/enfants/jeux`. Ne pas le modifier ici : les changements se font dans son dépôt.
- `tests/` : tests des règles (`Service/`) et des parcours complets (`Controller/`).

Ce qui reste à faire : voir [RESTE-A-FAIRE.md](RESTE-A-FAIRE.md).

## Secrets

`.env` est commité et ne contient que des valeurs par défaut. Les mots de passe de la base
dans `compose.yaml` ne servent qu'au Docker local. Les vrais secrets (production) iront dans
`.env.local`, qui n'est jamais commité.
