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

                    // Activation du format HTML
                    $mail->isHTML(true);

                    // Objet du mail
                    $mail->Subject = 'Malte Connect - Réinitialisation de votre mot de passe';

                    // Sécurisation du lien
                    $lienHTML = htmlspecialchars($lien, ENT_QUOTES, 'UTF-8');

                    // Année actuelle
                    $annee = date('Y');

                    $mail->addEmbeddedImage(
                    ROOT . 'img/logo-ordre-de-malte-img.png',
                    'logo_malte'
                    );

                    // Contenu du mail
                    $mail->Body = <<<HTML

                    <!DOCTYPE html>
                    <html lang="fr">

                    <head>
                        <meta charset="UTF-8">
                        <meta name="viewport" content="width=device-width, initial-scale=1.0">
                        <img src="cid:logo_malte"
                        alt="Logo de l'Ordre de Malte"
                        width="65"
                        style="display:block; margin:0 auto 15px;">
                        <title>Malte Connect</title>
                    </head>

                    <body style="margin:0; padding:0; background-color:#F5F5F5; font-family:Arial, Helvetica, sans-serif; color:#333333;">

                        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
                            style="background-color:#F5F5F5;">

                            <tr>
                                <td align="center" style="padding:30px 15px;">

                                    <table width="600" cellpadding="0" cellspacing="0" role="presentation"
                                        style="width:100%; max-width:600px; background-color:#FFFFFF; border-radius:12px; overflow:hidden;">

                                        <!-- HEADER -->

                                        <tr>
                                            <td align="center"
                                                style="background-color:#E2001A; padding:35px 20px;">

                                                <h1 style="margin:0; color:#FFFFFF; font-size:30px;">
                                                    Malte Connect
                                                </h1>

                                                <p style="margin:10px 0 0; color:#FFFFFF; font-size:14px;">
                                                    Ensemble, au service de la solidarité.
                                                </p>

                                            </td>
                                        </tr>

                                        <!-- CONTENU -->

                                        <tr>
                                            <td style="padding:35px 30px; font-size:16px; line-height:1.7;">

                                                <h2 style="margin:0 0 25px; text-align:center; font-size:24px; color:#333333;">
                                                    Réinitialisation de votre mot de passe
                                                </h2>

                                                <p>Bonjour,</p>

                                                <p>
                                                    Nous avons reçu une demande de réinitialisation
                                                    du mot de passe associé à votre compte Malte Connect.
                                                </p>

                                                <p>
                                                    Pour retrouver l'accès à votre espace personnel
                                                    et poursuivre votre engagement solidaire,
                                                    cliquez sur le bouton ci-dessous.
                                                </p>

                                                <!-- BOUTON -->

                                                <table width="100%" cellpadding="0" cellspacing="0"
                                                    role="presentation">

                                                    <tr>
                                                        <td align="center" style="padding:25px 0;">

                                                            <a href="$lienHTML"
                                                            style="display:inline-block;
                                                                    background-color:#E2001A;
                                                                    color:#FFFFFF;
                                                                    padding:15px 25px;
                                                                    border-radius:8px;
                                                                    text-decoration:none;
                                                                    font-size:16px;
                                                                    font-weight:bold;">

                                                                Réinitialiser mon mot de passe

                                                            </a>

                                                        </td>
                                                    </tr>

                                                </table>

                                                <!-- INFORMATION DE SECURITE -->

                                                <div style="background-color:#F5F5F5;
                                                            border-left:4px solid #E2001A;
                                                            padding:15px;
                                                            margin:15px 0 25px;">

                                                    <strong>Information de sécurité</strong>

                                                    <p style="margin:8px 0 0; font-size:14px;">
                                                        Ce lien est valable pendant
                                                        <strong>30 minutes</strong>
                                                        et ne peut être utilisé qu'une seule fois.
                                                    </p>

                                                </div>

                                                <p style="font-size:14px; color:#666666;">
                                                    Si vous n'êtes pas à l'origine de cette demande,
                                                    vous pouvez ignorer ce message.
                                                    Votre mot de passe restera inchangé.
                                                </p>

                                                <p style="font-size:13px; color:#666666;">
                                                    Si le bouton ne fonctionne pas, copiez et collez
                                                    le lien suivant dans votre navigateur :
                                                </p>

                                                <p style="font-size:12px; word-break:break-all;">
                                                    <a href="$lienHTML" style="color:#B80015;">
                                                        $lienHTML
                                                    </a>
                                                </p>

                                                <hr style="border:0; border-top:1px solid #DDDDDD; margin:25px 0;">

                                                <p style="margin-bottom:0;">
                                                    Bien cordialement,<br>
                                                    <strong>L'équipe Malte Connect</strong>
                                                </p>

                                            </td>
                                        </tr>

                                        <!-- FOOTER -->

                                        <tr>
                                            <td align="center"
                                                style="background-color:#333333; padding:25px 20px;">

                                                <p style="margin:0; color:#FFFFFF; font-weight:bold;">
                                                    Malte Connect
                                                </p>

                                                <p style="color:#DDDDDD; font-size:12px;">
                                                    Ce message est envoyé automatiquement.
                                                    Merci de ne pas y répondre.
                                                </p>

                                                <p style="margin:0; color:#DDDDDD; font-size:12px;">
                                                    &copy; $annee Malte Connect
                                                </p>

                                            </td>
                                        </tr>

                                    </table>

                                </td>
                            </tr>

                        </table>

                    </body>
                    </html>

                    HTML;

                    // Version texte pour les messageries ne supportant pas le HTML
                    $mail->AltBody = "Bonjour,\n\n"
                        . "Nous avons reçu une demande de réinitialisation de votre mot de passe.\n\n"
                        . "Pour choisir un nouveau mot de passe, cliquez sur ce lien :\n"
                        . $lien . "\n\n"
                        . "Ce lien est valable pendant 30 minutes et ne peut être utilisé qu'une seule fois.\n\n"
                        . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n\n"
                        . "Bien cordialement,\n"
                        . "L'équipe Malte Connect";

                    // Envoi du mail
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
