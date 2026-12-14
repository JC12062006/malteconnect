<?php
/** @var string $page **/
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Malte Connect</title>

<!-- ==========================
     CSS COMMUN
     ========================== -->

<link rel="stylesheet" href="css/index.css">
<link rel="stylesheet" href="css/header-footer.css">

<!-- ==========================
     ACCUEIL
     ========================== -->

<?php if ($page == 'accueil') { ?>

    <?php if (empty($_SESSION['user'])) { ?>

        <link rel="stylesheet" href="css/accueil.css">

    <?php } else { ?>

        <link rel="stylesheet" href="css/accueil_connecte.css">

        <?php if (
            $_SESSION['user']['id_role'] == 1 ||
            $_SESSION['user']['id_role'] == 2
        ) { ?>

            <link rel="stylesheet" href="css/benevole.css">

        <?php } elseif ($_SESSION['user']['id_role'] == 3) { ?>

            <link rel="stylesheet" href="css/admin.css">

        <?php } ?>

    <?php } ?>

<!-- ==========================
     UTILISATEUR
     ========================== -->

<?php } elseif (
    $page == 'connexion' ||
    $page == 'mot_de_passe_oublie' ||
    $page == 'reinitialiser_mdp'
) { ?>

    <link rel="stylesheet" href="css/connexion.css">

<?php } elseif ($page == 'inscription') { ?>

    <link rel="stylesheet" href="css/inscription.css">

<?php } elseif (
    $page == 'verificationemail' ||
    $page == 'renvoyerverification'
) { ?>

    <link rel="stylesheet" href="css/verification_email.css">

<?php } elseif ($page == 'profil') { ?>

    <link rel="stylesheet" href="css/profil.css">

<!-- ==========================
     BÉNÉVOLE
     ========================== -->

<?php } elseif ($page == 'listeactivite'
    || $page == 'mesinscriptions') { ?>

    <link rel="stylesheet" href="css/benevole.css">

<!-- ==========================
     RESPONSABLE
     ========================== -->

<?php } elseif ($page == 'activitesresponsable'
    || $page == 'bilan_activite'
    || $page == 'historique_activites'
    || $page == 'gestion_inscriptions'
    || $page == 'planning'){ ?>

    <link rel="stylesheet" href="css/responsable.css">
    <link rel="stylesheet" href="css/gestion_inscrits.css">
    <link rel="stylesheet" href="css/planning.css">

<!-- ==========================
     ADMINISTRATEUR
     ========================== -->

<?php } elseif ($page == 'gestionutilisateurs') { ?>

    <link rel="stylesheet" href="css/admin.css">
    <script src="js/admin.js" defer></script>

<!-- ==========================
     PAGES DU FOOTER
     ========================== -->

<?php } elseif ($page == 'petitdejeuner'
    || $page == 'maraudes'
    || $page == 'collectes'
    || $page == 'contact'
    || $page == 'aide'
    || $page == 'mentionslegales'
    || $page == 'confidentialite') { ?>

    <link rel="stylesheet" href="css/footer-pages.css">

<?php } ?>

</head>

<body>

    <header class="site-header">

         <p class="site-brand">
    <a href="index.php?page=accueil"><img src="img/logo-ordre-de-malte-img.png" alt=""></a>
    Malte Connect
</p>

<nav aria-label="Navigation principale">

    <a href="index.php?page=accueil">

        <?php if (($_SESSION['user']['id_role'] ?? 0) == 3) { ?>

            Tableau de bord

        <?php } else { ?>

            Accueil

        <?php } ?>

    </a>
    <?php if (empty($_SESSION['user'])) { ?>

        <a href="index.php?page=connexion">
            Connexion
        </a>

        <a href="index.php?page=inscription" class="bouton">
            Inscription 
        </a>

    <?php } else { ?>

        <?php if ($_SESSION['user']['id_role'] == 1) { ?>

            <a href="index.php?page=listeactivite">
                Les activités
            </a>

            <a href="index.php?page=mesinscriptions">
                Mes inscriptions
            </a>

            <!--<a href="index.php?page=mesdisponibilites">
                Mes disponibilités
            </a> -->

        <?php } elseif ($_SESSION['user']['id_role'] == 2) { ?>


            <a href="index.php?page=planning">
                Activités à venir
            </a>

            <a href="index.php?page=activitesresponsable">
                Gestion des activités
            </a>

            <a href="index.php?page=gestion_inscriptions">
                Gestion des inscriptions
            </a>


        <?php } elseif ($_SESSION['user']['id_role'] == 3) { ?>

            <a href="index.php?page=gestionutilisateurs">
                Gestion des utilisateurs
            </a>

        <?php } ?>

        <a href="index.php?page=profil">
            Mon profil
        </a>

        <form method="POST"
              action="index.php?page=deconnexion"
              class="formulaire-deconnexion">

            <input type="hidden"
                   name="csrf"
                   value="<?= htmlspecialchars($_SESSION['csrf_deconnexion']) ?>">

            <button type="submit" class="bouton">
                Déconnexion
            </button>

        </form>

    <?php } ?>

</nav>

    </header>
