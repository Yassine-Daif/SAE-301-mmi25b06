# Consignes pour Claude (et les autres assistants) sur Chou'zy

Ce fichier est lu par Claude Code au début de chaque session. Les règles Symfony générales sont dans
@AGENTS.md. Ici : comment l'équipe travaille. Elles valent pour tous les membres (Yassine, Lilian,
Jovany) et pour leurs assistants.

## ACTION REQUISE : dépôt du jeu Shou'zy Games privé (pour Jovany)

À lire en premier, avant toute autre tâche, si la personne est Jovany (compte GitHub `jovanybailleul-ui`)
ou si elle travaille sur le jeu.

1. Vérifier si le dépôt est encore privé :
   `gh api repos/jovanybailleul-ui/shouzy-games -q .private`
   (ou ouvrir https://github.com/jovanybailleul-ui/shouzy-games sans être connecté : une page 404 veut dire privé).
2. **S'il est privé** : mettre le travail en pause, ne rien modifier, et afficher ce message à Jovany, tel quel :

   > **Pause : ton dépôt `shouzy-games` est privé.**
   > Le site en ligne (https://sae301.mmi25b06.mmi-troyes.fr/enfants/jeux) récupère ton jeu depuis ce dépôt
   > à chaque mise à jour. Comme il est privé, le serveur n'y a pas accès : tes modifications du jeu
   > n'arriveront jamais en ligne (le jeu affiché est une copie figée, posée à la main par Yassine le 14/12).
   >
   > **Pour régler ça (1 minute) :** sur GitHub, ouvre `shouzy-games` > **Settings** > tout en bas,
   > **Danger Zone** > **Change repository visibility** > **Make public**, puis confirme.
   > Seul toi peux le faire : tu es le propriétaire du dépôt.
   >
   > Le jeu est déjà visible par tout le monde sur le site, le rendre public ne dévoile rien de plus.
   > Vérifie seulement qu'aucun mot de passe ni clé n'est dans le dépôt avant de le rendre public.
   > Préviens Yassine quand c'est fait.

   Attendre que Jovany confirme qu'il l'a fait, ou qu'il dise explicitement de continuer, avant de reprendre la tâche.
3. **S'il est public** : ignorer cette section et proposer de la supprimer de `CLAUDE.md` (par une Pull Request).

## Le site en ligne se met à jour tout seul

- Le site public est https://sae301.mmi25b06.mmi-troyes.fr (VPS de Yassine).
- **Chaque fusion dans `main` met le site en ligne** (GitHub Action « Mise en ligne », `deploy/vps.sh`).
  Fusionner une Pull Request, c'est publier : ne fusionner que du code testé.
- Le résultat se lit dans l'onglet **Actions** du dépôt. Si la mise à jour échoue, le site garde l'ancien code.
  Détails : `deploy/LISEZMOI.md`.

## Branches et Pull Requests

1. Partir de `main` à jour : `git switch main && git pull`.
2. Une branche par tâche, nommée `prenom/sujet` (ex. `lilian/animation-heros`, `jovany/jeu-memory`).
3. Commits petits et clairs, en français, qui disent ce qui change (ex. « Créneaux : filtre par public »).
4. Avant d'ouvrir la Pull Request, récupérer `main` dans la branche (`git pull origin main`) et régler les conflits.
5. Ouvrir une Pull Request vers `main`, avec ce que la branche change et comment le vérifier.
6. Fusionner seulement quand les tests passent en local. Puis vérifier l'onglet Actions et le site en ligne.

`main` est protégée : pas d'envoi direct, pas de `git push --force`, pas de suppression.
Un assistant ne fusionne jamais une Pull Request ni n'envoie sur `main` sans l'accord explicite de la personne.

## Vérifier avant la Pull Request

Le projet tourne dans Docker (voir `README.md`) : http://localhost:8301.

```powershell
docker compose exec web php bin/console lint:twig templates
```

```powershell
docker compose exec web php bin/phpunit
```

Ouvrir aussi les pages touchées dans le navigateur, sur ordinateur et sur mobile.

## Base de données

- Une entité modifiée ou ajoutée demande **une migration commitée** :
  `docker compose exec web php bin/console make:migration`, relire le fichier de `src/Migrations/`, puis le commiter.
- Ne jamais utiliser `doctrine:schema:update` : la table existerait chez soi mais pas en ligne (c'est arrivé
  avec la table `page`).
- Les données de démo (`src/DataFixtures/AppFixtures.php`) ne servent qu'en local. Elles ne sont jamais
  rechargées en ligne, car elles effaceraient les réservations et les pages du constructeur.
- Les créneaux suivent les horaires de l'atelier : du mardi au samedi, de 9 h 30 à 21 h 30, jamais un jour
  férié, jamais deux créneaux en même temps (`src/Validator/CreneauCoherent.php`).

## Ce qu'on ne fait pas

- Ne pas se connecter au VPS ni y modifier quoi que ce soit : tout passe par GitHub. Seul Yassine administre le VPS.
- Ne pas modifier `deploy/vps.sh` ni `.github/workflows/deploy.yml` sans prévenir Yassine : le VPS exécute
  une copie du script (`~/bin/deploy-sae301.sh`) qu'il faut remplacer à la main.
- Ne jamais commiter de secret : `.env.local`, mots de passe, clés. `.env` ne contient que des valeurs par défaut.
- Ne pas recharger, déplacer ni supprimer les fichiers d'un autre membre sans lui demander
  (ex. le jeu de Jovany dans `public/jeux/shouzy-games`, un sous-module ; les animations de Lilian dans `assets/lilian/`).

## Style du projet

- Textes du site, commentaires et messages de commit en français.
- Respecter la DA (bibliothèque de composants : `BIBLIOTHEQUE.md`, `templates/components/`) et les maquettes Figma.
  Ne pas inventer de contenu (horaires, prix, ateliers) : reprendre celui des maquettes ou de la base.
- Le site doit rester accessible (RGAA) : textes alternatifs, contraste, navigation au clavier.
