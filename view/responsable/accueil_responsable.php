<?php

if (!defined('ROOT') || ($_SESSION['user']['id_role'] ?? 0) != 2) {
    http_response_code(403);
    exit('Accès interdit.');
}

$prenom = $_SESSION['user']['prenom'];

/* ==========================
   COMPTEURS DES INSCRIPTIONS
========================== */

$req_compteurs = $bdd->prepare("
    SELECT
        COALESCE(SUM(
            CASE
                WHEN i.statut = 'accepte' THEN 1
                ELSE 0
            END
        ), 0) AS confirmee,

        COALESCE(SUM(
            CASE
                WHEN i.statut = 'en_attente' THEN 1
                ELSE 0
            END
        ), 0) AS en_attente

    FROM inscription i

    INNER JOIN activite a
        ON a.id = i.id_activite

    WHERE TIMESTAMP(
        a.date_activite,
        a.heure_fin
    ) >= NOW()
");

$req_compteurs->execute();

$compteurs = $req_compteurs->fetch(PDO::FETCH_ASSOC);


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

            ORDER BY a.date_activite, a.heure_debut

            LIMIT 3
        ");

        $req->execute();

        $prochaines_activites = $req->fetchAll(PDO::FETCH_ASSOC);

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
           class="benevole-indicateur confirme">

            <strong>
                <?= (int) ($compteurs['confirmee'] ?? 0) ?>
            </strong>

            <span>
                Participations confirmées à venir
            </span>

        </a>

        <a href="index.php?page=mesinscriptions"
           class="benevole-indicateur attente">

            <strong>
                <?= (int) ($compteurs['en_attente'] ?? 0) ?>
            </strong>

            <span>
                En attente de confirmation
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
                        <?= date('d', strtotime($a['date_activite'])) ?>
                    </strong>

                    <span>
                        <?= date('m/Y', strtotime($a['date_activite'])) ?>
                    </span>

                </div>

                <div class="benevole-ligne-info">

                    <h3>
                        <?= htmlspecialchars($a['titre']) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars(substr($a['heure_debut'], 0, 5)) ?>
                        –
                        <?= htmlspecialchars(substr($a['heure_fin'], 0, 5)) ?>
                        ·
                        <?= htmlspecialchars($a['ville']) ?>
                    </p>

                </div>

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

            <a href="index.php?page=gestion_inscriptions"
               class="carte-fonctionnalite">

                <h3>Gestion des inscriptions</h3>

                <p>
                    Consultez la liste des inscrits et acceptez ou 
                    refusez leur participation aux activités.
                </p>

                <span>Accéder &rarr;</span>

            </a>

        </div>

    </section>

</main>