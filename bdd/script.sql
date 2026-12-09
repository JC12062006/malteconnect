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
    tel VARCHAR(255) NOT NULL,
    date_naissance DATE NOT NULL,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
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
    id_type_activite INT NOT NULL,
    id_lieu INT NOT NULL,

    FOREIGN KEY (id_type_activite) REFERENCES type_activite(id),
    FOREIGN KEY (id_lieu) REFERENCES lieu(id)
);


CREATE TABLE inscription (
    id INT AUTO_INCREMENT PRIMARY KEY,
    statut VARCHAR(255) NOT NULL,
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

INSERT INTO utilisateur
(nom, prenom, email, mdp, tel, date_naissance, id_etablissement, id_role)
VALUES
(
    'Test',
    'Benevole',
    'benevole@test.fr',
    '$2y$12$rpYEjETwYtWMsywqfMxb5OKgscAKdyeC1XD8fb/jqhcnQ6HabyUJm',
    '0600000001',
    '2000-01-01',
    NULL,
    1
),
(
    'Test',
    'Responsable',
    'responsable@test.fr',
    '$2y$12$AkEx1JnqWe7BoU1kRRj8s.sep2.GFmRTHtXnU93JjJKvRYOznNF7O',
    '0600000002',
    '1990-01-01',
    NULL,
    2
),
(
    'Test',
    'Administrateur',
    'admin@test.fr',
    '$2y$12$frKrOC6f0fbbEXNCFCRzm.XZoY0Uc/KmWL3MpYY4iK8RuxdWEoOIa',
    '0600000003',
    '1985-01-01',
    NULL,
    3
);
