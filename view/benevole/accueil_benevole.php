<?php

if (!defined('ROOT') || ($_SESSION['user']['id_role'] ?? 0) != 1) {
    http_response_code(403);
    exit('Accès interdit.');
}

$prenom = $_SESSION['user']['prenom'];

?>

<main class="contenu">
    <section class="accueil-connecte">

        <?php

        // ==========================
        // MINI-PLANNING
        // ==========================

        $req = $bdd->prepare("
            SELECT a.titre,
                a.date_activite,
                a.heure_debut,
                a.heure_fin,
                l.ville

            FROM activite a

            INNER JOIN lieu l
                ON l.id = a.id_lieu

            WHERE TIMESTAMP(
                a.date_activite,
                a.heure_debut
            ) > NOW()
            AND a.cloturee = 0

            ORDER BY a.date_activite, a.heure_debut

            LIMIT 3
        ");

        $req->execute();

        $prochaines_activites = $req->fetchAll(PDO::FETCH_ASSOC);

        // ==========================
        // COMPTEURS PERSONNALISÉS
        // ==========================

        $req = $bdd->prepare("
            SELECT i.statut, COUNT(*) AS nombre

            FROM inscription i

            INNER JOIN activite a
                ON a.id = i.id_activite

            WHERE i.id_utilisateur = :id

            AND TIMESTAMP(
                a.date_activite,
                a.heure_debut
            ) > NOW()
            AND a.cloturee = 0

            AND i.statut IN ('en_attente', 'confirmee')

            GROUP BY i.statut
        ");

        $req->execute([
            'id' => $_SESSION['user']['id']
        ]);

        $compteurs = $req->fetchAll(PDO::FETCH_KEY_PAIR);

        ?>

        <!-- Bannière de bienvenue -->

        <div class="bienvenue">

            <span>ESPACE BÉNÉVOLE</span>

            <h1>
                Bienvenue, <?= htmlspecialchars($prenom) ?> !
            </h1>

            <p>
                Retrouvez vos activités solidaires et
                organisez vos prochaines participations.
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

        <!-- ==========================
            ACCÈS RAPIDES
            ========================== -->

        <h2>Accès rapides</h2>

        <div class="fonctionnalites">

            <a href="index.php?page=listeactivite"
            class="carte-fonctionnalite">

                <h3>Les activités</h3>

                <p>
                    Consultez les prochaines activités
                    et inscrivez-vous.
                </p>

                <span>Accéder &rarr;</span>

            </a>

            <a href="index.php?page=mesinscriptions"
            class="carte-fonctionnalite">

                <h3>Mes inscriptions</h3>

                <p>
                    Consultez et suivez vos demandes
                    de participation.
                </p>

                <span>Accéder &rarr;</span>

            </a>

            <a href="index.php?page=profil"
            class="carte-fonctionnalite">

                <h3>Mon profil</h3>

                <p>
                    Consultez et modifiez vos
                    informations personnelles.
                </p>

                <span>Accéder &rarr;</span>

            </a>

        </div>

    </section>
</main>