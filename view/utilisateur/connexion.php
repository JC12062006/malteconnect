<?php

$message = "";
$type_message = "";

// Vérification de l'envoi du formulaire
if (isset($_POST['valider']) && empty($_SESSION['user'])) {

    $email = trim($_POST['email']);
    $mdp = $_POST['mdp'];

    // Recherche de l'utilisateur
    $req = $bdd->prepare("
        SELECT * FROM utilisateur
        WHERE email = :email
    ");

    $req->execute([
        'email' => $email
    ]);

    $utilisateur = $req->fetch(PDO::FETCH_ASSOC);

    // Vérification des identifiants
    if (!$utilisateur || !password_verify($mdp, $utilisateur['mdp'])) {

        $message = "Adresse email ou mot de passe incorrect.";
        $type_message = "erreur";

    } elseif (!in_array((int) $utilisateur['id_role'], [1, 2, 3], true)) {

        $message = "Votre rôle utilisateur est invalide.";
        $type_message = "erreur";

    } else {

        // Sécurisation de la session
        session_regenerate_id(true);

        // Enregistrement des informations dans la session
        $_SESSION['user'] = [
            'id' => $utilisateur['id'],
            'nom' => $utilisateur['nom'],
            'prenom' => $utilisateur['prenom'],
            'email' => $utilisateur['email'],
            'id_role' => (int) $utilisateur['id_role']
        ];

        // Redirection vers l'accueil personnalisé
        header("Location: index.php?page=accueil");
        exit;
    }
}
?>

<main class="contenu">

    <div class="connexion-container">

        <!-- IMAGE À GAUCHE -->
        <div class="connexion-image">
            <img src="img/img_connexion.jpg"
                 alt="Illustration de connexion">
        </div>

        <!-- FORMULAIRE À DROITE -->
        <div class="connexion-formulaire">

            <h1 class="titre-page">Connexion</h1>

            <?php if (empty($_SESSION['user'])) { ?>

                <p class="texte-intro">
                    Heureux de vous retrouver !
                    Connectez-vous pour accéder à votre espace.
                </p>

                <?php if (!empty($message)) { ?>

                    <p class="message-connexion <?= $type_message ?>">
                        <?= htmlspecialchars($message) ?>
                    </p>

                <?php } ?>

                <form method="POST"
                      action="index.php?page=connexion"
                      class="formulaire">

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

                    <button type="submit"
                            name="valider"
                            class="bouton">
                        Se connecter
                    </button>

                </form>

                <p class="texte-intro">
                    Vous n'avez pas encore de compte ?

                    <a href="index.php?page=inscription">
                        Inscrivez-vous
                    </a>
                </p>

            <?php } else { ?>

                <p class="texte-intro">
                    Vous êtes déjà connecté,
                    <?= htmlspecialchars($_SESSION['user']['prenom']) ?>.
                </p>

                <a href="index.php?page=accueil" class="bouton">
                    Accéder à mon espace
                </a>

            <?php } ?>

        </div>

    </div>

</main>