<?php

use PHPMailer\PHPMailer\PHPMailer;

session_start();

// Chargement des bibliothèques Composer
require_once __DIR__ . '/vendor/autoload.php';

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

// Récupération des informations du formulaire
$prenom = trim($_POST['prenom'] ?? '');
$nom = trim($_POST['nom'] ?? '');
$email = trim($_POST['email'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$sujet = trim($_POST['sujet'] ?? '');
$message = trim($_POST['message'] ?? '');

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

    // Chargement de la configuration confidentielle
    $dotenv = Dotenv\Dotenv::createImmutable(
        dirname($_SERVER['DOCUMENT_ROOT']) . '/malteconnect-config'
    );


    $dotenv->load();

    // Vérification des paramètres SMTP
    $dotenv->required([
        'SMTP_HOST',
        'SMTP_PORT',
        'SMTP_USERNAME',
        'SMTP_PASSWORD',
        'SMTP_FROM',
        'SMTP_FROM_NAME',
        'SMTP_TO'
    ])->notEmpty();

    // Configuration de PHPMailer
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = $_ENV['SMTP_HOST'];
    $mail->SMTPAuth = true;
    $mail->Username = $_ENV['SMTP_USERNAME'];
    $mail->Password = $_ENV['SMTP_PASSWORD'];
    $mail->Port = (int) $_ENV['SMTP_PORT'];

    $mail->SMTPSecure = $mail->Port === 465
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;

    $mail->CharSet = 'UTF-8';

    // Expéditeur et destinataire
    $mail->setFrom(
        $_ENV['SMTP_FROM'],
        $_ENV['SMTP_FROM_NAME']
    );

    $mail->addAddress($_ENV['SMTP_TO']);

    $mail->addReplyTo($email, $prenom . ' ' . $nom);

    // Contenu du mail
    $mail->isHTML(false);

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