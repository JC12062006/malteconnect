<?php

// Vérification des droits administrateur.
if (!defined('ROOT') || ($_SESSION['user']['id_role'] ?? 0) != 3) {
    http_response_code(403);
    exit('Accès interdit.');
}

$prenom = $_SESSION['user']['prenom'];

// ==========================
// STATISTIQUES UTILISATEURS
// ==========================

$req = $bdd->query("
    SELECT
        COUNT(*) AS total,
        COUNT(CASE WHEN id_role = 1 THEN 1 END) AS benevoles,
        COUNT(CASE WHEN id_role = 2 THEN 1 END) AS responsables,
        COUNT(CASE WHEN id_role = 3 THEN 1 END) AS administrateurs,
        COUNT(CASE WHEN email_verifie = FALSE THEN 1 END) AS non_verifies
    FROM utilisateur
");

$statsUtilisateurs = $req->fetch(PDO::FETCH_ASSOC);

// ==========================
// STATISTIQUES ACTIVITES
// ==========================

$req = $bdd->query("
    SELECT
        COUNT(*) AS total,
        COUNT(
            CASE WHEN date_activite >= CURDATE()
            AND cloturee = FALSE THEN 1 END
        ) AS a_venir,
        COUNT(
            CASE WHEN cloturee = TRUE THEN 1 END
        ) AS cloturees
    FROM activite
");

$statsActivites = $req->fetch(PDO::FETCH_ASSOC);

// ==========================
// STATISTIQUES INSCRIPTIONS
// ==========================

$req = $bdd->query("
    SELECT COUNT(*)
    FROM inscription
");

$nbInscriptions = $req->fetchColumn();

// ==========================
// REPARTITION DES ACTIVITES
// ==========================

$req = $bdd->query("
    SELECT t.libelle, COUNT(a.id) AS nombre
    FROM type_activite t
    LEFT JOIN activite a
        ON a.id_type_activite = t.id
    GROUP BY t.id, t.libelle
    ORDER BY nombre DESC
");

$typesActivites = $req->fetchAll(PDO::FETCH_ASSOC);

?>

<main class="contenu admin-page admin-dashboard">

    <section class="admin-entete">

        <span class="admin-sur-titre">
            ESPACE ADMINISTRATEUR
        </span>

        <h1>
            Bienvenue, <?= htmlspecialchars($prenom) ?> !
        </h1>

        <p>
            Retrouvez les chiffres clés de Malte Connect
            et supervisez le fonctionnement de la plateforme.
        </p>

    </section>

    <!-- STATISTIQUES UTILISATEURS -->

    <h2>Les utilisateurs</h2>

    <div class="dashboard-statistiques">

        <div class="dashboard-stat">
            <span>Utilisateurs</span>
            <strong>
                <?= (int) $statsUtilisateurs['total'] ?>
            </strong>
        </div>

        <div class="dashboard-stat">
            <span>Bénévoles</span>
            <strong>
                <?= (int) $statsUtilisateurs['benevoles'] ?>
            </strong>
        </div>

        <div class="dashboard-stat">
            <span>Responsables</span>
            <strong>
                <?= (int) $statsUtilisateurs['responsables'] ?>
            </strong>
        </div>

        <div class="dashboard-stat">
            <span>Administrateurs</span>
            <strong>
                <?= (int) $statsUtilisateurs['administrateurs'] ?>
            </strong>
        </div>

    </div>

    <!-- VERIFICATION DES COMPTES -->

    <?php if ($statsUtilisateurs['non_verifies'] > 0) { ?>

        <div class="dashboard-alerte">

            <p>
                <strong>
                    <?= (int) $statsUtilisateurs['non_verifies'] ?>
                    compte(s)
                </strong>
                n'ont pas encore confirmé leur adresse email.
            </p>

            <a href="index.php?page=gestionutilisateurs">
                Consulter les utilisateurs &rarr;
            </a>

        </div>

    <?php } ?>

    <!-- STATISTIQUES ACTIVITES -->

    <h2>Suivi des activités</h2>

    <div class="dashboard-statistiques dashboard-activites">

        <div class="dashboard-stat">
            <span>Total des activités</span>
            <strong>
                <?= (int) $statsActivites['total'] ?>
            </strong>
        </div>

        <div class="dashboard-stat">
            <span>Activités à venir</span>
            <strong>
                <?= (int) $statsActivites['a_venir'] ?>
            </strong>
        </div>

        <div class="dashboard-stat">
            <span>Activités clôturées</span>
            <strong>
                <?= (int) $statsActivites['cloturees'] ?>
            </strong>
        </div>

        <div class="dashboard-stat">
            <span>Total des inscriptions</span>
            <strong>
                <?= (int) $nbInscriptions ?>
            </strong>
        </div>

    </div>

    <!-- REPARTITION DES ACTIVITES -->

    <div class="dashboard-repartition">

        <h2>Répartition des activités</h2>

        <?php if (empty($typesActivites)) { ?>

            <p>Aucun type d'activité enregistré.</p>

        <?php } ?>

        <?php foreach ($typesActivites as $type) { ?>

            <?php

            $pourcentage = $statsActivites['total'] > 0
                ? ($type['nombre'] / $statsActivites['total']) * 100
                : 0;

            ?>

            <div class="dashboard-type">

                <div class="dashboard-type-entete">

                    <span>
                        <?= htmlspecialchars($type['libelle']) ?>
                    </span>

                    <strong>
                        <?= (int) $type['nombre'] ?>
                        (<?= round($pourcentage, 1) ?> %)
                    </strong>

                </div>

                <div class="dashboard-barre">

                    <div class="dashboard-progression"
                         style="width: <?= (float) $pourcentage ?>%;">
                    </div>

                </div>

            </div>

        <?php } ?>

    </div>

    <!-- ACCES RAPIDES -->

    <h2>Mes fonctionnalités</h2>

    <div class="dashboard-raccourcis">

        <a href="index.php?page=gestionutilisateurs"
           class="dashboard-raccourci">

            <h3>Gestion des utilisateurs</h3>

            <p>
                Consultez les comptes, gérez les rôles
                et supprimez les comptes éligibles.
            </p>

            <span>Accéder &rarr;</span>

        </a>

        <a href="index.php?page=profil"
           class="dashboard-raccourci">

            <h3>Mon profil</h3>

            <p>
                Consultez et modifiez vos informations
                personnelles.
            </p>

            <span>Accéder &rarr;</span>

        </a>

    </div>

</main>