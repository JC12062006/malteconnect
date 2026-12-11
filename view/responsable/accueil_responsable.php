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

               <!-- ==========================
            MINI-PLANNING
            ========================== -->

        <section class="benevole-apercu">

            <!-- Compteurs -->

            <div class="benevole-indicateurs">

                <a href="index.php?page=mesinscriptions"
                class="benevole-indicateur">

                    <strong>

                        <?= (int) ($compteurs['confirmee'] ?? 0) ?>

                    </strong>

                    <span>
                        Participations confirmées à venir
                    </span>

                </a>

                <a href="index.php?page=mesinscriptions"
                class="benevole-indicateur">

                    <strong>

                        <?= (int) ($compteurs['en_attente'] ?? 0) ?>

                    </strong>

                    <span>
                        Demandes en attente
                    </span>

                </a>

            </div>

            <!-- Titre du planning -->

            <div class="benevole-section-titre">

                <h2>Prochaines activités</h2>

                <a class="benevole-lien"
                href="index.php?page=listeactivite">

                    Tout le planning &rarr;

                </a>

            </div>

            <!-- Liste des trois prochaines activités -->

            <div class="benevole-liste">

                <?php foreach ($prochaines_activites as $a) { ?>

                    <article class="benevole-ligne">

                        <div class="benevole-date">

                            <strong>

                                <?= date(
                                    'd',
                                    strtotime($a['date_activite'])
                                ) ?>

                            </strong>

                            <span>

                                <?= date(
                                    'm/Y',
                                    strtotime($a['date_activite'])
                                ) ?>

                            </span>

                        </div>

                        <div class="benevole-ligne-info">

                            <h3>

                                <?= htmlspecialchars($a['titre']) ?>

                            </h3>

                            <p>

                                <?= htmlspecialchars(
                                    substr($a['heure_debut'], 0, 5)
                                ) ?>

                                –

                                <?= htmlspecialchars(
                                    substr($a['heure_fin'], 0, 5)
                                ) ?>

                                ·

                                <?= htmlspecialchars($a['ville']) ?>

                            </p>

                        </div>

                        <a class="benevole-lien"
                        href="index.php?page=listeactivite">

                            Voir le planning &rarr;

                        </a>

                    </article>

                <?php } ?>

                <?php if (empty($prochaines_activites)) { ?>

                    <div class="benevole-vide">

                        Aucune activité à venir pour le moment.

                    </div>

                <?php } ?>

            </div>

        </section>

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