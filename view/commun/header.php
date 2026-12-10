<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Malte Connect</title>

    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/header-footer.css">
    <link rel="stylesheet" href="css/accueil.css">
    <link rel="stylesheet" href="css/inscription.css">
    <link rel="stylesheet" href="css/connexion.css">
    <link rel="stylesheet" href="css/creation_activites.css">
    <link rel="stylesheet" href="css/footer-pages.css">


    <link rel="stylesheet" href="css/profil.css">
    <link rel="stylesheet" href="css/liste_activite.css">
    <link rel="stylesheet" href="css/mes_inscriptions.css">

<?php if (isset($page) && $page == 'gestionutilisateurs') { ?>        
<link rel="stylesheet" href="css/admin.css">
        <script src="js/admin.js" defer></script>
    <?php } ?>

    <script src="js/script.js" defer></script>

</head>

<body>

    <header class="site-header">

         <p class="site-brand">
    <a href="index.php?page=accueil"><img src="img/logo-ordre-de-malte-img.png" alt=""></a>
    Malte Connect
</p>

<nav aria-label="Navigation principale">

    <a href="index.php?page=accueil">
        Accueil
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

            <a href="index.php?page=activitesresponsable">
                Gestion des activités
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