
<?php

$message = "";
$type_message = "";

if (isset($_POST['valider'])) {

    $req = $bdd->prepare("
        SELECT * FROM utilisateur
        WHERE email = :email
    ");

    $req->execute([
        'email' => $_POST['email']
    ]);

    $utilisateur = $req->fetch(PDO::FETCH_ASSOC);

    if (!$utilisateur) {

        $message = "Adresse email introuvable dans la base de données.";
        $type_message = "erreur";

    } elseif (!password_verify($_POST['mdp'], $utilisateur['mdp'])) {

        $message = "Le mot de passe ne correspond pas.";
        $type_message = "erreur";

    } else {

        $_SESSION['user'] = $utilisateur;

        $message = "Connexion réussie !";
        $type_message = "succes";
    }
}
?>

<main class="contenu">

    <div class="connexion-container">

        <!-- IMAGE À GAUCHE -->
        <div class="connexion-image">
            <img src="img/img_connexion.jpg" alt="Illustration de connexion">
        </div>

        <!-- FORMULAIRE À DROITE -->
        <div class="connexion-formulaire">

            <h1 class="titre-page">Connexion</h1>

            <p class="texte-intro">
                Heureux de vous retrouver !
                Connectez-vous pour accéder à votre espace.
            </p>

            <?php if (!empty($message)) { ?>
                <p class="message-connexion <?= $type_message ?>">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php } ?>

            <form method="POST" action="" class="formulaire">

                <label for="email">Adresse email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Votre adresse email"
                    required
                >

                <label for="mdp">Mot de passe</label>
                <input
                    type="password"
                    id="mdp"
                    name="mdp"
                    placeholder="Votre mot de passe"
                    required
                >

                <button type="submit" name="valider" class="bouton">
                    Se connecter
                </button>

            </form>

        </div>

    </div>

</main>
