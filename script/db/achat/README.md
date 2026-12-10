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

Le rôle Gestion RH du compte reste indépendant. Après avoir ouvert sa session Achat, cet administrateur peut rechercher un compte RH actif depuis **Achat → Gérer les rôles Achat**. Il coche les rôles à attribuer, décoche ceux à retirer et enregistre l’ensemble. La session Achat expose les rôles et permissions courants via `GET /api/achats/session`.

La matrice des permissions est définie dans `app/Libraries/Achat/PermissionsAchat.php`. Les rôles se cumulent et l’administration des affectations est réservée au rôle Administrateur Achat.

Chaque route Achat vérifie l’état du compte Gestion RH. Une désactivation invalide la session dès la prochaine requête. Le journal `journal_audit` enregistre l’ouverture et la fermeture d’une session Achat, les refus liés aux comptes désactivés et les modifications d’affectations. Pour une modification, il conserve le compte qui agit, le compte concerné, l’adresse IP et les rôles avant et après. L’affectation et son entrée d’audit sont enregistrées dans la même transaction.

## Référentiels et configuration

Depuis **Achat → Gérer les référentiels Achat**, l’administrateur peut créer, modifier et désactiver les fournisseurs, articles, catégories, unités de mesure, centres de coût et taux de TVA. Les services sont lus directement dans Gestion RH. Pour créer un article, renseigner d’abord sa catégorie, son unité et son taux de TVA. Un centre de coût est rattaché à un service RH.

Dans **Achat → Configurer Achat**, le seuil Finance démarre à 200 000 Ar, avec validation Finance facultative sous le seuil. Le minimum de fournisseurs démarre à trois, les tolérances à zéro et les surplus suivent la règle de quarantaine avec double validation. Les seuils N1 à N3 et les délais de livraison et de paiement restent à renseigner selon les règles de l’organisation.

Chaque changement de configuration est enregistré dans `journal_audit` sous l’entité `achat_configuration`, avec le compte, l’adresse IP et les valeurs modifiées avant et après. L’écriture du journal et la configuration partagent la même transaction. Ces paramètres sont disponibles pour les futurs flux Achat.
