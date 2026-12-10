<?php
// Protection : responsable ou administrateur
if (empty($_SESSION['user']) || !in_array((int) $_SESSION['user']['id_role'], [2, 3], true)) {
    header('Location: index.php?page=connexion');
    exit;
}

// Détecte la page active selon la route passée dans l'URL ou la variable du routeur
$page_actuelle = $page ?? ($_GET['page'] ?? 'activites');
if (!in_array($page_actuelle, ['activitesresponsable', 'bilan_activite', 'historique_activites'], true)) {
    $page_actuelle = 'activitesresponsable';
}
?>

<h1 class="titre-page">Gestion des activités</h1>

<nav class="menu-activites" aria-label="Navigation gestion des activités">
    <?php if ($_SESSION['user']['id_role'] == 2) { ?>
    <a href="index.php?page=activitesresponsable"
       class="bouton <?= $page_actuelle === 'activitesresponsable' ? '' : 'bouton-secondaire' ?>">
        Créer une activité
    </a>
    <?php } ?>
    <a href="index.php?page=bilan_activite"
       class="bouton <?= $page_actuelle === 'bilan_activite' ? '' : 'bouton-secondaire' ?>">
        Saisir un bilan
    </a>
    <a href="index.php?page=historique_activites"
       class="bouton <?= $page_actuelle === 'historique_activites' ? '' : 'bouton-secondaire' ?>">
        Historique
    </a>
</nav>