<?php
ob_start();
session_start();
// Ces lignes permettent d'afficher les erreurs PHP
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Chemin vers la racine du projet
define('ROOT', __DIR__ . '/');

require_once ROOT . 'bdd/bdd.php';

require_once("view/commun/header.php");

// Récupération de la page demandée
$page = isset($_GET['page']) && is_string($_GET['page'])
    ? strtolower($_GET['page'])
    : 'accueil';

switch($page) {

    // ==========================
    // Accueil
    // ==========================

    case 'accueil':
        require_once("view/accueil.php");
        break;

    // ==========================
    // Utilisateur
    // ==========================

    case 'connexion':
        require_once("view/utilisateur/connexion.php");
        break;

    case 'inscription':
        require_once("view/utilisateur/inscription.php");
        break;

    case 'profil':
        require_once("view/utilisateur/profil.php");
        break;

    // ==========================
    // Bénévole
    // ==========================

    case 'activitesbenevole':
        require_once("view/benevole/activites.php");
        break;

    // ==========================
    // Responsable
    // ==========================

    case 'activitesresponsable':
        require_once("view/responsable/activites.php");
        break;

    // ==========================
    // Page par défaut
    // ==========================

    default:
        require_once("view/accueil.php");
        break;
}

require_once("view/commun/footer.php");
ob_end_flush();

?>