<?php

use PHPMailer\PHPMailer\PHPMailer;

// Configuration commune pour l'envoi des emails
function creerMail() {

    require_once ROOT . 'vendor/autoload.php';

    // Chargement du fichier .env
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
        'SMTP_FROM_NAME'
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
    $mail->Timeout = 10;

    $mail->setFrom(
        $_ENV['SMTP_FROM'],
        $_ENV['SMTP_FROM_NAME']
    );

    $mail->isHTML(false);

    return $mail;
}