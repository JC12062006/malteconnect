<?php

// Vérification de l'accès depuis le routeur
if (!defined('ROOT')) {
    http_response_code(403);
    exit("Accès interdit.");
}

// Vérification de la connexion
if (empty($_SESSION['user'])) {
    header("Location: index.php?page=connexion");
    exit;
}

$id_utilisateur = (int) $_SESSION['user']['id'];

// Vérification du rôle
$req = $bdd->prepare("
    SELECT id_role
    FROM utilisateur
    WHERE id = :id
");

$req->execute([
    'id' => $id_utilisateur
]);

if ((int) $req->fetchColumn() !== 1) {
    header("Location: index.php?page=accueil");
    exit;
}

// Protection des formulaires
if (empty($_SESSION['csrf_benevole'])) {
    $_SESSION['csrf_benevole'] = bin2hex(random_bytes(32));
}

$h = function ($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
};

// Messages
$message = $_SESSION['message_inscriptions'] ?? '';
$type_message = $_SESSION['type_inscriptions'] ?? 'succes';

unset($_SESSION['message_inscriptions']);
unset($_SESSION['type_inscriptions']);

// ==========================
// ANNULATION D'UNE INSCRIPTION
// ==========================

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['annuler'])) {

    $csrf = $_POST['csrf'] ?? '';

    $id_inscription = filter_var(
        $_POST['id_inscription'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (
        !is_string($csrf) ||
        !hash_equals($_SESSION['csrf_benevole'], $csrf) ||
        !$id_inscription
    ) {

        $message = "Demande invalide.";
        $type_message = "erreur";

    } else {

        try {

            $req = $bdd->prepare("
                UPDATE inscription i

                INNER JOIN activite a
                    ON a.id = i.id_activite

                SET i.statut = 'annulee'

                WHERE i.id = :id
                AND i.id_utilisateur = :utilisateur

                AND i.statut IN ('en_attente', 'confirmee')
                AND a.cloturee = 0

                AND TIMESTAMP(
                    a.date_activite,
                    a.heure_debut
                ) > NOW()
            ");

            $req->execute([
                'id' => $id_inscription,
                'utilisateur' => $id_utilisateur
            ]);

            if ($req->rowCount() === 1) {

                $message = "Votre inscription a été annulée.";
                $type_message = "succes";

            } else {

                $message = "Cette inscription ne peut pas être annulée.";
                $type_message = "erreur";

            }

        } catch (PDOException $e) {

            $message = "Impossible d'annuler cette inscription.";
            $type_message = "erreur";

        }
    }

    $_SESSION['message_inscriptions'] = $message;
    $_SESSION['type_inscriptions'] = $type_message;

    header("Location: index.php?page=mesinscriptions");
    exit;
}

// ==========================
// RÉCUPÉRATION DES INSCRIPTIONS
// ==========================

$req = $bdd->prepare("
    SELECT i.id,
           i.statut,

           a.titre,
           a.date_activite,
           a.heure_debut,
           a.heure_fin,

           l.ville,
           l.adresse,
           l.code_postal,

           t.libelle AS categorie,

           TIMESTAMP(
               a.date_activite,
               a.heure_debut
           ) > NOW() AND a.cloturee = 0 AS a_venir

    FROM inscription i

    INNER JOIN activite a
        ON a.id = i.id_activite

    INNER JOIN lieu l
        ON l.id = a.id_lieu

    INNER JOIN type_activite t
        ON t.id = a.id_type_activite

    WHERE i.id_utilisateur = :id

    ORDER BY a_venir DESC,

        CASE WHEN a_venir = 1
            THEN TIMESTAMP(a.date_activite, a.heure_debut)
        END ASC,

        CASE WHEN a_venir = 0
            THEN TIMESTAMP(a.date_activite, a.heure_debut)
        END DESC
");

$req->execute([
    'id' => $id_utilisateur
]);

$inscriptions = $req->fetchAll(PDO::FETCH_ASSOC);

// ==========================
// COMPTEURS
// ==========================

$nb_confirmees = 0;
$nb_attente = 0;

foreach ($inscriptions as $inscription) {

    if ((int) $inscription['a_venir'] === 1) {

        if ($inscription['statut'] === 'confirmee') {

            $nb_confirmees++;

        }

        if ($inscription['statut'] === 'en_attente') {

            $nb_attente++;

        }
    }
}

// Libellés des statuts
$statuts = [
    'en_attente' => 'En attente de validation',
    'confirmee' => 'Confirmée',
    'refusee' => 'Refusée',
    'annulee' => 'Annulée'
];

?>

<main class="contenu benevole-page page-inscriptions">

    <!-- En-tête -->

    <div class="benevole-entete">

        <p class="benevole-sur-titre">
            ESPACE BÉNÉVOLE / PARTICIPATIONS
        </p>

        <h1>Mes inscriptions</h1>

        <p>
            Retrouvez vos demandes et leur statut,
            ainsi que vos anciennes inscriptions.
        </p>

        <a class="benevole-lien"
           href="index.php?page=listeactivite">

            Découvrir les activités &rarr;

        </a>

    </div>

    <!-- Messages -->

    <?php if ($message !== '') { ?>

        <p class="benevole-message <?= $h($type_message) ?>"
           role="status">

            <?= $h($message) ?>

        </p>

    <?php } ?>

    <!-- Résumé des inscriptions -->

    <div class="inscriptions-resume">

        <div>

            <strong><?= count($inscriptions) ?></strong>

            <span>Demandes au total</span>

        </div>

        <div>

            <strong><?= $nb_confirmees ?></strong>

            <span>Confirmées à venir</span>

        </div>

        <div>

            <strong><?= $nb_attente ?></strong>

            <span>En attente à venir</span>

        </div>

    </div>

    <!-- Affichage des inscriptions à venir et historiques -->

    <?php foreach ([1 => 'À venir', 0 => 'Historique'] as $avenir => $titre) { ?>

        <div class="benevole-section-titre">

            <h2><?= $h($titre) ?></h2>

        </div>

        <div class="benevole-liste">

            <?php

            $nombre = 0;

            foreach ($inscriptions as $i) {

                if ((int) $i['a_venir'] !== $avenir) {
                    continue;
                }

                $nombre++;

            ?>

                <article class="benevole-ligne">

                    <!-- Date -->

                    <div class="benevole-date">

                        <strong>

                            <?= date('d', strtotime($i['date_activite'])) ?>

                        </strong>

                        <span>

                            <?= date('m/Y', strtotime($i['date_activite'])) ?>

                        </span>

                    </div>

                    <!-- Informations -->

                    <div class="benevole-ligne-info">

                        <span class="benevole-sur-titre">

                            <?= $h($i['categorie']) ?>

                        </span>

                        <h3><?= $h($i['titre']) ?></h3>

                        <p>

                            <?= $h(substr($i['heure_debut'], 0, 5)) ?>

                            –

                            <?= $h(substr($i['heure_fin'], 0, 5)) ?>

                            ·

                            <?= $h($i['ville']) ?>

                        </p>

                        <p>

                            <?= $h($i['adresse']) ?>,

                            <?= $h($i['code_postal']) ?>

                        </p>

                    </div>

                    <!-- Statut et actions -->

                    <div class="benevole-ligne-actions">

                        <span class="benevole-statut <?= $h(
                            isset($statuts[$i['statut']])
                                ? $i['statut']
                                : 'autre'
                        ) ?>">

                            <?= $h(
                                $statuts[$i['statut']] ?? $i['statut']
                            ) ?>

                        </span>

                        <?php if (
                            $avenir &&
                            in_array(
                                $i['statut'],
                                ['en_attente', 'confirmee'],
                                true
                            )
                        ) { ?>

                            <form method="POST"
                                  action="index.php?page=mesinscriptions"
                                  onsubmit="return confirm('Annuler cette inscription ?');">

                                <input type="hidden"
                                       name="csrf"
                                       value="<?= $h($_SESSION['csrf_benevole']) ?>">

                                <input type="hidden"
                                       name="id_inscription"
                                       value="<?= (int) $i['id'] ?>">

                                <button type="submit"
                                        name="annuler"
                                        class="bouton bouton-secondaire">

                                    Annuler

                                </button>

                            </form>

                        <?php } ?>

                    </div>

                </article>

            <?php } ?>

            <?php if ($nombre === 0) { ?>

                <div class="benevole-vide">

                    Aucune inscription dans cette rubrique.

                </div>

            <?php } ?>

        </div>

    <?php } ?>

</main>