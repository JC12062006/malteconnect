CREATE DATABASE malte_connect;

USE malte_connect;


CREATE TABLE utilisateur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom varchar(255) NOT NULL,
    prenom varchar(255) NOT NULL,
    email varchar(255) NOT NULL,
    mdp varchar(255) NOT NULL,
    tel varchar(255) NOT NULL,
    lycee varchar(255) NOT NULL,
    date_naissance date NOT NULL,
    date_inscription TIMESTAMP NOT NULL
    id_inscription int FOREIGN KEY NOT NULL,
    id_etablissement int FOREIGN KEY NOT NULL,
    id_role int FOREIGN KEY NOT NULL
);



CREATE TABLE role (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle varchar(255),

);


CREATE TABLE etablissement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom varchar(255) NOT NULL,
    ville varchar(255) NOT NULL,
);

CREATE TABLE inscription (
    id INT AUTO_INCREMENT PRIMARY KEY,
    statut varchar(255) NOT NULL,
    date_inscription TIMESTAMP NOT NULL,
    id_activite int FOREIGN KEY NOT NULL
);

CREATE TABLE disponibilite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    statut boolean NOT NULL,
    id_utilisateur int FOREIGN KEY NOT NULL
);

CREATE TABLE activite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre varchar(255) NOT NULL,
    descriptions varchar(255) NOT NULL,
    date_activite date NOT NULL,
    heure_debut time NOT NULL,
    heure_fin time NOT NULL,
    nb_place int NOT NULL,
    id_bilan int FOREIGN KEY NOT NULL,
    id_type_activite int FOREIGN KEY NOT NULL,
    id_lieu int FOREIGN KEY NOT NULL
);

CREATE TABLE type_activite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle varchar(255) NOT NULL
);

CREATE TABLE bilan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nb_homme int NOT NULL,
    nb_femme int NOT NULL,
    commentaire varchar(255) NOT NULL,
    collecte varchar(255)
);

CREATE TABLE lieu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ville varchar(255) NOT NULL,
    adresse varchar(255) NOT NULL,
    code postal int NOT NULL

);



