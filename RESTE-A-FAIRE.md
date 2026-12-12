# Ce qui reste à faire

État au 12 décembre 2026. Le socle demandé fonctionne en local (Docker) avec la V1 de la DA,
et 52 tests automatiques passent. Rien n'est en ligne.

## À faire pour la version finale

- **Ajuster la V1 de l'intégration.** La DA officielle est appliquée à tout le site
  (`assets/styles/da-chouzy.css` pour les couleurs, `assets/styles/app.css` pour le reste).
  L'accueil commun et l'accueil de la zone enfants suivent les maquettes « Composition final DA ».
  À reprendre avec l'équipe : une page dédiée « espace adultes » (maquette 08, pour l'instant le
  catalogue filtré sur les adultes), les pages intérieures de la zone enfants (badges, défi, labo),
  le menu sur mobile, et les autres composants de Lilian (carrousel présentoir, champ à
  tentacule, tablette à gratter, FAQ à tentacule).
- **Images.** Sans image envoyée depuis le back-office, les pages prennent une photo de la DA
  choisie d'après le titre (fonction Twig `photo()`), ou une pâtisserie dessinée pour les
  produits (`illustration()`). Les vraies photos s'ajoutent depuis le back-office et sont
  enregistrées dans `public/uploads/`.
- **Mise en ligne sur le VPS.** Seulement quand la version locale est validée : base MariaDB,
  `.env.local` avec `APP_ENV=prod`, un vrai `APP_SECRET` et `MAILER_DSN`, puis les migrations.
  Aucun script de déploiement n'est prêt, c'est voulu.
- **Inviter le prof** comme collaborateur sur GitHub (son identifiant et ton accord avant).

- **Jeu des enfants (Shou'zy Games)** : en cours chez Jovany. Il est affiché dans
  `/enfants/jeux` ; la mise à jour se fait avec `git submodule update --remote` (voir README).
  Ses scores sont gardés dans le navigateur (localStorage), pas encore dans le profil de l'enfant.
  Il charge ses polices depuis Google Fonts : à héberger en local avant la mise en ligne (RGPD).

- **Labo des maquettes (`/labo`)** : assembler les vraies pages à partir des écrans Figma et des
  composants de Lilian. Les routes n'existent qu'en dev, mais les fichiers bruts de
  `public/labo-fichiers/` (73 Mo de captures, code de Lilian) restent publics : les retirer ou les
  bloquer avant la mise en ligne. Les pages du labo chargent aussi Google Fonts (même remarque RGPD).

## Limites connues (choix assumés pour la SAE)

- **Paiement simulé.** Aucune banque n'est appelée ; les remboursements sont seulement notés.
  Une vraie boutique utiliserait Stripe ou un équivalent.
- **Pas de tâche planifiée (cron).** Une place proposée depuis la liste d'attente expire quand
  quelqu'un ouvre la fiche, la réservation ou le tableau de bord. Sur le VPS, une tâche
  planifiée (Symfony Scheduler) pourrait le faire toutes les 10 minutes.
- **Défi des enfants** : le bouton « J'ai réussi » donne le badge, sans envoi de photo.
- **Abonnement trimestriel** : affiché sur la page Offres, pas vendu en ligne (à l'atelier).
- **Livraison** : retrait à l'atelier seulement, pas d'adresse ni de frais de port.
- **Mot de passe oublié** : pas encore de lien de réinitialisation par e-mail
  (`symfonycasts/reset-password-bundle` le ferait en quelques fichiers).
- **E-mails** : envoyés tout de suite (pas de file d'attente Messenger). En local, Mailpit les
  attrape tous.
