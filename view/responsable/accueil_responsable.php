<?php

if (!defined('ROOT') || ($_SESSION['user']['id_role'] ?? 0) != 2) {
    http_response_code(403);
    exit('Accès interdit.');
}

require_once ROOT . 'includes/participation_responsable.php';

$prenom = $_SESSION['user']['prenom'];

/* ==========================
   COMPTEURS DES INSCRIPTIONS
========================== */

$req_compteurs = $bdd->prepare("
    SELECT
        COALESCE(SUM(
            CASE WHEN i.statut = 'confirmee' THEN 1 ELSE 0 END
        ), 0) AS confirmee,

        COALESCE(SUM(
            CASE WHEN i.statut = 'en_attente' THEN 1 ELSE 0 END
        ), 0) AS en_attente

    FROM inscription i
    INNER JOIN activite a ON a.id = i.id_activite

    WHERE TIMESTAMP(a.date_activite, a.heure_debut) > NOW()
    AND a.cloturee = 0
");

$req_compteurs->execute();
$compteurs = $req_compteurs->fetch(PDO::FETCH_ASSOC);


/* ==========================
   TROIS PROCHAINES ACTIVITÉS
========================== */

$req = $bdd->prepare("
    SELECT
        a.id, (SELECT i.statut FROM inscription i WHERE i.id_activite=a.id AND i.id_utilisateur=?) AS mon_statut, GREATEST(0,a.nb_place-(SELECT COUNT(*) FROM inscription i WHERE i.id_activite=a.id AND i.statut='confirmee')) AS places_restantes,
        a.titre,
        a.date_activite,
        a.heure_debut,
        a.heure_fin,
        l.ville

    FROM activite a

    INNER JOIN lieu l ON l.id = a.id_lieu

    WHERE TIMESTAMP(a.date_activite, a.heure_debut) > NOW()
    AND a.cloturee = 0

    ORDER BY a.date_activite, a.heure_debut

    LIMIT 3
");

$req->execute([$idResponsable]);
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
<?php if ($messageParticipation) { ?><p role="status"><?= htmlspecialchars($messageParticipation) ?></p><?php } ?>

    <!-- Compteurs -->

    <div class="benevole-indicateurs">

        <a href="index.php?page=gestion_inscriptions&amp;statut=confirmee"
           class="benevole-indicateur confirme">

            <strong>
                <?= (int) ($compteurs['confirmee'] ?? 0) ?>
            </strong>

            <span>
                Participations confirmées à venir
            </span>

        </a>

        <a href="index.php?page=gestion_inscriptions&amp;statut=en_attente"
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
    <div class="benevole-section-titre"><h2>Activités à venir</h2>

        <a class="benevole-lien"
   href="index.php?page=planning">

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

<div class="participation-responsable">
    <small><?= (int) $a['places_restantes'] ?> place(s) restante(s)</small>
    <form method="post">
        <input type="hidden" name="csrf_participation" value="<?= htmlspecialchars($_SESSION['csrf_participation'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="activite_id" value="<?= (int) $a['id'] ?>">
        <?php if ($a['mon_statut'] === 'confirmee') { ?>
            <span class="participation-confirmee">Participation confirmée</span>
            <button class="participation-annuler" name="participation" value="annuler">Annuler ma participation</button>
        <?php } else { ?>
            <button name="participation" value="inscrire" <?= (int) $a['places_restantes'] === 0 ? 'disabled' : '' ?>><?= (int) $a['places_restantes'] === 0 ? 'Complet' : "S’inscrire" ?></button>
            <?php if ($a['mon_statut'] === 'en_attente') { ?><button class="participation-annuler" name="participation" value="annuler">Annuler ma demande</button><?php } ?>
        <?php } ?>
    </form>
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