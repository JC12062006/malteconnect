<?php

session_start();

define('ROOT', __DIR__ . '/');

// Vérification de la méthode d'envoi
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?page=contact');
    exit;
}

// Vérification du jeton de sécurité
if (
    empty($_SESSION['csrf_formulaire']) ||
    !isset($_POST['csrf']) ||
    !is_string($_POST['csrf']) ||
    !hash_equals($_SESSION['csrf_formulaire'], $_POST['csrf'])
) {
    http_response_code(403);
    exit('Requête invalide.');
}

// Récupération sécurisée des champs
function champContact($nom) {
    return isset($_POST[$nom]) && is_string($_POST[$nom])
        ? trim($_POST[$nom])
        : '';
}

// Récupération des informations du formulaire
$prenom = champContact('prenom');
$nom = champContact('nom');
$email = champContact('email');
$telephone = champContact('telephone');
$sujet = champContact('sujet');
$message = champContact('message');

// Vérification des champs obligatoires
if (
    empty($prenom) ||
    empty($nom) ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !in_array($sujet, [
        'Benevolat',
        'Petit-dejeuner',
        'Maraudes',
        'Collectes',
        'Assistance',
        'Autre'
    ], true) ||
    empty($message)
) {
    $_SESSION['contact_erreur'] =
        'Veuillez vérifier les champs du formulaire.';

    header('Location: index.php?page=contact');
    exit;
}

try {

    // Chargement de la configuration mail commune
    require_once ROOT . 'includes/mail.php';

    // Création de l'objet PHPMailer
    $mail = creerMail();

    // Vérification du destinataire
    if (!filter_var(
        $_ENV['SMTP_TO'] ?? '',
        FILTER_VALIDATE_EMAIL
    )) {
        throw new RuntimeException(
            'Le paramètre SMTP_TO est manquant ou invalide.'
        );
    }

    // Destinataire du formulaire de contact
    $mail->addAddress($_ENV['SMTP_TO']);

    // Adresse de réponse
    $mail->addReplyTo($email, $prenom . ' ' . $nom);

    // Contenu du mail
    $mail->Subject = 'Malte Connect - ' . $sujet;

    $mail->Body =
        "Nouveau message depuis Malte Connect\n\n" .
        "Prénom : $prenom\n" .
        "Nom : $nom\n" .
        "E-mail : $email\n" .
        "Téléphone : $telephone\n" .
        "Sujet : $sujet\n\n" .
        "Message :\n$message";

    // Envoi du message
    $mail->send();

    $_SESSION['contact_succes'] =
        'Votre message a bien été envoyé.';

} catch (\Throwable $e) {

    // Enregistrement de l'erreur dans les journaux PHP
    error_log($e->getMessage());

    $_SESSION['contact_erreur'] =
        'Impossible d’envoyer le message. Veuillez réessayer.';
}

// Retour vers la page de contact
header('Location: index.php?page=contact');
exit;