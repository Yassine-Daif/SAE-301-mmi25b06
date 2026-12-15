# Mise en ligne de Chou'zy

Le site en ligne : https://sae301.mmi25b06.mmi-troyes.fr

## Pour mettre le site à jour

1. Travaillez sur une branche, puis ouvrez une Pull Request vers `main`.
2. Fusionnez la Pull Request. La GitHub Action « Mise en ligne » met le VPS à jour (environ une minute).
3. Suivez le résultat dans l'onglet **Actions** du dépôt. En cas d'erreur, le site garde l'ancienne version du code.

On ne modifie jamais les fichiers directement sur le VPS.

## Ce que fait la mise à jour (`deploy/vps.sh`)

- récupère `main`, installe les dépendances sans les outils de développement ;
- lance les migrations Doctrine (une nouvelle migration crée les tables ou colonnes) ;
- compile les assets et vide le cache.

Les données de démo ne sont jamais rechargées : les réservations, les comptes et les pages du constructeur restent.

## Sur le VPS

- Code : `/var/www/sae301`. Réglages de production : `/var/www/sae301/.env.local` (jamais dans git).
  La mise à jour compile ces réglages dans `.env.local.php` : après une modification de `.env.local`, relancez `~/bin/deploy-sae301.sh`.
- Cache des navigateurs : le vhost sert `public/assets/` avec `Cache-Control: max-age=31536000, immutable` (les noms de fichiers changent à chaque version) et `public/uploads/` avec un cache d'une semaine.
- Base MariaDB `sae301`, compte `sae301`.
- Vhost Apache : `sae301.mmi25b06.mmi-troyes.fr`, HTTPS par certbot.
- La clé SSH de la GitHub Action (secret `VPS_SSH_KEY`) ne peut lancer que `~/bin/deploy-sae301.sh`.
