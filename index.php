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
require_once ROOT . 'includes/fonctions_mdp.php';

// Récupération de la page demandée
$page = isset($_GET['page']) && is_string($_GET['page'])
    ? strtolower($_GET['page'])
    : 'accueil';

// Jeton de sécurité pour la déconnexion
if (empty($_SESSION['csrf_deconnexion'])) {
    $_SESSION['csrf_deconnexion'] = bin2hex(random_bytes(32));
}

// ==========================
// Déconnexion
// ==========================

if ($page == 'deconnexion') {

    if (
        $_SERVER['REQUEST_METHOD'] !== 'POST' ||
        !isset($_POST['csrf']) ||
        !is_string($_POST['csrf']) ||
        !hash_equals($_SESSION['csrf_deconnexion'], $_POST['csrf'])
    ) {
        http_response_code(403);
        exit("Requête invalide.");
    }

    $_SESSION = [];
    session_destroy();

    header("Location: index.php?page=accueil");
    exit;
}

// Jeton de sécurité des formulaires
if (empty($_SESSION['csrf_formulaire'])) {
    $_SESSION['csrf_formulaire'] = bin2hex(random_bytes(32));
}

// ==========================
// Vérification de la session
// ==========================

if (!empty($_SESSION['user'])) {

// ==========================
// Vérification de la session
// ==========================

if (!empty($_SESSION['user'])) {

    $req = $bdd->prepare("
        SELECT mdp, id_role
        FROM utilisateur
        WHERE id = :id
        AND email_verifie = TRUE
    ");

    $req->execute([
        'id' => $_SESSION['user']['id']
    ]);

    $utilisateurActuel = $req->fetch(PDO::FETCH_ASSOC);

    // Vérification du compte et du mot de passe
    if (
        !$utilisateurActuel ||
        !hash_equals(
            hash('sha256', $utilisateurActuel['mdp']),
            $_SESSION['user']['empreinte_mdp'] ?? ''
        )
    ) {

        $_SESSION = [];
        session_destroy();

        header("Location: index.php?page=connexion");
        exit;
    }

    // Vérification du changement de rôle
    if (
        (int) $utilisateurActuel['id_role'] !==
        (int) $_SESSION['user']['id_role']
    ) {

        $_SESSION = [];
        session_destroy();

        header("Location: index.php?page=connexion");
        exit;
    }
}

    $req->execute([
        'id' => $_SESSION['user']['id']
    ]);

    $hashActuel = $req->fetchColumn();

    // Vérification du compte et du mot de passe
    if (
        !$hashActuel ||
        !hash_equals(
            hash('sha256', $hashActuel),
            $_SESSION['user']['empreinte_mdp'] ?? ''
        )
    ) {

        $_SESSION = [];
        session_destroy();

        header("Location: index.php?page=connexion");
        exit;
    }
}

    // ==========================
    // Protection des pages sensibles
    // ==========================

    if (in_array($page, [
        'mot_de_passe_oublie',
        'reinitialiser_mdp',
        'verificationemail',
        'renvoyerverification'
    ], true)) {

        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
    }

    // Chargement du header
    require_once("view/commun/header.php");

    switch($page) {

    // ==========================
    // Accueil
    // ==========================

    case 'accueil':

        if (empty($_SESSION['user'])) {

            require_once("view/accueil.php");

        } elseif ($_SESSION['user']['id_role'] == 1) {

            require_once("view/benevole/accueil_benevole.php");

        } elseif ($_SESSION['user']['id_role'] == 2) {

            require_once("view/responsable/accueil_responsable.php");

        } elseif ($_SESSION['user']['id_role'] == 3) {

            require_once("view/administrateur/accueil_admin.php");

        } else {

            http_response_code(403);
            exit("Rôle utilisateur inconnu.");

        }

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

    case 'verificationemail':
        require_once("view/utilisateur/verification_email.php");
        break;

    case 'renvoyerverification':
        require_once("view/utilisateur/renvoyer_verification.php");
        break;

    case 'mot_de_passe_oublie':
        require_once("view/utilisateur/mot_de_passe_oublie.php");
        break;

    case 'reinitialiser_mdp':
        require_once("view/utilisateur/reinitialiser_mdp.php");
        break;

    case 'profil':
        require_once("view/utilisateur/profil.php");
        break;

    // ==========================
    // Bénévole
    // ==========================

    case 'listeactivite':
        require_once("view/benevole/liste_activite.php");
        break;

    case 'mesinscriptions':
        require_once("view/benevole/mes_inscriptions.php");
        break;

    case 'mesdisponibilites':
        require_once("view/benevole/disponibilite.php");
        break;

    // ==========================
    // Responsable
    // ==========================

    case 'activitesresponsable':
        require_once("view/responsable/activites.php");
        break;

    case 'bilan_activite':
        require_once("view/responsable/bilan_activite.php");
        break;

    case 'historique_activites':
        require_once("view/responsable/historique_activites.php");
        break;

    case 'gestion_inscriptions':
        require_once("view/responsable/gestion_inscriptions.php");
        break;

    case 'planning':
        require_once("view/responsable/liste_activites.php");
        break;

    // ==========================
    // Administrateur
    // ==========================

    case 'gestionutilisateurs':
        require_once("view/administrateur/utilisateurs.php");
        break;

    // ==========================
    // Pages du footer
    // ==========================

    case 'petitdejeuner':
        require_once("view/commun/petitdejeuner.php");
        break;

    case 'maraudes':
        require_once("view/commun/maraudes.php");
        break;

    case 'collectes':
        require_once("view/commun/collectes.php");
        break;

    case 'contact':
        require_once("view/commun/contact.php");
        break;

    case 'aide':
        require_once("view/commun/aide.php");
        break;

    case 'mentionslegales':
        require_once("view/commun/mentionslegales.php");
        break;

    case 'confidentialite':
        require_once("view/commun/confidentialite.php");
        break;

    // ==========================
    // Page par défaut
    // ==========================

    default:
        header("Location: index.php?page=accueil");
        exit;
}

require_once("view/commun/footer.php");

ob_end_flush();
?>