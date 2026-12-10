# TODO — Application de gestion des achats (4 pistes indépendantes)

Répartition entre **Iavo, Bidy, Sandro et Princio**, organisée pour que chaque piste soit autonome : aucune piste n'attend le code d'une autre.

Le projet **Achat est une application indépendante de Gestion RH**, mais les deux applications utilisent les mêmes comptes utilisateurs. Les droits et les rôles sont spécifiques à chaque application.

## Principe d'indépendance

1. **Application indépendante** : Achat possède son propre projet, son propre code, ses contrôleurs, ses modèles, ses vues, ses migrations et son organisation technique, sur le même modèle que Gestion RH.
2. **Utilisateurs communs** : réutiliser les comptes utilisateurs existants de Gestion RH. Ne pas recréer les utilisateurs, les mots de passe ou un deuxième système d'authentification.
3. **Rôles Achat spécifiques** : un même utilisateur peut avoir un rôle RH et un ou plusieurs rôles Achat. Les autorisations Achat sont gérées indépendamment des rôles RH.
4. **Bootstrap commun, one-shot** : une seule séance collective au démarrage (squelette, entités, repositories, contrats d'API). Une fois mergé sur `main`, il ne bloque plus personne.
5. **Pistes verticales** : chaque personne fait entités → services → API → vues → tests sur son périmètre.
6. **Données d'entrée = fixtures SQL** : chaque piste insère elle-même ses données de départ, sans dépendre du code d'une autre piste.
7. **Pas d'appel de service entre pistes** : une piste lit l'état dont elle a besoin directement en base avec son propre repository. Les échanges se font par l'état des tables, les statuts et les clés étrangères.
8. **Contrats figés** : DTO et endpoints définis au bootstrap ; chacun code contre ces contrats.
9. **Intégration = vérification**, pas un prérequis : les quatre pistes peuvent être livrées et démontrées séparément.

> Le workflow Achat reste chaîné (Demande d'achat → Consultation → Approbation → Bon de commande → Réception → Facture → Paiement), mais le chaînage est porté par les données et les statuts en base, pas par une dépendance de tâches.

---

## Phase 0 — Bootstrap collectif (une seule fois, tous ensemble)

À faire en une séance, puis merger sur `main`. Chacun prend les tables de son domaine.

- [ ] **T0.1** — Relire le TODO Achat, les notes de cadrage et les 11 slides ; figer le contrat d'API (endpoints + DTO de chaque module).
- [ ] **T0.2** — Définir l'intégration avec Gestion RH :
  - Réutiliser les comptes de la table `utilisateur` de Gestion RH.
  - Réutiliser le mécanisme d'authentification existant ou son mécanisme de validation de session/token.
  - Ne pas créer une nouvelle table de comptes ni stocker une deuxième version des mots de passe.
  - Utiliser l'identifiant de l'utilisateur RH comme référence dans toutes les tables Achat.
  - Définir le fonctionnement si Gestion RH est temporairement indisponible.
- [ ] **T0.3** — `composer.json` (CodeIgniter 4, settings, PHPUnit) + `.env` (datasource Achat, `baseURL`, clé de chiffrement).
- [ ] **T0.4** — Arborescence CI4 : `app/Controllers`, `app/Models`, `app/Entities`, `app/Database/Migrations`, `app/Filters`, `app/Config`, `app/Libraries`, `app/Helpers`.
- [ ] **T0.5** — Servir `web/` en statique via `public/` ; configurer CORS (`Config\Cors` + filtre).
- [ ] **T0.6** — Entités + Models (repositories) de toutes les tables, répartis :
  - **Iavo** : intégration utilisateurs, rôles et permissions Achat, configuration, référentiels fournisseurs/produits/services, audit.
  - **Bidy** : `demande_achat`, `demande_achat_ligne`, `validation_financiere`, `analyse_stock` + historiques.
  - **Sandro** : `proforma`, `proforma_ligne`, `comparaison_fournisseur`, `approval_step` + historiques.
  - **Princio** : `purchase_order`, `purchase_order_line`, `receipt`, `receipt_line`, `delivery_note`, `backorder`, `invoice`, `payment`, `payment_allocation`, `stock_movement` + historiques.
- [ ] **T0.7** — `common` : format d'erreur (filtre + gestionnaire d'exceptions `Config\Exceptions`), `WorkflowService` générique, `HistoriqueModel` générique, `AuditService`, `SessionUtilisateur`.
- [ ] **T0.8** — Filtres `AuthFilter` et `RoleFilter` adaptés à l'authentification commune RH ; contrôle des rôles Achat côté serveur.
- [ ] **T0.9** — Layout, menu par rôle, `api.js`, `auth.js`, `ui.js`, composants CSS communs.
- [ ] **T0.10** — Définir la convention des identifiants utilisateurs et des références vers Gestion RH.
- [ ] **T0.11** — Merger le bootstrap sur `main` ; à partir d'ici, aucune dépendance de code entre les pistes.
- [ ] **T0.12** — Créer les fixtures :
  - `script/fixtures_auth.sql` : références vers les utilisateurs existants, sans créer de nouveaux comptes.
  - `script/fixtures_referentiels.sql`.
  - `script/fixtures_demande.sql`.
  - `script/fixtures_consultation.sql`.
  - `script/fixtures_approvisionnement.sql`.

---

## Piste A — Iavo : Authentification commune, utilisateurs, rôles, référentiels et dashboard

**Données d'entrée** : utilisateurs existants de Gestion RH et `script/fixtures_referentiels.sql`.

**Aucune création de comptes utilisateurs supplémentaires.**

- [ ] **A1** — Intégration de l'authentification Gestion RH : récupérer et vérifier l'identité de l'utilisateur connecté.
- [ ] **A2** — Gestion de la session Achat : ouverture, fermeture, expiration et contrôle de validité.
- [ ] **A3** — Récupérer l'identifiant, le nom et les informations nécessaires de l'utilisateur RH connecté.
- [ ] **A4** — Créer la gestion des rôles Achat associés aux utilisateurs RH :
  - Administrateur Achat.
  - Demandeur.
  - Acheteur.
  - Finance.
  - Magasinier.
  - Approbateur N1.
  - Approbateur N2.
  - Approbateur N3.
- [ ] **A5** — Autoriser un utilisateur à cumuler plusieurs rôles Achat si nécessaire.
- [ ] **A6** — CRUD des affectations de rôles Achat : attribuer, modifier, retirer et consulter les rôles des utilisateurs existants.
- [ ] **A7** — `exigerRole(...)` et matrice des permissions Achat par action.
- [ ] **A8** — Garde-fous : un utilisateur désactivé dans RH ne doit plus pouvoir accéder à Achat.
- [ ] **A9** — `AuditService` branché sur les actions sensibles (authentification, attribution de rôles, configuration).
- [ ] **A10** — Référentiels :
  - Fournisseurs.
  - Produits et articles.
  - Catégories.
  - Unités de mesure.
  - Services et centres de coût.
  - Taux de TVA.
- [ ] **A11** — Module de configuration :
  - Seuil de validation Finance.
  - Seuils d'approbation N1/N2/N3.
  - Nombre minimum de fournisseurs (3).
  - Tolérances de prix et de quantité.
  - Délais de livraison et de paiement.
  - Règles de gestion des surplus.
- [ ] **A12** — Endpoints `/api/utilisateurs`, `/api/roles`, `/api/permissions`, `/api/referentiels`, `/api/configuration`.
- [ ] **A13** — Dashboard Achat : compteurs calculés en SQL sur les tables des différents modules, sans appel aux services des autres pistes.
- [ ] **A14** — Vues : connexion, gestion des rôles, gestion des permissions, référentiels, configuration, dashboard.
- [ ] **A15** — Menu dynamique selon les rôles Achat.
- [ ] **A16** — Tests : authentification commune, utilisateurs RH, permissions, rôles multiples, utilisateur désactivé.

**Livrable démontrable** : un utilisateur Gestion RH accède à Achat avec ses rôles Achat, son menu et ses permissions.

---

## Piste B — Bidy : Demande d'achat et analyse financière/stock

**Données d'entrée** : `script/fixtures_demande.sql` (utilisateurs existants, services, centres de coût, produits, fournisseurs et statuts).

**Aucune dépendance au code d'Iavo** : Bidy utilise les identifiants des utilisateurs et les données des référentiels directement en base.

- [ ] **B1** — `DemandeAchatService` : `creer`, `modifier`, `soumettre`, `consulter`, `lister`, `annuler`, `historique`.
- [ ] **B2** — Formulaire de demande d'achat :
  - Demandeur.
  - Besoin et justification.
  - Produit ou service.
  - Quantité et unité.
  - Date souhaitée.
  - Centre de coût.
  - Priorité : prix ou délai de livraison.
- [ ] **B3** — Gestion des lignes de demande : ajout, modification, suppression et validation.
- [ ] **B4** — Workflow des statuts : `BROUILLON → SOUMIS → APPROUVÉ / REJETÉ → COMMANDÉ`.
- [ ] **B5** — Conserver le motif de rejet et l'historique complet des modifications.
- [ ] **B6** — Contrôle du seuil de 200 000 Ar :
  - Sous le seuil : circuit simplifié.
  - Au-dessus du seuil : circuit complet obligatoire.
  - Le seuil et les règles doivent être configurables.
- [ ] **B7** — `AnalyseStockService` : vérifier automatiquement la disponibilité du stock lors de la soumission.
- [ ] **B8** — Cas A : produit disponible :
  - Identifier les quantités disponibles.
  - Proposer la satisfaction de la demande par le stock.
  - Créer une demande de sortie et de livraison au service demandeur.
  - Clôturer la demande si elle est entièrement satisfaite.
- [ ] **B9** — Cas B : produit indisponible :
  - Orienter la demande vers la consultation fournisseurs.
  - Conserver la demande et ses lignes d'origine.
- [ ] **B10** — `ValidationFinanciereService` :
  - Vérifier la disponibilité budgétaire.
  - Enregistrer la décision Finance.
  - Enregistrer le motif en cas de refus.
  - Appliquer la règle configurable de validation sous le seuil.
- [ ] **B11** — Gestion des demandes partiellement satisfaites par le stock.
- [ ] **B12** — Endpoints `/api/demandes-achat...`, `/api/demandes-achat/{id}/soumettre`, `/api/demandes-achat/{id}/analyse-stock`, `/api/demandes-achat/{id}/validation-financiere`.
- [ ] **B13** — Vues : liste des demandes, création, modification, fiche détaillée, demandes à traiter, analyse du stock, validation Finance.
- [ ] **B14** — Tests : seuil, transitions de statuts, stock disponible, stock insuffisant, validation budgétaire, rejet et historique.

**Livrable démontrable** : création d'une demande → analyse du stock → validation financière → orientation vers la consultation ou satisfaction par le stock.

---

## Piste C — Sandro : Consultation fournisseurs, comparaison et workflow d'approbation

**Données d'entrée** : `script/fixtures_consultation.sql` — insère elle-même des demandes d'achat soumises et validées, des fournisseurs et des pro-formas.

**Aucune dépendance au code de Bidy** : Sandro lit les demandes et leurs statuts directement en base via ses repositories.

- [ ] **C1** — `ConsultationFournisseurService` : `creer`, `ajouterFournisseur`, `consulter`, `lister`, `cloturer`, `historique`.
- [ ] **C2** — Proposer au moins trois fournisseurs :
  - Blocage si moins de trois fournisseurs.
  - Possibilité d'exception avec justification obligatoire.
- [ ] **C3** — `ProformaService` : `creer`, `modifier`, `ajouterLigne`, `supprimerLigne`, `soumettre`, `consulter`, `historique`.
- [ ] **C4** — Gestion des offres fournisseurs :
  - Prix unitaire.
  - Quantité.
  - TVA.
  - Délai de livraison.
  - Délai de paiement.
  - Validité de l'offre.
  - Conditions particulières.
- [ ] **C5** — Tableau comparatif des pro-formas.
- [ ] **C6** — `ScoreFournisseurService` :
  - Prix le plus bas.
  - Délai de livraison le plus court.
  - Délai de paiement le plus long.
  - Pondération des critères selon la priorité de la demande : prix ou délai.
- [ ] **C7** — Sélection du fournisseur et enregistrement obligatoire de la justification.
- [ ] **C8** — Exception à la règle des trois fournisseurs :
  - Identifier tous les fournisseurs ayant un meilleur score que celui sélectionné.
  - Afficher les offres et leurs scores.
  - Enregistrer les raisons du choix d'un fournisseur moins bien classé.
- [ ] **C9** — Revalidation par Finance après le choix du fournisseur.
- [ ] **C10** — `ApprobationService` : `initialiserCircuit`, `soumettre`, `approuver`, `rejeter`, `consulter`, `historique`.
- [ ] **C11** — Workflow d'approbation :
  - N1 : jusqu'à 1 000 000 Ar.
  - N2 : jusqu'à 5 000 000 Ar.
  - N3 : au-delà de 5 000 000 Ar.
  - Seuils configurables.
  - Validations cumulatives ou non selon la configuration.
- [ ] **C12** — Interdire au créateur d'un document d'être son approbateur (contrôle serveur).
- [ ] **C13** — Table `approval_step(document_id, level, approver_id, decision, decided_at)` avec conservation des décisions et motifs.
- [ ] **C14** — Double validation Acheteur + Finance pour l'acceptation d'un surplus reçu.
- [ ] **C15** — Notifications aux approbateurs (email et/ou notification interne).
- [ ] **C16** — Endpoints `/api/consultations...`, `/api/proformas...`, `/api/comparaisons...`, `/api/approbations...`.
- [ ] **C17** — Vues : consultations, gestion des pro-formas, comparaison des offres, classement des fournisseurs, justification du choix, approbations en attente.
- [ ] **C18** — Tests : nombre minimum de fournisseurs, score, pondération, exception, seuils N1/N2/N3, séparation créateur/approbateur, double validation.

**Livrable démontrable** : demande validée → consultation de trois fournisseurs → comparaison → choix justifié → approbation complète.

---

## Piste D — Princio : Approvisionnement, réception, facturation et paiement

**Données d'entrée** : `script/fixtures_approvisionnement.sql` — insère elle-même un bon de commande approuvé, ses lignes, des fournisseurs, des réceptions et des factures de test.

**Aucune dépendance au code d'Sandro** : Princio lit directement les demandes, approbations et sélections fournisseurs en base via ses repositories.

- [ ] **D1** — `BonCommandeService` : `creerDepuisDemande`, `modifier`, `soumettre`, `approuver`, `annuler`, `consulter`, `lister`, `historique`.
- [ ] **D2** — Création du BC à partir des lignes approuvées, en conservant la référence à la demande initiale.
- [ ] **D3** — Contenu du BC :
  - Fournisseur.
  - Prix convenu.
  - Quantités.
  - Taxes.
  - Délais de livraison.
  - Conditions de paiement.
- [ ] **D4** — Un BC approuvé ne crée aucun stock physique.
- [ ] **D5** — Modification après approbation : avenant/version avec nouvelle validation si nécessaire.
- [ ] **D6** — Génération PDF du BC et envoi au fournisseur.
- [ ] **D7** — `ReceptionService` : `creer`, `ajouterLigne`, `valider`, `consulter`, `lister`, `historique`.
- [ ] **D8** — Bon de réception : comparaison entre BC, bon de livraison fournisseur et quantités réellement reçues.
- [ ] **D9** — Distinguer les quantités reçues, acceptées et refusées.
- [ ] **D10** — Seule la quantité acceptée devient du stock disponible.
- [ ] **D11** — Contrôle du cumul des quantités acceptées par rapport aux quantités commandées.
- [ ] **D12** — Gestion du reliquat :
  - Génération du bon de reste à livrer.
  - Envoi au fournisseur.
  - Date de livraison prévue.
  - Date/condition de paiement configurable.
- [ ] **D13** — Gestion des écarts de quantité :
  - Quantité insuffisante.
  - Quantité excédentaire.
  - Quantité refusée.
- [ ] **D14** — Surplus gardé :
  - Signalement au fournisseur.
  - Demande d'une date et de conditions de paiement.
  - Double validation Acheteur et Finance.
  - Enregistrement des deux décisions.
- [ ] **D15** — Surplus retourné :
  - Création d'un retour fournisseur.
  - Traçabilité de la sortie.
  - Gestion éventuelle d'un avoir fournisseur.
- [ ] **D16** — Stock de quarantaine :
  - Isoler les surplus non encore acceptés.
  - Conserver les quantités séparément du stock disponible.
  - Permettre à un service de demander le surplus.
  - Transférer vers le stock disponible uniquement lors de la décision de mise à disposition.
  - Enregistrer le mouvement de stock.
- [ ] **D17** — Clôture automatique ou manuelle du BC.
- [ ] **D18** — Idempotence : une réception validée augmente le stock une seule fois.
- [ ] **D19** — `RapprochementService` : effectuer le rapprochement à trois pièces (BC, réception acceptée et facture).
- [ ] **D20** — Comparaison ligne par ligne des quantités et prix.
- [ ] **D21** — Tolérances de prix et de quantité configurables ; hors seuil, blocage de la facture.
- [ ] **D22** — Exemple de contrôle : 55 unités acceptées, facture de 60 → bloquer les 5 unités excédentaires.
- [ ] **D23** — Gestion des litiges Finance : résolution, exception motivée, autorisation de comptabilisation et paiement.
- [ ] **D24** — Suivi des quantités déjà facturées et anti-doublon de facture fournisseur.
- [ ] **D25** — `FactureService` : `creer`, `modifier`, `valider`, `bloquer`, `debloquer`, `consulter`, `lister`, `historique`.
- [ ] **D26** — Calcul HT, TVA et TTC avec conservation des taux et prix historiques.
- [ ] **D27** — `PaiementService` : `creer`, `affecter`, `modifier`, `consulter`, `lister`, `historique`.
- [ ] **D28** — Paiements partiels avec affectation à plusieurs factures.
- [ ] **D29** — Statuts : À payer, Partiellement payée, Soldée ; distinguer validation et règlement.
- [ ] **D30** — Échéancier selon le délai de paiement fournisseur.
- [ ] **D31** — Alertes sur les échéances proches ou dépassées.
- [ ] **D32** — Endpoints `/api/commandes...`, `/api/receptions...`, `/api/reliquats...`, `/api/retours...`, `/api/rapprochements...`, `/api/factures...`, `/api/paiements...`.
- [ ] **D33** — Vues : commandes, réception, contrôle qualité, surplus, quarantaine, reliquats, retours, rapprochement, factures, paiements.
- [ ] **D34** — Tests : cumul accepté, surplus, quarantaine, retour fournisseur, idempotence, 3-way match, anti-doublon, paiements partiels.

**Livrable démontrable** : BC approuvé → réception → gestion des écarts → rapprochement à trois pièces → facture validée → paiement.

---

## Fichiers partagés (règles anti-conflit)

| Fichier / dossier | Propriétaire | Règle |
|---|---|---|
| `composer.json`, `.env`, `app/Config/`, `app/Filters/`, `app/Libraries/`, `app/Helpers/` | Iavo | Modifications après bootstrap → PR + revue |
| `css/base.css`, `layout.css`, `components.css`, `js/api.js`, `js/auth.js`, `js/ui.js` | Iavo | Composants communs ; demandes via issue |
| `js/pages/admin/`, `js/pages/dashboard/` | Iavo | — |
| `js/pages/demandes/` | Bidy | — |
| `js/pages/consultations/`, `js/pages/approbations/` | Sandro | — |
| `js/pages/commandes/`, `receptions/`, `factures/`, `paiements/` | Princio | — |
| `script/fixtures_*.sql` | Piste concernée | Ne pas modifier celles des autres |
| `app/Controllers/` | Chaque piste | Un contrôleur distinct par domaine |
| `app/Models/`, `app/Entities/` | Chaque piste | Chaque piste possède ses repositories et entités |
| `todo.md` | Tous | Cocher ses tâches à chaque PR |

> Pour éviter les conflits, chaque piste crée ses propres fichiers : `DemandeAchatController`, `ConsultationController`, `ApprobationController`, `BonCommandeController`, `ReceptionController`, `FactureController`, `PaiementController`.

---

## Intégration finale (vérification, pas dépendance)

- [ ] **J5.1** — Remplacer les fixtures par un parcours réel de bout en bout.
- [ ] **J5.2** — Vérifier l'accès aux comptes Gestion RH : même utilisateur, même identité, rôles Achat indépendants.
- [ ] **J5.3** — Vérifier qu'un utilisateur désactivé dans RH ne peut plus accéder à Achat.
- [ ] **J5.4** — Vérifier les liens inter-pistes par l'état en base (demande soumise → consultation → approbation → BC).
- [ ] **J5.5** — Vérifier le circuit complet : réception → facture → rapprochement → paiement.
- [ ] **J5.6** — Vérifier le stock disponible, le surplus et la quarantaine.
- [ ] **J5.7** — Vérifier les droits de chaque rôle Achat.
- [ ] **J5.8** — Vérifier le dashboard sur données réelles.
- [ ] **J5.9** — Revue croisée + CI verte.

---

## Definition of Done (par tâche)

- [ ] `composer test` (PHPUnit) et `composer lint` (php-cs-fixer) passent.
- [ ] Règles métier et rôles (`exigerRole`) appliqués côté serveur.
- [ ] Les utilisateurs sont ceux de Gestion RH ; aucun compte dupliqué.
- [ ] Toute action sensible est autorisée, horodatée et auditée.
- [ ] Historique conservé.
- [ ] Format d'erreur commun respecté.
- [ ] Tests unitaires + intégration.
- [ ] Vue branchée (si applicable).
- [ ] Revue par un pair, PR mergée, `todo.md` mis à jour.

---

## Règles de collaboration

- 1 branche par tâche : `feat/<piste>-<tache>` ; PR obligatoire, revue croisée (Iavo ↔ Bidy, Sandro ↔ Princio).
- **Contrat d'API d'abord** (bootstrap), puis chacun code contre le contrat.
- Pas d'appel de service entre pistes : lecture/écriture via la base (statuts, FK).
- Ne pas modifier le schéma sans `script/migration_*.sql`.
- Les fichiers partagés ne changent qu'en PR dédiée.
- Ne jamais créer un deuxième compte pour un utilisateur RH existant.
- Les rôles RH ne donnent pas automatiquement les droits Achat.
- Un utilisateur peut avoir plusieurs rôles Achat.
- Toute attribution ou suppression de rôle Achat est auditée.

---

## Règles métier validées

1. **Achat sous le seuil de 200 000 Ar** : circuit simplifié, sans validation du service financier. Cette validation reste configurable (activable ou désactivable par seuil).
2. **Surplus gardé** : l'Acheteur et la Finance doivent tous les deux valider l'acceptation. Les deux décisions sont enregistrées dans `approval_step`.
3. **Quarantaine** : le surplus reste en stock séparé jusqu'à ce qu'un service en fasse la demande et l'utilise. Le transfert vers le stock disponible se fait à ce moment, avec un mouvement tracé.
4. **Score fournisseur** : le meilleur score combine le prix le plus bas, le délai de livraison le plus court et le délai de paiement le plus long (échéance la plus éloignée). Le poids de chaque critère dépend de la priorité de la DA (prix ou délai).
5. **Exception à la règle des 3 fournisseurs** : l'application liste tous les fournisseurs ayant un meilleur score que celui choisi, pour justifier l'écart.
6. **Séparation des rôles** : les comptes utilisateurs sont communs avec Gestion RH, mais les permissions Achat sont propres à l'application.
7. **Séparation des applications** : Achat reste indépendant de Gestion RH au niveau du code et du déploiement, tout en réutilisant les identités utilisateurs.

---

## Tâches complémentaires qui en découlent

- [ ] Définir le mécanisme de partage de l'authentification avec Gestion RH (session, JWT ou fournisseur d'identité).
- [ ] Créer la table d'affectation des rôles Achat aux utilisateurs RH, avec référence à l'identifiant utilisateur RH.
- [ ] Définir la matrice des permissions pour chaque rôle Achat.
- [ ] Ajouter un contrôle automatique de désactivation d'un utilisateur RH.
- [ ] Paramètre de configuration : validation Finance obligatoire ou non sous le seuil de 200 000 Ar.
- [ ] Double validation (Acheteur + Finance) sur l'acceptation d'un surplus.
- [ ] Stock « quarantaine » avec demande de sortie par un service et mouvement tracé.
- [ ] Calcul du score fournisseur : prix bas, livraison rapide, échéance de paiement lointaine, pondérés par la priorité de la DA.
- [ ] Écran de comparaison listant tous les fournisseurs mieux classés que le fournisseur choisi.
- [ ] Tests de non-duplication des comptes utilisateurs entre Gestion RH et Achat.
- [ ] Documentation de l'installation, de la configuration et du déploiement indépendant d'Achat.