CREATE DATABASE malte_connect;
USE malte_connect;


CREATE TABLE role (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(255) NOT NULL
);


CREATE TABLE etablissement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    ville VARCHAR(255) NOT NULL
);


CREATE TABLE utilisateur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    prenom VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mdp VARCHAR(255) NOT NULL,

    email_verifie BOOLEAN NOT NULL DEFAULT FALSE,
    verification_token_hash CHAR(64) NULL UNIQUE,
    verification_expire DATETIME NULL,
    verification_demande DATETIME NULL,

    reset_token_hash CHAR(64) NULL UNIQUE,
    reset_expire DATETIME NULL,
    reset_demande DATETIME NULL,

    tel VARCHAR(255) NOT NULL,
    date_naissance DATE NOT NULL,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion DATETIME NULL DEFAULT NULL,
    id_etablissement INT NULL,
    id_role INT NOT NULL,

    FOREIGN KEY (id_etablissement) REFERENCES etablissement(id),
    FOREIGN KEY (id_role) REFERENCES role(id)
);


CREATE TABLE type_activite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(255) NOT NULL
);


CREATE TABLE lieu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ville VARCHAR(255) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    code_postal VARCHAR(5) NOT NULL
);


CREATE TABLE activite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    descriptions VARCHAR(255) NOT NULL,
    date_activite DATE NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    nb_place INT NOT NULL,
    cloturee BOOLEAN NOT NULL DEFAULT FALSE,
    id_type_activite INT NOT NULL,
    id_lieu INT NOT NULL,

    FOREIGN KEY (id_type_activite) REFERENCES type_activite(id),
    FOREIGN KEY (id_lieu) REFERENCES lieu(id)
);


CREATE TABLE inscription (
    id INT AUTO_INCREMENT PRIMARY KEY,
    statut VARCHAR(255) NOT NULL DEFAULT 'en_attente',
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    id_utilisateur INT NOT NULL,
    id_activite INT NOT NULL,

    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id),
    FOREIGN KEY (id_activite) REFERENCES activite(id),

    UNIQUE (id_utilisateur, id_activite)
);


CREATE TABLE disponibilite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    statut BOOLEAN NOT NULL,
    date_disponibilite DATE NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    id_utilisateur INT NOT NULL,

    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);


CREATE TABLE bilan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nb_homme INT NULL,
    nb_femme INT NULL,
    commentaire VARCHAR(255),
    collecte VARCHAR(255),
    id_activite INT NOT NULL UNIQUE,

    FOREIGN KEY (id_activite) REFERENCES activite(id)
);

-- Donnees indispensables
INSERT INTO role (id, libelle)
VALUES
    (1, 'Benevole'),
    (2, 'Responsable'),
    (3, 'Administrateur');

INSERT INTO type_activite (libelle)
VALUES
    ('Petit déjeuner solidaire'),
    ('Maraude'),
    ('Collecte');

