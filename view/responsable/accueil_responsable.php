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

            <a href="index.php?page=gestioninscriptions"
               class="carte-fonctionnalite">

                <h3>Gestion des inscriptions</h3>

                <p>
                    Consultez et validez les demandes
                    de participation.
                </p>

                <span>Accéder &rarr;</span>

            </a>


            <a href="index.php?page=statistiques"
               class="carte-fonctionnalite">

                <h3>Statistiques</h3>

                <p>
                    Consultez les résultats
                    des actions solidaires.
                </p>

                <span>Accéder &rarr;</span>

            </a>

        </div>

    </section>
</main>