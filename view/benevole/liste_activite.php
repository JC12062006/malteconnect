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

// Vérification du rôle en base de données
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

// Fonction de sécurisation de l'affichage
$h = function ($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
};

// Récupération des messages
$message = $_SESSION['message_activites'] ?? '';
$type_message = $_SESSION['type_activites'] ?? 'succes';

unset($_SESSION['message_activites']);
unset($_SESSION['type_activites']);

// ==========================
// INSCRIPTION À UNE ACTIVITÉ
// ==========================

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['inscrire'])) {

    $csrf = $_POST['csrf'] ?? '';

    $id_activite = filter_var(
        $_POST['id_activite'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (
        !is_string($csrf) ||
        !hash_equals($_SESSION['csrf_benevole'], $csrf) ||
        !$id_activite
    ) {

        $message = "Demande invalide.";
        $type_message = "erreur";

    } else {

        try {

            $bdd->beginTransaction();

            // Vérifier que l'activité est toujours disponible
            $req = $bdd->prepare("
                SELECT nb_place
                FROM activite
                WHERE id = :id
                AND cloturee = 0
                AND TIMESTAMP(date_activite, heure_debut) > NOW()
                FOR UPDATE
            ");

            $req->execute([
                'id' => $id_activite
            ]);

            $capacite = $req->fetchColumn();

            if ($capacite === false) {

                throw new DomainException(
                    "Cette activité est passée ou indisponible."
                );

            }

            // Compter les inscriptions confirmées
            $req = $bdd->prepare("
                SELECT COUNT(*)
                FROM inscription
                WHERE id_activite = :id
                AND statut = 'confirmee'
            ");

            $req->execute([
                'id' => $id_activite
            ]);

            $nb_confirmes = (int) $req->fetchColumn();

            if ($nb_confirmes >= (int) $capacite) {

                throw new DomainException(
                    "Cette activité est complète."
                );

            }

            // Vérifier si une inscription existe déjà
            $req = $bdd->prepare("
                SELECT statut
                FROM inscription
                WHERE id_utilisateur = :utilisateur
                AND id_activite = :activite
            ");

            $params = [
                'utilisateur' => $id_utilisateur,
                'activite' => $id_activite
            ];

            $req->execute($params);

            $statut = $req->fetchColumn();

            // Nouvelle inscription
            if ($statut === false) {

                $req = $bdd->prepare("
                    INSERT INTO inscription
                    (statut, id_utilisateur, id_activite)
                    VALUES
                    ('en_attente', :utilisateur, :activite)
                ");

            // Réinscription après une annulation
            } elseif ($statut === 'annulee') {

                $req = $bdd->prepare("
                    UPDATE inscription
                    SET statut = 'en_attente',
                        date_inscription = CURRENT_TIMESTAMP
                    WHERE id_utilisateur = :utilisateur
                    AND id_activite = :activite
                    AND statut = 'annulee'
                ");

            } else {

                throw new DomainException(
                    "Une demande existe déjà pour cette activité."
                );

            }

            $req->execute($params);

            $bdd->commit();

            $message = "Votre demande a été envoyée.
                        Elle doit être validée par un responsable.";

            $type_message = "succes";

        } catch (Exception $e) {

            if ($bdd->inTransaction()) {
                $bdd->rollBack();
            }

            if ($e instanceof DomainException) {

                $message = $e->getMessage();

            } else {

                $message = "Impossible de transmettre votre demande.";

            }

            $type_message = "erreur";

        }
    }

    $_SESSION['message_activites'] = $message;
    $_SESSION['type_activites'] = $type_message;

    header("Location: index.php?page=listeactivite");
    exit;
}

// ==========================
// RÉCUPÉRATION DES ACTIVITÉS
// ==========================

$req = $bdd->prepare("
    SELECT a.*,

           t.libelle AS categorie,

           l.ville,
           l.adresse,
           l.code_postal,

           i.statut AS mon_statut,

           (
               SELECT COUNT(*)
               FROM inscription c
               WHERE c.id_activite = a.id
               AND c.statut = 'confirmee'
           ) AS confirmes

    FROM activite a

    INNER JOIN type_activite t
        ON t.id = a.id_type_activite

    INNER JOIN lieu l
        ON l.id = a.id_lieu

    LEFT JOIN inscription i
        ON i.id_activite = a.id
        AND i.id_utilisateur = :id

    WHERE TIMESTAMP(a.date_activite, a.heure_debut) > NOW()
    AND a.cloturee = 0

    ORDER BY a.date_activite, a.heure_debut
");

$req->execute([
    'id' => $id_utilisateur
]);

$activites = $req->fetchAll(PDO::FETCH_ASSOC);

// Libellés des statuts
$statuts = [
    'en_attente' => 'En attente de validation',
    'confirmee' => 'Inscription confirmée',
    'refusee' => 'Inscription refusée',
    'annulee' => 'Inscription annulée'
];

?>

<main class="contenu benevole-page">

    <!-- En-tête de la page -->

    <div class="benevole-entete">

        <p class="benevole-sur-titre">
            ESPACE BÉNÉVOLE / PLANNING
        </p>

        <h1>Les activités solidaires</h1>

        <p>
            Choisissez une mission et envoyez votre
            demande de participation.
        </p>

        <a class="benevole-lien"
           href="index.php?page=mesinscriptions">

            Mes inscriptions &rarr;

        </a>

    </div>

    <!-- Messages -->

    <?php if ($message !== '') { ?>

        <p class="benevole-message <?= $h($type_message) ?>"
           role="status">

            <?= $h($message) ?>

        </p>

    <?php } ?>

    <!-- Planning -->

    <div class="benevole-section-titre">

        <h2>Prochaines activités</h2>

        <span>
            <?= count($activites) ?> activité(s)
        </span>

    </div>

    <div class="benevole-grille">

        <?php foreach ($activites as $a) { ?>

            <?php

            $places = max(
                0,
                (int) $a['nb_place'] - (int) $a['confirmes']
            );

            $statut = $a['mon_statut'];

            $pourcentage = $a['nb_place'] > 0
                ? min(100, max(
                    0,
                    100 * $a['confirmes'] / $a['nb_place']
                ))
                : 100;

            ?>

            <article class="benevole-carte">

                <!-- Date et catégorie -->

                <div class="benevole-carte-haut">

                    <div class="benevole-date">

                        <strong>
                            <?= date('d', strtotime($a['date_activite'])) ?>
                        </strong>

                        <span>
                            <?= date('m/Y', strtotime($a['date_activite'])) ?>
                        </span>

                    </div>

                    <span class="benevole-etiquette">

                        <?= $h($a['categorie']) ?>

                    </span>

                </div>

                <!-- Informations -->

                <h3><?= $h($a['titre']) ?></h3>

                <p class="benevole-description">

                    <?= $h($a['descriptions']) ?>

                </p>

                <dl class="benevole-details">

                    <div>

                        <dt>Horaires</dt>

                        <dd>

                            <?= $h(substr($a['heure_debut'], 0, 5)) ?>

                            –

                            <?= $h(substr($a['heure_fin'], 0, 5)) ?>

                        </dd>

                    </div>

                    <div>

                        <dt>Lieu de rendez-vous</dt>

                        <dd>

                            <?= $h($a['adresse']) ?>,

                            <?= $h($a['code_postal']) ?>

                            <?= $h($a['ville']) ?>

                        </dd>

                    </div>

                    <div>

                        <dt>Places restantes</dt>

                        <dd>

                            <?= $places ?> / <?= (int) $a['nb_place'] ?>

                        </dd>

                        <div class="benevole-jauge"
                             aria-hidden="true">

                            <span style="width: <?= (int) $pourcentage ?>%">
                            </span>

                        </div>

                    </div>

                </dl>

                <!-- Inscription -->

                <div class="benevole-carte-actions">

                    <?php if ($statut !== null && $statut !== 'annulee') { ?>

                        <span class="benevole-statut <?= $h(
                            isset($statuts[$statut]) ? $statut : 'autre'
                        ) ?>">

                            <?= $h($statuts[$statut] ?? $statut) ?>

                        </span>

                    <?php } elseif ($places === 0) { ?>

                        <span class="benevole-statut autre">
                            Activité complète
                        </span>

                    <?php } else { ?>

                        <form method="POST"
                              action="index.php?page=listeactivite">

                            <input type="hidden"
                                   name="csrf"
                                   value="<?= $h($_SESSION['csrf_benevole']) ?>">

                            <input type="hidden"
                                   name="id_activite"
                                   value="<?= (int) $a['id'] ?>">

                            <button type="submit"
                                    name="inscrire"
                                    class="bouton">

                                S'inscrire

                            </button>

                        </form>

                    <?php } ?>

                </div>

            </article>

        <?php } ?>

    </div>

    <?php if (empty($activites)) { ?>

        <div class="benevole-vide">

            <h3>Aucune activité à venir</h3>

            <p>
                De nouvelles missions seront bientôt proposées.
            </p>

        </div>

    <?php } ?>

</main>