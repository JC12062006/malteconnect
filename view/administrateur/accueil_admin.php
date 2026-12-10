<?php

if (!defined('ROOT') || ($_SESSION['user']['id_role'] ?? 0) != 3) {
    http_response_code(403);
    exit('Accès interdit.');
}

$prenom = $_SESSION['user']['prenom'];

?>

<main class="contenu">
    <section class="accueil-connecte">

        <div class="bienvenue">

            <span>ESPACE ADMINISTRATEUR</span>

            <h1>
                Bienvenue, <?= htmlspecialchars($prenom) ?> !
            </h1>

            <p>
                Administrez les utilisateurs et
                les données de Malte Connect.
            </p>

        </div>

        <h2>Mes fonctionnalités</h2>

        <div class="fonctionnalites">

            <a href="index.php?page=gestionutilisateurs"
               class="carte-fonctionnalite">

                <h3>Gestion des utilisateurs</h3>

                <p>
                    Gérez les comptes utilisateurs
                    et leurs rôles.
                </p>

                <span>Accéder &rarr;</span>

            </a>

            <a href="index.php?page=bilan_activite"
               class="carte-fonctionnalite">

                <h3>Saisir un bilan</h3>

                <p>
                    Renseignez les résultats d'une activité terminée.
                </p>

                <span>Accéder &rarr;</span>

            </a>

            <a href="index.php?page=historique_activites"
               class="carte-fonctionnalite">

                <h3>Historique des activités</h3>

                <p>
                    Consultez les activités clôturées et leurs bilans.
                </p>

                <span>Accéder &rarr;</span>

            </a>

            <a href="index.php?page=profil"
               class="carte-fonctionnalite">

                <h3>Mon profil</h3>

                <p>
                    Gérez vos informations personnelles.
                </p>

                <span>Accéder &rarr;</span>

            </a>

        </div>

    </section>
</main>