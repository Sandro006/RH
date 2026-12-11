# Administration Achat dans Gestion RH

Appliquer la migration PostgreSQL après le schéma Gestion RH, sur la base utilisée par l’application.

```powershell
psql -U postgres -d gestion_rh -v ON_ERROR_STOP=1 -f script/db/achat/01_roles.sql
psql -U postgres -d gestion_rh -v ON_ERROR_STOP=1 -f script/db/achat/02_referentiels_configuration.sql
```

Pour désigner le premier administrateur Achat, remplacer `identifiant_rh` par l’identifiant d’un compte Gestion RH actif et exécuter cette instruction sur la même base.

```sql
INSERT INTO achat_role_utilisateur (id_utilisateur, role)
SELECT id_utilisateur, 'administrateur_achat'
FROM utilisateur
WHERE identifiant = 'identifiant_rh' AND actif
ON CONFLICT DO NOTHING;
```

Le rôle Gestion RH du compte reste indépendant. Après avoir ouvert sa session Achat, cet administrateur peut rechercher un compte RH actif depuis **Achats → Rôles Achat**. Il coche les rôles à attribuer, décoche ceux à retirer et enregistre l’ensemble. La session Achat expose les rôles et permissions courants via `GET /api/achats/session`.

La matrice des permissions est définie dans `app/Libraries/Achat/PermissionsAchat.php`. Les rôles se cumulent et l’administration des affectations est réservée au rôle Administrateur Achat.

Chaque route Achat vérifie l’état du compte Gestion RH. Une désactivation invalide la session dès la prochaine requête. Le journal `journal_audit` enregistre l’ouverture et la fermeture d’une session Achat, les refus liés aux comptes désactivés et les modifications d’affectations. Pour une modification, il conserve le compte qui agit, le compte concerné, l’adresse IP et les rôles avant et après. L’affectation et son entrée d’audit sont enregistrées dans la même transaction.

## Référentiels et configuration

Depuis **Achats → Référentiels**, l’administrateur peut créer, modifier et désactiver les fournisseurs, articles, catégories, unités de mesure, centres de coût et taux de TVA. Les services sont lus directement dans Gestion RH. Pour créer un article, renseigner d’abord sa catégorie, son unité et son taux de TVA. Un centre de coût est rattaché à un service RH.

Dans **Achats → Configuration**, le seuil Finance démarre à 200 000 Ar, avec validation Finance facultative sous le seuil. Le minimum de fournisseurs démarre à trois, les tolérances à zéro et les surplus suivent la règle de quarantaine avec double validation. Les seuils N1 à N3 et les délais de livraison et de paiement restent à renseigner selon les règles de l’organisation.

Chaque changement de configuration est enregistré dans `journal_audit` sous l’entité `achat_configuration`, avec le compte, l’adresse IP et les valeurs modifiées avant et après. L’écriture du journal et la configuration partagent la même transaction. Ces paramètres sont disponibles pour les futurs flux Achat.

## API Achat

Les routes JSON utilisent le préfixe `/api/achats`. Connectez-vous à Gestion RH et ouvrez une session depuis **Achat**. Pour une écriture, envoyez un objet JSON avec le cookie de session, le cookie CSRF et le jeton `X-CSRF-Hash` reçu sur `GET /api/achats/session` dans l’en-tête `X-CSRF-TOKEN`. Les réponses aux écritures renouvellent le jeton dans `X-CSRF-Hash`.

| Méthode et chemin sous `/api/achats` | Usage |
| --- | --- |
| `GET /utilisateurs?q=…` | Recherche par identifiant parmi les comptes RH actifs, jusqu’à 30 résultats |
| `GET /roles` | Catalogue des rôles avec les permissions de chacun |
| `GET /utilisateurs/{id}/roles` | Rôles Achat affectés à un compte RH actif |
| `PUT /utilisateurs/{id}/roles` | Remplacement des affectations. Corps avec `roles`, un tableau de codes. Un tableau vide retire les rôles |
| `GET /permissions` | Rôles et permissions effectives du compte connecté |
| `GET /referentiels` | Catalogue des types de référentiel |
| `GET /referentiels/{type}` et `GET /referentiels/{type}/{id}` | Liste ou détail des entrées |
| `POST /referentiels/{type}` et `PUT /referentiels/{type}/{id}` | Création ou mise à jour avec le code, le nom, le statut `actif` et les champs du type. Les services sont en lecture seule |
| `GET /configuration` et `PUT /configuration` | Lecture et enregistrement des paramètres. Pour modifier, renvoyez l’objet `configuration` lu, avec sa `revision` |
| `GET /dashboard` | Compteurs agrégés affichés sur l’accueil Achat |

Les comptes, affectations, référentiels et paramètres sont réservés à l’administrateur Achat. Les permissions personnelles sont visibles avec une session Achat ouverte. Tout rôle Achat peut consulter le tableau de bord.

Le tableau de bord lit directement les tables PostgreSQL. Les compteurs de fournisseurs, articles et centres de coût incluent les entrées actives. Les compteurs des autres pistes affichent le total des lignes lorsque la table est installée. Une table absente produit un total `null` dans l’API et la mention **Module indisponible** dans l’écran.

## Navigation et tests

Le menu **Achats** s’adapte aux permissions du compte sur chaque écran du module. La vue **Permissions** affiche les droits effectifs, et les administrateurs Achat y voient aussi les droits de chaque rôle.

Depuis la racine du projet, la suite Achat utilise des tables temporaires de la connexion de test configurée.

```powershell
php vendor/bin/phpunit --no-coverage tests/integration/Achat
```
