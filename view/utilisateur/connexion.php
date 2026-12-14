<?php

$message = "";
$type_message = "";

// Message après la réinitialisation du mot de passe
if (isset($_SESSION['message_reinitialisation'])) {

    $message = $_SESSION['message_reinitialisation'];
    $type_message = "succes";

    unset($_SESSION['message_reinitialisation']);
}

// Vérification de l'envoi du formulaire
if (isset($_POST['valider']) && empty($_SESSION['user'])) {

    // Vérification du jeton de sécurité
    if (
        !is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf_formulaire'], $_POST['csrf'])
    ) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    // Récupération sécurisée des informations
    $email = is_string($_POST['email'] ?? null)
        ? trim($_POST['email'])
        : '';

    $mdp = is_string($_POST['mdp'] ?? null)
        ? $_POST['mdp']
        : '';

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

    } elseif (!(bool) $utilisateur['email_verifie']) {

        $message = "Veuillez confirmer votre adresse email avant de vous connecter.";
        $type_message = "erreur";

    } elseif (!in_array((int) $utilisateur['id_role'], [1, 2, 3], true)) {

        $message = "Votre rôle utilisateur est invalide.";
        $type_message = "erreur";

    } else {

    // Enregistrement de la dernière connexion
        $req = $bdd->prepare("
            UPDATE utilisateur
            SET derniere_connexion = NOW()
            WHERE id = :id
        ");

        $req->execute([
            'id' => $utilisateur['id']
        ]);

        // Sécurisation de la session
        session_regenerate_id(true);

        // Enregistrement des informations dans la session
        $_SESSION['user'] = [
            'id' => $utilisateur['id'],
            'nom' => $utilisateur['nom'],
            'prenom' => $utilisateur['prenom'],
            'email' => $utilisateur['email'],
            'id_role' => (int) $utilisateur['id_role'],
            'empreinte_mdp' => hash('sha256', $utilisateur['mdp'])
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

                    <p class="message-connexion <?= $type_message ?>"
                       role="status">

                        <?= htmlspecialchars($message) ?>

                    </p>

                <?php } ?>

                <form method="POST"
                      action="index.php?page=connexion"
                      class="formulaire">

                    <!-- Jeton de sécurité -->
                    <input type="hidden"
                           name="csrf"
                           value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">

                    <label for="email">Adresse email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Votre adresse email"
                        autocomplete="email"
                        required
                    >

                    <label for="mdp">Mot de passe</label>

                    <input
                        type="password"
                        id="mdp"
                        name="mdp"
                        placeholder="Votre mot de passe"
                        autocomplete="current-password"
                        required
                    >

                    <!-- Mot de passe oublié -->
                    <p class="lien-mdp-oublie">

                        <a href="index.php?page=mot_de_passe_oublie">
                            Mot de passe oublié ?
                        </a>
                    </p>

                    <p class="lien-mdp-oublie">

                        <a href="index.php?page=renvoyerverification">
                            Vous n'avez pas reçu votre mail de confirmation ?
                        </a>

                    </p>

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