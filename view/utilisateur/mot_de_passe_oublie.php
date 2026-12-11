<?php

if (!defined('ROOT')) {
    http_response_code(403);
    exit('Accès interdit.');
}

require_once ROOT . 'includes/mail.php';
$message = '';
$type_message = 'succes';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf_formulaire'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $message = 'Veuillez saisir une adresse email valide.';
        $type_message = 'erreur';
    } else {
        // Même réponse, que le compte existe ou non.
        $message = 'Si un compte correspond à cette adresse, un lien vous sera envoyé. Vérifiez aussi vos courriers indésirables.';

        // Limiter les demandes dans cette session et pour chaque compte.
        if (time() - ($_SESSION['derniere_demande_mdp'] ?? 0) >= 60) {
            $_SESSION['derniere_demande_mdp'] = time();
            $jetonHash = null;
            $id = null;

            try {
                $req = $bdd->prepare('SELECT id, email FROM utilisateur WHERE email = :email');
                $req->execute(['email' => $email]);
                $utilisateur = $req->fetch(PDO::FETCH_ASSOC);

                if ($utilisateur) {
                    $id = $utilisateur['id'];
                    $jeton = bin2hex(random_bytes(32));
                    $jetonHash = hash('sha256', $jeton);

                    // Mise à jour atomique : une demande par minute par compte.
                    $req = $bdd->prepare("
                        UPDATE utilisateur
                        SET reset_token_hash = :jeton,
                            reset_expire = DATE_ADD(NOW(), INTERVAL 30 MINUTE),
                            reset_demande = NOW()
                        WHERE id = :id AND email = :email
                        AND (reset_demande IS NULL OR reset_demande <= DATE_SUB(NOW(), INTERVAL 1 MINUTE))
                    ");
                    $req->execute([
                        'jeton' => $jetonHash,
                        'id' => $id,
                        'email' => $utilisateur['email']
                    ]);

                    if ($req->rowCount() === 1) {
                        $mail = creerMail();

                        // URL de confiance configurée localement, jamais le Host de la requête.
                        $url = rtrim($_ENV['APP_URL'] ?? '', '/');
                        $parties = parse_url($url);
                        if (!filter_var($url, FILTER_VALIDATE_URL) || !$parties ||
                            isset($parties['query']) || isset($parties['fragment']) ||
                            isset($parties['user']) || isset($parties['pass']) ||
                            !isset($parties['scheme'], $parties['host']) ||
                            ($parties['scheme'] !== 'https' &&
                             !($parties['scheme'] === 'http' && in_array($parties['host'], ['localhost', '127.0.0.1'], true)))) {
                            throw new RuntimeException('APP_URL absent ou invalide.');
                        }

                        $lien = $url . '/index.php?page=reinitialiser_mdp&jeton=' . $jeton;
                        $mail->addAddress($utilisateur['email']);
                        $mail->Subject = 'Malte Connect - Mot de passe oublié';
                        $mail->Body = "Bonjour,\n\n"
                            . "Pour choisir un nouveau mot de passe, cliquez sur ce lien :\n"
                            . $lien . "\n\n"
                            . "Ce lien est valable 30 minutes et ne peut être utilisé qu'une fois.\n"
                            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n\nMalte Connect";
                        $mail->send();
                    }
                }
            } catch (Throwable $e) {
                // Annuler uniquement le jeton de cette tentative si l'envoi échoue.
                if ($id !== null && $jetonHash !== null) {
                    try {
                        $req = $bdd->prepare('UPDATE utilisateur SET reset_token_hash = NULL, reset_expire = NULL WHERE id = :id AND reset_token_hash = :jeton');
                        $req->execute(['id' => $id, 'jeton' => $jetonHash]);
                    } catch (Throwable $erreur) {
                        error_log('Malte Connect : impossible de supprimer le jeton de réinitialisation.');
                    }
                }
                // Ne jamais enregistrer le lien ni le mot de passe dans le journal.
                error_log('Malte Connect : échec de la demande de réinitialisation (' . get_class($e) . ').');
            }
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
            <h1 class="titre-page">Mot de passe oublié ?</h1>
            <p class="texte-intro">Saisissez l'adresse email de votre compte. Nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
            <?php if ($message !== '') { ?>
                <p class="message-connexion <?= $type_message ?>" role="status"><?= htmlspecialchars($message) ?></p>
            <?php } ?>
            <form method="POST" action="index.php?page=mot_de_passe_oublie" class="formulaire">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">
                <label for="email">Votre adresse email</label>
                <input type="email" name="email" id="email" autocomplete="email" maxlength="255" required>
                <button type="submit" class="bouton">Recevoir un lien par email</button>
            </form>
            <p class="lien-mdp-oublie"><a href="index.php?page=connexion">Retour à la connexion</a></p>
        </div>
    </div>
</main>
