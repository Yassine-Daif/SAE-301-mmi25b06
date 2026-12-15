#!/usr/bin/env bash
# Met à jour Chou'zy sur le VPS (https://sae301.mmi25b06.mmi-troyes.fr) avec la branche main de GitHub.
# Lancé par la GitHub Action « Mise en ligne » après chaque fusion dans main, ou à la main :
#   ssh mmi25b06@mmi25b06.mmi-troyes.fr '~/bin/deploy-sae301.sh'
# La copie exécutée est ~/bin/deploy-sae301.sh : la clé de GitHub ne peut lancer que ce fichier
# (command= dans ~/.ssh/authorized_keys). Après une modification ici, recopier ce fichier sur le VPS.
#
# Les données de démo ne sont jamais rechargées ici : les réservations et les pages du constructeur restent.
# Les commandes Symfony tournent en www-data, comme PHP-FPM, pour que var/ garde un seul propriétaire.
set -euo pipefail

SITE=/var/www/sae301
cd "$SITE"

exec 9>/tmp/deploy-sae301.lock
flock -n 9 || { echo "Une mise à jour est déjà en cours."; exit 1; }

# Règle du VPS : garder au moins 1,5 Go libre, sinon le serveur se fige.
libre=$(df --output=avail -k / | tail -1)
if [ "$libre" -lt 1500000 ]; then
    echo "Moins de 1,5 Go libre sur le disque : mise à jour annulée."
    exit 1
fi

echo "== Code"
git fetch --quiet origin main
git merge --ff-only origin/main
# Le jeu Shou'zy Games (Jovany) est un sous-module : public/jeux/shouzy-games. Son dépôt doit être public
# pour que le VPS le récupère ; sinon la mise à jour continue sans le jeu.
git submodule update --init --recursive --quiet || echo "Attention : le jeu Shou'zy Games n'a pas pu être récupéré (dépôt privé ?)."
git log -1 --format='%h %s'

echo "== Dépendances"
composer install --no-dev --classmap-authoritative --no-interaction --no-progress --no-scripts --quiet
# Les variables de .env et .env.local sont compilées en PHP : Symfony ne relit plus les fichiers .env à chaque requête.
# Après une modification de .env.local, relancer la mise à jour pour qu'elle soit prise en compte.
composer dump-env prod --quiet
chgrp www-data .env.local.php && chmod 640 .env.local.php

console() { sudo -u www-data php bin/console "$@" --no-interaction; }
echo "== Base de données"
console doctrine:migrations:migrate --allow-no-migration
echo "== Assets et cache"
console importmap:install
console assets:install public
console asset-map:compile
console cache:clear
sudo systemctl reload php8.4-fpm

echo "Mise à jour terminée."
