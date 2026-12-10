# Rôles Achat dans Gestion RH

Appliquer la migration PostgreSQL après le schéma Gestion RH, sur la base utilisée par l’application.

```powershell
psql -U postgres -d gestion_rh -v ON_ERROR_STOP=1 -f script/db/achat/01_roles.sql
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
