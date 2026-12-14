<?php

require_once ROOT . 'includes/mail.php';

function envoyerVerificationEmail($bdd, $id, $email, $prenom) {

    // Génération du jeton sécurisé
    $jeton = bin2hex(random_bytes(32));
    $jetonHash = hash('sha256', $jeton);

    // Enregistrement du jeton dans la base de données
    $req = $bdd->prepare("
        UPDATE utilisateur
        SET verification_token_hash = :jeton,
            verification_expire = DATE_ADD(NOW(), INTERVAL 24 HOUR),
            verification_demande = NOW()
        WHERE id = :id
        AND email = :email
        AND email_verifie = FALSE
        AND (
            verification_demande IS NULL
            OR verification_demande <= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        )
    ");

    $req->execute([
        'jeton' => $jetonHash,
        'id' => $id,
        'email' => $email
    ]);

    // Limitation des demandes répétées
    if ($req->rowCount() !== 1) {
        return false;
    }

    try {

        $mail = creerMail();

        // Création du lien de confirmation
        $url = rtrim($_ENV['APP_URL'] ?? '', '/');
        $parties = parse_url($url);

        if (
            !filter_var($url, FILTER_VALIDATE_URL) ||
            !$parties ||
            isset($parties['query']) ||
            isset($parties['fragment']) ||
            isset($parties['user']) ||
            isset($parties['pass']) ||
            !isset($parties['scheme'], $parties['host']) ||
            (
                $parties['scheme'] !== 'https' &&
                !(
                    $parties['scheme'] === 'http' &&
                    in_array($parties['host'], ['localhost', '127.0.0.1'], true)
                )
            )
        ) {
            throw new RuntimeException('APP_URL invalide.');
        }

        $lien = $url . '/index.php?page=verificationemail&jeton=' . $jeton;

        $lienHTML = htmlspecialchars($lien, ENT_QUOTES, 'UTF-8');
        $prenomHTML = htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8');
        $annee = date('Y');

        // Configuration du mail
        $mail->addAddress($email);
        $mail->isHTML(true);

        $mail->Subject = 'Malte Connect - Confirmez votre adresse email';

        // Contenu HTML du mail
        $mail->Body = <<<HTML

        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
        </head>

        <body style="margin:0; padding:0; background:#F5F5F5; font-family:Arial,sans-serif;">

            <table width="100%" cellpadding="0" cellspacing="0"
                   role="presentation" style="background:#F5F5F5;">

                <tr>
                    <td align="center" style="padding:30px 15px;">

                        <table width="600" cellpadding="0" cellspacing="0"
                               role="presentation"
                               style="width:100%; max-width:600px; background:#FFFFFF;">

                            <tr>
                                <td align="center"
                                    style="background:#E2001A; padding:35px 20px; color:#FFFFFF;">

                                    <h1 style="margin:0;">Malte Connect</h1>

                                    <p>
                                        Ensemble, au service de la solidarité.
                                    </p>

                                </td>
                            </tr>

                            <tr>
                                <td style="padding:35px 30px; color:#333333; line-height:1.7;">

                                    <h2 style="text-align:center;">
                                        Bienvenue sur Malte Connect !
                                    </h2>

                                    <p>Bonjour $prenomHTML,</p>

                                    <p>
                                        Nous vous remercions de votre inscription
                                        et de votre volonté de vous engager
                                        dans nos actions solidaires.
                                    </p>

                                    <p>
                                        Afin de finaliser la création de votre compte,
                                        veuillez confirmer votre adresse email.
                                    </p>

                                    <table width="100%" role="presentation">
                                        <tr>
                                            <td align="center" style="padding:25px 0;">

                                                <a href="$lienHTML"
                                                   style="display:inline-block;
                                                          background:#E2001A;
                                                          color:#FFFFFF;
                                                          padding:15px 25px;
                                                          border-radius:8px;
                                                          text-decoration:none;
                                                          font-weight:bold;">

                                                    Confirmer mon adresse email

                                                </a>

                                            </td>
                                        </tr>
                                    </table>

                                    <div style="background:#F5F5F5;
                                                border-left:4px solid #E2001A;
                                                padding:15px;">

                                        <strong>Information de sécurité</strong>

                                        <p style="margin-bottom:0;">
                                            Ce lien est valable pendant 24 heures
                                            et ne peut être utilisé qu'une seule fois.
                                        </p>

                                    </div>

                                    <p style="font-size:14px; color:#666666;">
                                        Si vous n'êtes pas à l'origine de cette inscription,
                                        vous pouvez ignorer ce message.
                                    </p>

                                    <p style="font-size:13px;">
                                        Si le bouton ne fonctionne pas, utilisez ce lien :
                                    </p>

                                    <p style="font-size:12px; word-break:break-all;">
                                        <a href="$lienHTML" style="color:#B80015;">
                                            $lienHTML
                                        </a>
                                    </p>

                                    <hr style="border:0; border-top:1px solid #DDDDDD;">

                                    <p>
                                        Au plaisir de vous retrouver lors
                                        de nos prochaines actions solidaires.
                                    </p>

                                    <p>
                                        Bien cordialement,<br>
                                        <strong>L'équipe Malte Connect</strong>
                                    </p>

                                </td>
                            </tr>

                            <tr>
                                <td align="center"
                                    style="background:#333333; color:#FFFFFF; padding:25px;">

                                    <strong>Malte Connect</strong>

                                    <p style="font-size:12px;">
                                        Ce message est envoyé automatiquement.
                                        Merci de ne pas y répondre.
                                    </p>

                                    <p style="font-size:12px;">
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

        // Version texte du mail
        $mail->AltBody = "Bonjour $prenom,\n\n"
            . "Bienvenue sur Malte Connect !\n\n"
            . "Confirmez votre adresse email :\n"
            . $lien . "\n\n"
            . "Ce lien est valable pendant 24 heures.\n\n"
            . "Si vous n'êtes pas à l'origine de cette inscription, ignorez ce message.\n\n"
            . "L'équipe Malte Connect";

        $mail->send();

        return true;

    } catch (Throwable $e) {

        // Suppression du jeton en cas d'échec
        $req = $bdd->prepare("
            UPDATE utilisateur
            SET verification_token_hash = NULL,
                verification_expire = NULL
            WHERE id = :id
            AND verification_token_hash = :jeton
        ");

        $req->execute([
            'id' => $id,
            'jeton' => $jetonHash
        ]);

        error_log("Malte Connect : échec de l'envoi du mail de confirmation.");

        return false;
    }
}