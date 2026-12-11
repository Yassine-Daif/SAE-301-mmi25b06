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

Prérequis : Docker Desktop.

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

Repartir d'une base vide (supprime toutes les données locales) :

```powershell
docker compose down -v
```

## Organisation

- `docker/` : image PHP + Apache, vhost, script de démarrage (local uniquement).
- `src/Entity` : les données (ateliers, créneaux, tarifs, réservations, produits, recettes…).
- `src/Service` : les règles métier (calcul des tarifs, réservation, panier, paiement simulé).
- `src/Controller` : une classe par domaine ; `src/Controller/Admin` pour EasyAdmin.
- `templates/` : layouts par parcours et composants réutilisables.

## Secrets

`.env` est commité et ne contient que des valeurs par défaut. Les mots de passe de la base
dans `compose.yaml` ne servent qu'au Docker local. Les vrais secrets (production) iront dans
`.env.local`, qui n'est jamais commité.
