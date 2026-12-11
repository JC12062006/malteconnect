<?php

if (!defined('ROOT')) {
    http_response_code(403);
    exit('Accès interdit.');
}

$message = '';
$jeton = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['jeton'] ?? '') : ($_GET['jeton'] ?? '');
$valide = false;

// Vérification du format et de l'expiration du lien.
if (is_string($jeton) && preg_match('/\A[a-f0-9]{64}\z/', $jeton)) {
    $jetonHash = hash('sha256', $jeton);
    $req = $bdd->prepare('SELECT id FROM utilisateur WHERE reset_token_hash = :jeton AND reset_expire > NOW()');
    $req->execute(['jeton' => $jetonHash]);
    $id = $req->fetchColumn();
    $valide = $id !== false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf_formulaire'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    if ($valide) {
        $mdp = $_POST['mdp'] ?? '';
        $confirmation = $_POST['confirmation_mdp'] ?? '';

        if (!motDePasseValide($mdp)) {
            $message = aideMotDePasse();
        } elseif ($mdp !== $confirmation) {
            $message = 'Les deux mots de passe ne correspondent pas.';
        } else {
            // Consommer le jeton dans la même requête que le changement du mot de passe.
            $req = $bdd->prepare("
                UPDATE utilisateur
                SET mdp = :mdp, reset_token_hash = NULL, reset_expire = NULL
                WHERE id = :id AND reset_token_hash = :jeton AND reset_expire > NOW()
            ");
            $req->execute([
                'mdp' => password_hash($mdp, PASSWORD_DEFAULT),
                'id' => $id,
                'jeton' => $jetonHash
            ]);

            if ($req->rowCount() === 1) {
                // Pas de connexion automatique après une réinitialisation.
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['message_reinitialisation'] = 'Votre mot de passe a bien été modifié. Vous pouvez vous connecter.';
                header('Location: index.php?page=connexion');
                exit;
            }
            $valide = false;
        }
    }
}
?>

<main class="contenu">
    <div class="connexion-container">
        <div class="connexion-image">
            <img src="img/img_connexion.jpg" alt="">
        </div>
        <div class="connexion-formulaire">
            <h1 class="titre-page">Nouveau mot de passe</h1>
            <?php if (!$valide) { ?>
                <p class="message-connexion erreur" role="alert">Ce lien est invalide, expiré ou a déjà été utilisé.</p>
                <p class="lien-mdp-oublie"><a href="index.php?page=mot_de_passe_oublie">Demander un nouveau lien</a></p>
            <?php } else { ?>
                <p class="texte-intro">Choisissez votre nouveau mot de passe, puis confirmez-le.</p>
                <?php if ($message !== '') { ?>
                    <p class="message-connexion erreur" role="alert"><?= htmlspecialchars($message) ?></p>
                <?php } ?>
                <form method="POST" action="index.php?page=reinitialiser_mdp" class="formulaire">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">
                    <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
                    <label for="mdp">Nouveau mot de passe</label>
                    <input type="password" name="mdp" id="mdp" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="regles-mdp" required>
                    <p id="regles-mdp" class="regles-mdp"><?= htmlspecialchars(aideMotDePasse()) ?></p>
                    <label for="confirmation_mdp">Confirmer le mot de passe</label>
                    <input type="password" name="confirmation_mdp" id="confirmation_mdp" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <button type="submit" class="bouton">Enregistrer mon mot de passe</button>
                </form>
            <?php } ?>
            <p class="lien-mdp-oublie"><a href="index.php?page=connexion">Retour à la connexion</a></p>
        </div>
    </div>
</main>
