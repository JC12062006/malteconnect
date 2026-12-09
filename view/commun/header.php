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



</head>

<body>

    <header class="site-header">

         <p class="site-brand">
    <a href="index.php?page=accueil"><img src="img/logo-ordre-de-malte-img.png" alt=""></a>
    Malte Connect
</p>

    <nav aria-label="Navigation principale">

        <a href="index.php?page=accueil">Accueil</a>

        <?php if (empty($_SESSION['user'])) { ?>

            <a href="index.php?page=connexion">
                Connexion
            </a>

            <a href="index.php?page=inscription" class="bouton">
                Inscription
            </a>

        <?php } else { ?>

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