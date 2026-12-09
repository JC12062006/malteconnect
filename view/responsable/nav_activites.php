<?php
// Protection : utilisateur connecté et rôle responsable (2)
if (empty($_SESSION['user']) || ($_SESSION['user']['id_role'] ?? null) != 2) {
    header('Location: index.php?page=connexion');
    exit;
}

// Détecte la page active selon la route passée dans l'URL ou la variable du routeur
$page_actuelle = $page ?? ($_GET['page'] ?? 'activites');
if (!in_array($page_actuelle, ['activites', 'bilan_activite', 'historique_activites'], true)) {
    $page_actuelle = 'activites';
}
?>

<h1 class="titre-page">Gestion des activités</h1>

<nav class="menu-activites" aria-label="Navigation gestion des activités">
    <a href="index.php?page=activitesresponsable"
       class="bouton <?= $page_actuelle === 'activites' ? '' : 'bouton-secondaire' ?>">
        Créer une activité
    </a>
    <a href="index.php?page=bilan_activite"
       class="bouton <?= $page_actuelle === 'bilan_activite' ? '' : 'bouton-secondaire' ?>">
        Saisir un bilan
    </a>
    <a href="index.php?page=historique_activites"
       class="bouton <?= $page_actuelle === 'historique_activites' ? '' : 'bouton-secondaire' ?>">
        Historique
    </a>
</nav>