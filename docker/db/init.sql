-- Base des tests automatiques (Doctrine ajoute le suffixe _test en environnement « test »).
-- Ce fichier ne s'exécute qu'à la création du volume de la base.
CREATE DATABASE IF NOT EXISTS chouzy_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON chouzy_test.* TO 'chouzy'@'%';
