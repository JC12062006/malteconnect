<?php

if (!defined('ROOT')) {
    http_response_code(403);
    exit('Accès interdit.');
}

require_once ROOT . 'includes/verification_email.php';

$message = "";
$type_message = "succes";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification CSRF
    if (
        !is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf_formulaire'], $_POST['csrf'])
    ) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    $email = is_string($_POST['email'] ?? null)
        ? trim($_POST['email'])
        : '';

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 255
    ) {

        $message = "Veuillez saisir une adresse email valide.";
        $type_message = "erreur";

    } else {

        $message = "Si un compte non vérifié correspond à cette adresse,
        un nouveau lien de confirmation vous sera envoyé.";

        // Limitation des demandes
        if (time() - ($_SESSION['derniere_verification_email'] ?? 0) >= 60) {

            $_SESSION['derniere_verification_email'] = time();

            // Recherche de l'utilisateur
            $req = $bdd->prepare("
                SELECT id, email, prenom
                FROM utilisateur
                WHERE email = :email
                AND email_verifie = FALSE
            ");

            $req->execute([
                'email' => $email
            ]);

            $utilisateur = $req->fetch(PDO::FETCH_ASSOC);

            if ($utilisateur) {

                envoyerVerificationEmail(
                    $bdd,
                    $utilisateur['id'],
                    $utilisateur['email'],
                    $utilisateur['prenom']
                );

            }
        }
    }
}
?>

<main class="contenu">

    <section class="verification-container">

        <div class="verification-carte">

            <div class="verification-icone">
                &#9993;
            </div>

            <h1>Renvoyer le mail de confirmation</h1>

            <p>
                Saisissez votre adresse email pour recevoir
                un nouveau lien de confirmation.
            </p>

            <?php if (!empty($message)) { ?>

                <p class="message-connexion <?= $type_message ?>"
                   role="status">

                    <?= htmlspecialchars($message) ?>

                </p>

            <?php } ?>

            <form method="POST"
                  action="index.php?page=renvoyerverification"
                  class="formulaire">

                <input type="hidden" name="csrf"
                       value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">

                <label for="email">Adresse email</label>

                <input type="email"
                       id="email"
                       name="email"
                       maxlength="255"
                       autocomplete="email"
                       placeholder="Votre adresse email"
                       required>

                <button type="submit" class="bouton">
                    Renvoyer le mail
                </button>

            </form>

            <p class="lien-mdp-oublie">

                <a href="index.php?page=connexion">
                    Retour à la connexion
                </a>

            </p>

        </div>

    </section>

</main>