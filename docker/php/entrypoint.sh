#!/bin/sh
# Démarrage du conteneur web (LOCAL uniquement, ce script ne touche jamais le VPS).
# But : « docker compose up -d » suffit. À chaque démarrage :
#   1. installe les dépendances PHP si le dossier vendor/ est vide ;
#   2. attend que MariaDB réponde ;
#   3. applique les migrations Doctrine ;
#   4. charge les fixtures (données de démo) si la base est encore vide.
set -e
cd /var/www/app

if [ -f composer.json ]; then
    if [ ! -f vendor/autoload_runtime.php ]; then
        echo "[chouzy] composer install…"
        composer install --no-interaction --prefer-dist --no-progress
    fi

    echo "[chouzy] attente de MariaDB…"
    until php -r 'new PDO("mysql:host=db;port=3306;dbname=" . getenv("DB_NAME"), getenv("DB_USER"), getenv("DB_PASSWORD"));' 2>/dev/null; do
        sleep 2
    done

    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration || true

    if [ ! -f public/jeux/shouzy-games/index.html ]; then
        echo "[chouzy] jeu des enfants absent : lancer « git submodule update --init » sur la machine hôte."
    fi

    if [ -f src/Command/FixturesSiVideCommand.php ]; then
        php bin/console app:fixtures-si-vide || true
    fi

    # Le serveur web (www-data) doit pouvoir écrire le cache et les logs.
    mkdir -p var public/uploads
    chown -R www-data:www-data var public/uploads
fi

exec docker-php-entrypoint "$@"
