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

        <?php
// Si $bdd n'est pas déjà inclus plus haut dans index.php ou accueil.php

$req = $bdd->prepare("
    SELECT 
        a.id,
        a.titre,
        a.descriptions,
        a.date_activite,
        a.heure_debut,
        a.heure_fin,
        a.nb_place,
        t.libelle AS type_activite,
        l.adresse,
        l.code_postal,
        l.ville,
        (SELECT COUNT(*) FROM inscription i WHERE i.id_activite = a.id) AS nb_inscrits
    FROM activite a
    JOIN type_activite t ON t.id = a.id_type_activite
    JOIN lieu l ON l.id = a.id_lieu
    WHERE CONCAT(a.date_activite, ' ', a.heure_fin) >= NOW()
    ORDER BY a.date_activite ASC, a.heure_debut ASC
");
$req->execute();
$activites = $req->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Prochaines activités</h2>

<?php if (empty($activites)) { ?>
    <p>Aucune prochaine activité prévue pour le moment.</p>
<?php } else { ?>
  
            <?php foreach ($activites as $act) { ?>
                    <p>Titre: <?= htmlspecialchars($act['titre']) ?></p>
                    <p>Type: <?= htmlspecialchars($act['type_activite']) ?></p>
                    <p>Description: <?= htmlspecialchars($act['descriptions']) ?></p>
                    <p>Date: <?= date('d/m/Y', strtotime($act['date_activite'])) ?></p>
                    <p>Horaires: <?= substr($act['heure_debut'], 0, 5) ?> - <?= substr($act['heure_fin'], 0, 5) ?></p>
                    <p>Lieu: <?= htmlspecialchars($act['adresse'] . ', ' . $act['code_postal'] . ' ' . $act['ville']) ?></p>
                    <p>Inscrits:<?= (int)$act['nb_inscrits'] ?> / <?= (int)$act['nb_place'] ?></p>
            <?php } ?>

<?php } ?>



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


                    <a href="index.php?page=statistiques"
                       class="carte-fonctionnalite">

                        <h3>Statistiques</h3>

                        <p>
                            Consultez les résultats
                            des actions solidaires.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

 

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

                    <a href="index.php?page=bilan_activite"
                       class="carte-fonctionnalite">

                        <h3>Saisir un bilan</h3>

                        <p>
                            Renseignez les résultats d'une activité terminée.
                        </p>

                        <span>Accéder &rarr;</span>

                    </a>

                    <a href="index.php?page=historique_activites"
                       class="carte-fonctionnalite">

                        <h3>Historique des activités</h3>

                        <p>
                            Consultez les activités clôturées et leurs bilans.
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

        </div>

    </div>

</section>