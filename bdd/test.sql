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

ALTER TABLE utilisateur
    ADD COLUMN reset_token_hash CHAR(64) NULL UNIQUE,
    ADD COLUMN reset_expire DATETIME NULL,
    ADD COLUMN reset_demande DATETIME NULL;