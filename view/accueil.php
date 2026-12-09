<?php if (empty($_SESSION['user'])) { ?>

    <!-- ==========================
         ACCUEIL PUBLIC
         ========================== -->

    <section class="carousel">

        <div class="carousel-images">
            <img src="img/img1.jpg" class="active" alt="1">
            <img src="img/img2.jpg" alt="2">
            <img src="img/img3.jpg" alt="3">
            <img src="img/img4.jpg" alt="4">
            <img src="img/img5.png" alt="5">
            <img src="img/img6.jpg" alt="6">
        </div>

        <div class="carousel-overlay"></div>

        <div class="carousel-contenu">

            <h1>Ensemble, faisons vivre la solidarité.</h1>

            <p>
                Bienvenue sur Malte Connect, votre plateforme dédiée
                à l'organisation et à la coordination des bénévoles
                de l'Ordre de Malte à Vincennes.
            </p>

            <a href="index.php?page=inscription" class="bouton">
                Devenir bénévole
            </a>

        </div>

    </section>

    <section class="activites">

        <h2>Nos activités solidaires</h2>

        <p class="intro">
            Découvrez les différentes actions de nos bénévoles.
        </p>

        <div class="cartes-container">

            <!-- Carte 1 -->

            <div class="carte">

                <img src="img/petit-dejeuner.jpg"
                     alt="Petit-déjeuner solidaire">

                <div class="carte-contenu">

                    <h3>Petits-déjeuners solidaires</h3>

                    <p>
                        Accueillir les personnes dans le besoin
                        et leur proposer un petit-déjeuner.
                    </p>

                </div>

            </div>

            <!-- Carte 2 -->

            <div class="carte">

                <img src="img/maraude.jpg" alt="Maraude">

                <div class="carte-contenu">

                    <h3>Maraudes</h3>

                    <p>
                        Aller à la rencontre des personnes sans-abri
                        et distribuer des repas.
                    </p>

                </div>

            </div>

            <!-- Carte 3 -->

            <div class="carte">

                <img src="img/collecte.jpg" alt="Collecte solidaire">

                <div class="carte-contenu">

                    <h3>Collectes solidaires</h3>

                    <p>
                        Récolter des denrées et des produits
                        de première nécessité.
                    </p>

                </div>

            </div>

        </div>

    </section>

<?php } else { ?>

    <!-- ==========================
         ACCUEIL UTILISATEUR CONNECTÉ
         ========================== -->

    <?php

    $prenom = $_SESSION['user']['prenom'];
    $id_role = (int) $_SESSION['user']['id_role'];

    ?>

    <main class="contenu">

        <section class="accueil-connecte">

            <!-- ==========================
                 ESPACE BÉNÉVOLE
                 ========================== -->

            <?php if ($id_role == 1) { ?>

                <?php

                // ==========================
                // MINI-PLANNING
                // ==========================

                $req = $bdd->prepare("
                    SELECT a.titre,
                        a.date_activite,
                        a.heure_debut,
                        a.heure_fin,
                        l.ville

                    FROM activite a

                    INNER JOIN lieu l
                        ON l.id = a.id_lieu

                    WHERE TIMESTAMP(
                        a.date_activite,
                        a.heure_debut
                    ) > NOW()

                    ORDER BY a.date_activite, a.heure_debut

                    LIMIT 3
                ");

                $req->execute();

                $prochaines_activites = $req->fetchAll(PDO::FETCH_ASSOC);

                // ==========================
                // COMPTEURS PERSONNALISÉS
                // ==========================

                $req = $bdd->prepare("
                    SELECT i.statut, COUNT(*) AS nombre

                    FROM inscription i

                    INNER JOIN activite a
                        ON a.id = i.id_activite

                    WHERE i.id_utilisateur = :id

                    AND TIMESTAMP(
                        a.date_activite,
                        a.heure_debut
                    ) > NOW()

                    AND i.statut IN ('en_attente', 'confirmee')

                    GROUP BY i.statut
                ");

                $req->execute([
                    'id' => $_SESSION['user']['id']
                ]);

                $compteurs = $req->fetchAll(PDO::FETCH_KEY_PAIR);

                ?>

                <!-- Bannière de bienvenue -->

                <div class="bienvenue">

                    <span>ESPACE BÉNÉVOLE</span>

                    <h1>
                        Bienvenue, <?= htmlspecialchars($prenom) ?> !
                    </h1>

                    <p>
                        Retrouvez vos activités solidaires et
                        organisez vos prochaines participations.
                    </p>

                </div>

                <!-- ==========================
                    MINI-PLANNING
                    ========================== -->

                <section class="benevole-apercu">

                    <!-- Compteurs -->

                    <div class="benevole-indicateurs">

                        <a href="index.php?page=mesinscriptions"
                        class="benevole-indicateur">

                            <strong>

                                <?= (int) ($compteurs['confirmee'] ?? 0) ?>

                            </strong>

                            <span>
                                Participations confirmées à venir
                            </span>

                        </a>

                        <a href="index.php?page=mesinscriptions"
                        class="benevole-indicateur">

                            <strong>

                                <?= (int) ($compteurs['en_attente'] ?? 0) ?>

                            </strong>

                            <span>
                                Demandes en attente
                            </span>

                        </a>

                    </div>

                    <!-- Titre du planning -->

                    <div class="benevole-section-titre">

                        <h2>Prochaines activités</h2>

                        <a class="benevole-lien"
                        href="index.php?page=listeactivite">

                            Tout le planning &rarr;

                        </a>

                    </div>

                    <!-- Liste des trois prochaines activités -->

                    <div class="benevole-liste">

                        <?php foreach ($prochaines_activites as $a) { ?>

                            <article class="benevole-ligne">

                                <div class="benevole-date">

                                    <strong>

                                        <?= date(
                                            'd',
                                            strtotime($a['date_activite'])
                                        ) ?>

                                    </strong>

                                    <span>

                                        <?= date(
                                            'm/Y',
                                            strtotime($a['date_activite'])
                                        ) ?>

                                    </span>

                                </div>

                                <div class="benevole-ligne-info">

                                    <h3>

                                        <?= htmlspecialchars($a['titre']) ?>

                                    </h3>

                                    <p>

                                        <?= htmlspecialchars(
                                            substr($a['heure_debut'], 0, 5)
                                        ) ?>

                                        –

                                        <?= htmlspecialchars(
                                            substr($a['heure_fin'], 0, 5)
                                        ) ?>

                                        ·

                                        <?= htmlspecialchars($a['ville']) ?>

                                    </p>

                                </div>

                                <a class="benevole-lien"
                                href="index.php?page=listeactivite">

                                    Voir le planning &rarr;

                                </a>

                            </article>

                        <?php } ?>

                        <?php if (empty($prochaines_activites)) { ?>

                            <div class="benevole-vide">

                                Aucune activité à venir pour le moment.

                            </div>

                        <?php } ?>

                    </div>

                </section>

                <!-- ==========================
                    ACCÈS RAPIDES
                    ========================== -->

                <h2>Accès rapides</h2>

                <div class="fonctionnalites">

                    <a href="index.php?page=listeactivite"
                    class="carte-fonctionnalite">

                        <h3>Les activités</h3>

                        <p>
                            Consultez les prochaines activités
                            et inscrivez-vous.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=mesinscriptions"
                    class="carte-fonctionnalite">

                        <h3>Mes inscriptions</h3>

                        <p>
                            Consultez et suivez vos demandes
                            de participation.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=profil"
                    class="carte-fonctionnalite">

                        <h3>Mon profil</h3>

                        <p>
                            Consultez et modifiez vos
                            informations personnelles.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                </div>

            <!-- ==========================
                 ESPACE RESPONSABLE
                 ========================== -->

            <?php } elseif ($id_role == 2) { ?>

                <div class="bienvenue">

                    <span>ESPACE RESPONSABLE</span>

                    <h1>
                        Bienvenue, <?= htmlspecialchars($prenom) ?> !
                    </h1>

                    <p>
                        Organisez les activités solidaires
                        et coordonnez les bénévoles.
                    </p>

                </div>

                <h2>Mes fonctionnalités</h2>

                <div class="fonctionnalites">

                    <a href="index.php?page=activitesresponsable"
                       class="carte-fonctionnalite">

                        <h3>Gestion des activités</h3>

                        <p>
                            Créez, modifiez et consultez
                            les activités solidaires.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=gestioninscriptions"
                       class="carte-fonctionnalite">

                        <h3>Gestion des inscriptions</h3>

                        <p>
                            Consultez et validez les demandes
                            de participation.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=listebenevoles"
                       class="carte-fonctionnalite">

                        <h3>Les bénévoles</h3>

                        <p>
                            Consultez les bénévoles et
                            leurs disponibilités.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=gestionbilans"
                       class="carte-fonctionnalite">

                        <h3>Gestion des bilans</h3>

                        <p>
                            Renseignez et consultez les bilans
                            des activités réalisées.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=statistiques"
                       class="carte-fonctionnalite">

                        <h3>Statistiques</h3>

                        <p>
                            Consultez les résultats
                            des actions solidaires.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=profil"
                       class="carte-fonctionnalite">

                        <h3>Mon profil</h3>

                        <p>
                            Gérez vos informations personnelles.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                </div>

            <!-- ==========================
                 ESPACE ADMINISTRATEUR
                 ========================== -->

            <?php } elseif ($id_role == 3) { ?>

                <div class="bienvenue">

                    <span>ESPACE ADMINISTRATEUR</span>

                    <h1>
                        Bienvenue, <?= htmlspecialchars($prenom) ?> !
                    </h1>

                    <p>
                        Administrez les utilisateurs et
                        les données de Malte Connect.
                    </p>

                </div>

                <h2>Mes fonctionnalités</h2>

                <div class="fonctionnalites">

                    <a href="index.php?page=gestionutilisateurs"
                       class="carte-fonctionnalite">

                        <h3>Gestion des utilisateurs</h3>

                        <p>
                            Gérez les comptes utilisateurs
                            et leurs rôles.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=gestionetablissements"
                       class="carte-fonctionnalite">

                        <h3>Les établissements</h3>

                        <p>
                            Gérez les établissements scolaires
                            partenaires.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=gestionlieux"
                       class="carte-fonctionnalite">

                        <h3>Les lieux</h3>

                        <p>
                            Gérez les lieux de rendez-vous
                            des activités.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=gestiontypesactivites"
                       class="carte-fonctionnalite">

                        <h3>Types d'activités</h3>

                        <p>
                            Gérez les catégories
                            d'activités solidaires.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=activitesresponsable"
                       class="carte-fonctionnalite">

                        <h3>Gestion des activités</h3>

                        <p>
                            Consultez et administrez
                            les activités.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=gestioninscriptions"
                       class="carte-fonctionnalite">

                        <h3>Gestion des inscriptions</h3>

                        <p>
                            Supervisez les inscriptions
                            des bénévoles.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=gestionbilans"
                       class="carte-fonctionnalite">

                        <h3>Gestion des bilans</h3>

                        <p>
                            Consultez les bilans
                            des activités réalisées.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=profil"
                       class="carte-fonctionnalite">

                        <h3>Mon profil</h3>

                        <p>
                            Gérez vos informations personnelles.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                </div>

            <?php } else { ?>

                <p>Votre rôle utilisateur est inconnu.</p>

            <?php } ?>

        </section>

    </main>

<?php } ?>