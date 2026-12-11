CREATE TABLE IF NOT EXISTS achat_role_utilisateur (
    id_utilisateur bigint NOT NULL REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE,
    role varchar(32) NOT NULL CHECK (role IN (
        'administrateur_achat', 'demandeur', 'acheteur', 'finance',
        'magasinier', 'approbateur_n1', 'approbateur_n2', 'approbateur_n3'
    )),
    PRIMARY KEY (id_utilisateur, role)
);
