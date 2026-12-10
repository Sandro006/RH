BEGIN;

CREATE TABLE IF NOT EXISTS achat_fournisseur (
    id bigserial PRIMARY KEY,
    code varchar(40) NOT NULL UNIQUE,
    nom varchar(150) NOT NULL,
    email varchar(254),
    telephone varchar(40),
    actif boolean NOT NULL DEFAULT true
);

CREATE TABLE IF NOT EXISTS achat_categorie (
    id bigserial PRIMARY KEY,
    code varchar(40) NOT NULL UNIQUE,
    nom varchar(150) NOT NULL,
    actif boolean NOT NULL DEFAULT true
);

CREATE TABLE IF NOT EXISTS achat_unite (
    id bigserial PRIMARY KEY,
    code varchar(40) NOT NULL UNIQUE,
    nom varchar(150) NOT NULL,
    actif boolean NOT NULL DEFAULT true
);

CREATE TABLE IF NOT EXISTS achat_tva (
    id bigserial PRIMARY KEY,
    code varchar(40) NOT NULL UNIQUE,
    nom varchar(150) NOT NULL,
    taux numeric(5,2) NOT NULL CHECK (taux BETWEEN 0 AND 100),
    actif boolean NOT NULL DEFAULT true
);

CREATE TABLE IF NOT EXISTS achat_centre_cout (
    id bigserial PRIMARY KEY,
    code varchar(40) NOT NULL UNIQUE,
    nom varchar(150) NOT NULL,
    id_service bigint NOT NULL REFERENCES service (id_service),
    actif boolean NOT NULL DEFAULT true
);

CREATE TABLE IF NOT EXISTS achat_article (
    id bigserial PRIMARY KEY,
    code varchar(40) NOT NULL UNIQUE,
    nom varchar(150) NOT NULL,
    id_categorie bigint NOT NULL REFERENCES achat_categorie (id),
    id_unite bigint NOT NULL REFERENCES achat_unite (id),
    id_tva bigint NOT NULL REFERENCES achat_tva (id),
    actif boolean NOT NULL DEFAULT true
);

CREATE TABLE IF NOT EXISTS achat_configuration (
    id smallint PRIMARY KEY CHECK (id = 1),
    revision integer NOT NULL DEFAULT 0,
    seuil_finance numeric(14,2) NOT NULL DEFAULT 200000 CHECK (seuil_finance >= 0),
    finance_sous_seuil boolean NOT NULL DEFAULT false,
    seuil_n1 numeric(14,2) CHECK (seuil_n1 >= 0),
    seuil_n2 numeric(14,2) CHECK (seuil_n2 >= 0),
    seuil_n3 numeric(14,2) CHECK (seuil_n3 >= 0),
    minimum_fournisseurs integer NOT NULL DEFAULT 3 CHECK (minimum_fournisseurs >= 3),
    tolerance_prix_pct numeric(5,2) NOT NULL DEFAULT 0 CHECK (tolerance_prix_pct BETWEEN 0 AND 100),
    tolerance_quantite_pct numeric(5,2) NOT NULL DEFAULT 0 CHECK (tolerance_quantite_pct BETWEEN 0 AND 100),
    delai_livraison_jours integer CHECK (delai_livraison_jours >= 0),
    delai_paiement_jours integer CHECK (delai_paiement_jours >= 0),
    regle_surplus varchar(32) NOT NULL DEFAULT 'quarantaine_double_validation'
        CHECK (regle_surplus IN ('refuser', 'quarantaine_double_validation')),
    CHECK ((seuil_n1 IS NULL OR seuil_n2 IS NULL OR seuil_n1 <= seuil_n2)
       AND (seuil_n2 IS NULL OR seuil_n3 IS NULL OR seuil_n2 <= seuil_n3)
       AND (seuil_n1 IS NULL OR seuil_n3 IS NULL OR seuil_n1 <= seuil_n3))
);

INSERT INTO achat_configuration (id) VALUES (1) ON CONFLICT (id) DO NOTHING;

COMMIT;
