<?php

if (!defined('ROOT')) {
    http_response_code(403);
    exit('Accès interdit.');
}

$message = "";
$succes = false;
$jetonValide = false;

// Récupération du jeton
$jeton = $_POST['jeton'] ?? $_GET['jeton'] ?? '';

// Vérification du format du jeton
if (
    is_string($jeton) &&
    preg_match('/\A[a-f0-9]{64}\z/', $jeton)
) {

    $jetonHash = hash('sha256', $jeton);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Vérification CSRF
        if (
            !is_string($_POST['csrf'] ?? null) ||
            !hash_equals($_SESSION['csrf_formulaire'], $_POST['csrf'])
        ) {
            http_response_code(403);
            exit('Requête invalide.');
        }

        // Activation du compte
        $req = $bdd->prepare("
            UPDATE utilisateur
            SET email_verifie = TRUE,
                verification_token_hash = NULL,
                verification_expire = NULL,
                verification_demande = NULL
            WHERE verification_token_hash = :jeton
            AND verification_expire > NOW()
            AND email_verifie = FALSE
        ");

        $req->execute([
            'jeton' => $jetonHash
        ]);

        if ($req->rowCount() === 1) {

            $succes = true;
            $message = "Votre adresse email a été confirmée avec succès.";

        } else {

            $message = "Ce lien est invalide, expiré ou déjà utilisé.";

        }

    } else {

        // Vérification de la validité du lien
        $req = $bdd->prepare("
            SELECT id
            FROM utilisateur
            WHERE verification_token_hash = :jeton
            AND verification_expire > NOW()
            AND email_verifie = FALSE
        ");

        $req->execute([
            'jeton' => $jetonHash
        ]);

        if ($req->fetchColumn()) {

            $jetonValide = true;

        } else {

            $message = "Ce lien est invalide, expiré ou déjà utilisé.";

        }
    }

} else {

    $message = "Le lien de confirmation est invalide.";

}
?>

<main class="contenu">

    <section class="verification-container">

        <div class="verification-carte">

            <?php if ($succes) { ?>

                <div class="verification-icone succes">
                    &#10003;
                </div>

                <h1>Adresse email confirmée !</h1>

                <p><?= htmlspecialchars($message) ?></p>

                <p>
                    Votre compte Malte Connect est désormais activé.
                    Vous pouvez accéder à votre espace personnel.
                </p>

                <a href="index.php?page=connexion" class="bouton">
                    Se connecter
                </a>

            <?php } elseif ($jetonValide) { ?>

                <div class="verification-icone">
                    &#9993;
                </div>

                <h1>Confirmez votre adresse email</h1>

                <p>
                    Cliquez sur le bouton ci-dessous pour finaliser
                    votre inscription sur Malte Connect.
                </p>

                <form method="POST"
                      action="index.php?page=verificationemail">

                    <input type="hidden" name="csrf"
                           value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">

                    <input type="hidden" name="jeton"
                           value="<?= htmlspecialchars($jeton) ?>">

                    <button type="submit" class="bouton">
                        Confirmer mon adresse email
                    </button>

                </form>

            <?php } else { ?>

                <div class="verification-icone erreur">
                    !
                </div>

                <h1>Confirmation impossible</h1>

                <p><?= htmlspecialchars($message) ?></p>

                <a href="index.php?page=renvoyerverification"
                   class="bouton">

                    Recevoir un nouveau lien

                </a>

            <?php } ?>

        </div>

    </section>

</main>