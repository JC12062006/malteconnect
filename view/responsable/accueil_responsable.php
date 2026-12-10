<?php

if (!defined('ROOT') || ($_SESSION['user']['id_role'] ?? 0) != 2) {
    http_response_code(403);
    exit('Accès interdit.');
}

$prenom = $_SESSION['user']['prenom'];

?>

<main class="contenu">

    <section class="accueil-connecte">

        <div class="bienvenue">

            <span>ESPACE RESPONSABLE</span>

            <h1>
                Bienvenue, <?= htmlspecialchars($prenom) ?> !
            </h1>

            <p>
                Organisez les activités solidaires
                et coordonnez les bénévoles.
            </p>

        </div>

        <h2>Mes fonctionnalités</h2>

        <div class="fonctionnalites">

            <a href="index.php?page=activitesresponsable"
               class="carte-fonctionnalite">

                <h3>Gestion des activités</h3>

                <p>
                    Créez, modifiez et consultez
                    les activités solidaires.
                </p>

                <span>Accéder &rarr;</span>

            </a>

            <a href="index.php?page=bilan_activite"
               class="carte-fonctionnalite">

                <h3>Saisir un bilan</h3>

                <p>
                    Renseignez les résultats
                    des activités terminées.
                </p>

                <span>Accéder &rarr;</span>

            </a>

            <a href="index.php?page=historique_activites"
               class="carte-fonctionnalite">

                <h3>Historique des activités</h3>

                <p>
                    Consultez les activités clôturées
                    et leurs bilans.
                </p>

                <span>Accéder &rarr;</span>

            </a>

            <a href="index.php?page=profil"
               class="carte-fonctionnalite">

                <h3>Mon profil</h3>

                <p>
                    Consultez et modifiez
                    vos informations personnelles.
                </p>

                <span>Accéder &rarr;</span>

            </a>

        </div>

    </section>

</main>