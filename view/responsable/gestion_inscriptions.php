
<?php

// Vérification de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérification du rôle responsable
if (!isset($_SESSION['user']) || $_SESSION['user']['id_role'] != 2) {
    http_response_code(403);
    exit("Accès interdit.");
}

// Création du jeton CSRF
if (empty($_SESSION['csrf_inscriptions'])) {
    $_SESSION['csrf_inscriptions'] = bin2hex(random_bytes(32));
}

// =========================================
// TRAITEMENT ACCEPTER / REFUSER
// =========================================

if (isset($_POST['modifier_statut'])) {

    if (
        !isset($_POST['csrf']) ||
        !hash_equals($_SESSION['csrf_inscriptions'], $_POST['csrf'])
    ) {
        exit("Erreur de sécurité.");
    }

    $id_inscription = filter_var(
        $_POST['id_inscription'] ?? null,
        FILTER_VALIDATE_INT
    );

    $nouveau_statut = $_POST['statut'] ?? '';

    if (
        !$id_inscription ||
        !in_array($nouveau_statut, ['accepte', 'refuse'], true)
    ) {
        $_SESSION['message_inscriptions'] = "Demande invalide.";
    } else {

        // Récupération de l'inscription et de son activité
        $req = $bdd->prepare("
            SELECT 
                i.id,
                i.statut,
                a.id AS id_activite,
                a.nb_place,
                a.cloturee,
                a.date_activite,
                a.heure_fin
            FROM inscription i
            JOIN activite a ON a.id = i.id_activite
            WHERE i.id = :id
        ");

        $req->execute(['id' => $id_inscription]);
        $inscription = $req->fetch(PDO::FETCH_ASSOC);

        if (!$inscription) {

            $_SESSION['message_inscriptions'] = "Inscription introuvable.";

        } else {

            $autorisation = true;

            // Vérification avant acceptation
            if ($nouveau_statut === 'accepte') {

                if ($inscription['cloturee']) {

                    $autorisation = false;
                    $_SESSION['message_inscriptions'] =
                        "Cette activité est clôturée.";

                } elseif (
                    strtotime($inscription['date_activite'] . ' ' . $inscription['heure_fin']) < time()
                ) {

                    $autorisation = false;
                    $_SESSION['message_inscriptions'] =
                        "Cette activité est déjà terminée.";

                } else {

                    // Nombre de bénévoles déjà acceptés
                    $req = $bdd->prepare("
                        SELECT COUNT(*)
                        FROM inscription
                        WHERE id_activite = :id_activite
                        AND statut = 'accepte'
                    ");

                    $req->execute([
                        'id_activite' => $inscription['id_activite']
                    ]);

                    $nb_acceptes = (int) $req->fetchColumn();

                    // Vérification des places disponibles
                    if (
                        $inscription['statut'] !== 'accepte' &&
                        $nb_acceptes >= (int) $inscription['nb_place']
                    ) {

                        $autorisation = false;
                        $_SESSION['message_inscriptions'] =
                            "Il n'y a plus de places disponibles.";

                    }
                }
            }

            // Mise à jour du statut
            if ($autorisation) {

                $req = $bdd->prepare("
                    UPDATE inscription
                    SET statut = :statut
                    WHERE id = :id
                ");

                $req->execute([
                    'statut' => $nouveau_statut,
                    'id' => $id_inscription
                ]);

                $_SESSION['message_inscriptions'] =
                    $nouveau_statut === 'accepte'
                    ? "Inscription acceptée avec succès."
                    : "Inscription refusée avec succès.";
            }
        }
    }

    // Actualisation de la page
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}


// =========================================
// FILTRES
// =========================================

// Filtre par statut
$filtre = $_GET['statut'] ?? 'tous';

$statuts_autorises = [
    'tous',
    'en_attente',
    'accepte',
    'refuse'
];

if (!in_array($filtre, $statuts_autorises, true)) {
    $filtre = 'tous';
}

// Filtre par activité
$filtre_activite = $_GET['activite'] ?? 'tous';

if (
    $filtre_activite !== 'tous' &&
    (!ctype_digit((string)$filtre_activite) || (int)$filtre_activite <= 0)
) {
    $filtre_activite = 'tous';
}

// Recherche par nom ou prénom
$recherche = trim($_GET['recherche'] ?? '');
$recherche = mb_substr($recherche, 0, 100);

// Récupération des activités pour le menu déroulant
$req = $bdd->query("
    SELECT id, titre
    FROM activite
    ORDER BY date_activite DESC
");

$liste_activites = $req->fetchAll(PDO::FETCH_ASSOC);


// =========================================
// RECUPERATION DES INSCRIPTIONS
// =========================================

$sql = "
    SELECT
        i.id AS id_inscription,
        i.statut,
        i.date_inscription,

        u.nom,
        u.prenom,
        u.email,
        u.tel,

        a.id AS id_activite,
        a.titre AS titre_activite,
        a.date_activite,
        a.heure_debut,
        a.heure_fin,
        a.nb_place

    FROM inscription i

    JOIN utilisateur u
        ON u.id = i.id_utilisateur

    JOIN activite a
        ON a.id = i.id_activite

    WHERE 1=1
";

$params = [];

// Filtre par statut
if ($filtre !== 'tous') {
    $sql .= " AND i.statut = :statut";
    $params['statut'] = $filtre;
}

// Filtre par activité
if ($filtre_activite !== 'tous') {
    $sql .= " AND a.id = :id_activite";
    $params['id_activite'] = (int)$filtre_activite;
}

// Recherche par nom ou prénom
if ($recherche !== '') {
    $sql .= "
        AND (
            u.nom LIKE :recherche_nom
            OR u.prenom LIKE :recherche_prenom
        )
    ";

    $params['recherche_nom'] = '%' . $recherche . '%';
    $params['recherche_prenom'] = '%' . $recherche . '%';
}

// Classement des inscriptions
$sql .= "
    ORDER BY
        CASE i.statut
            WHEN 'en_attente' THEN 1
            WHEN 'accepte' THEN 2
            WHEN 'refuse' THEN 3
            ELSE 4
        END,
        i.date_inscription DESC
";

$req = $bdd->prepare($sql);
$req->execute($params);

$inscriptions = $req->fetchAll(PDO::FETCH_ASSOC);


// =========================================
// RECUPERATION DES INSCRIPTIONS
// =========================================

$sql = "
    SELECT
        i.id AS id_inscription,
        i.statut,
        i.date_inscription,

        u.nom,
        u.prenom,
        u.email,
        u.tel,

        a.titre AS titre_activite,
        a.date_activite,
        a.heure_debut,
        a.heure_fin,
        a.nb_place

    FROM inscription i

    JOIN utilisateur u
        ON u.id = i.id_utilisateur

    JOIN activite a
        ON a.id = i.id_activite
";

if ($filtre !== 'tous') {
    $sql .= " WHERE i.statut = :statut";
}

$sql .= "
    ORDER BY
        CASE i.statut
            WHEN 'en_attente' THEN 1
            WHEN 'accepte' THEN 2
            WHEN 'refuse' THEN 3
            ELSE 4
        END,
        i.date_inscription DESC
";

$req = $bdd->prepare($sql);

if ($filtre !== 'tous') {
    $req->execute(['statut' => $filtre]);
} else {
    $req->execute();
}

$inscriptions = $req->fetchAll(PDO::FETCH_ASSOC);

// =========================================
// COMPTE DES INSCRIPTIONS
// =========================================

$req = $bdd->query("
    SELECT
        COUNT(*) AS total,
        SUM(statut = 'en_attente') AS attente,
        SUM(statut = 'accepte') AS accepte,
        SUM(statut = 'refuse') AS refuse
    FROM inscription
");

$compteurs = $req->fetch(PDO::FETCH_ASSOC);

?>

<section class="gestion-inscriptions">

    <div class="gestion-entete">

        <h2>Gestion des inscriptions</h2>

        <p>
            Consultez les demandes des bénévoles et gérez leur participation aux activités.
        </p>

    </div>

    <?php if (!empty($_SESSION['message_inscriptions'])) { ?>

        <div class="message-inscriptions">
            <?= htmlspecialchars($_SESSION['message_inscriptions']) ?>
        </div>

        <?php unset($_SESSION['message_inscriptions']); ?>

    <?php } ?>

    <!-- COMPTEURS -->

    <div class="inscriptions-compteurs">

        <div class="compteur">
            <span>Total</span>
            <strong><?= (int)$compteurs['total'] ?></strong>
        </div>

        <div class="compteur attente">
            <span>En attente</span>
            <strong><?= (int)$compteurs['attente'] ?></strong>
        </div>

        <div class="compteur accepte">
            <span>Acceptées</span>
            <strong><?= (int)$compteurs['accepte'] ?></strong>
        </div>

        <div class="compteur refuse">
            <span>Refusées</span>
            <strong><?= (int)$compteurs['refuse'] ?></strong>
        </div>

    </div>

   
<!-- FILTRES -->

<form method="GET"
      action="index.php"
      class="filtre-inscriptions">

    <input type="hidden"
           name="page"
           value="gestion_inscriptions">

    <div class="filtre-champ">

        <label for="statut">Statut</label>

        <select name="statut" id="statut">

            <option value="tous" <?= $filtre === 'tous' ? 'selected' : '' ?>>
                Tous les statuts
            </option>

            <option value="en_attente" <?= $filtre === 'en_attente' ? 'selected' : '' ?>>
                En attente
            </option>

            <option value="accepte" <?= $filtre === 'accepte' ? 'selected' : '' ?>>
                Acceptées
            </option>

            <option value="refuse" <?= $filtre === 'refuse' ? 'selected' : '' ?>>
                Refusées
            </option>

        </select>

    </div>

    <div class="filtre-champ">

        <label for="activite">Activité</label>

        <select name="activite" id="activite">

            <option value="tous">Toutes les activités</option>

            <?php foreach ($liste_activites as $activite) { ?>

                <option
                    value="<?= (int)$activite['id'] ?>"
                    <?= (string)$filtre_activite === (string)$activite['id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($activite['titre']) ?>
                </option>

            <?php } ?>

        </select>

    </div>

    <div class="filtre-champ recherche-champ">

        <label for="recherche">Bénévole</label>

        <input
            type="text"
            name="recherche"
            id="recherche"
            placeholder="Nom ou prénom..."
            value="<?= htmlspecialchars($recherche) ?>"
        >

    </div>

    <button type="submit" class="btn-filtrer">
        Filtrer
    </button>

    <a href="index.php?page=gestion_inscriptions"
       class="btn-reinitialiser">
        Réinitialiser
    </a>

</form>


    <!-- TABLEAU -->

    <?php if (empty($inscriptions)) { ?>

        <div class="inscriptions-vides">
            Aucune inscription à afficher.
        </div>

    <?php } else { ?>

        <div class="tableau-inscriptions">

            <table>

                <thead>
                    <tr>
                        <th>Bénévole</th>
                        <th>Activité</th>
                        <th>Date d'inscription</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($inscriptions as $ins) { ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($ins['prenom'] . ' ' . $ins['nom']) ?>
                                </strong>

                                <small>
                                    <?= htmlspecialchars($ins['email']) ?>
                                </small>

                                <small>
                                    <?= htmlspecialchars($ins['tel']) ?>
                                </small>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($ins['titre_activite']) ?>
                                </strong>

                                <small>
                                    <?= date('d/m/Y', strtotime($ins['date_activite'])) ?>
                                </small>

                                <small>
                                    <?= substr($ins['heure_debut'], 0, 5) ?>
                                    -
                                    <?= substr($ins['heure_fin'], 0, 5) ?>
                                </small>
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($ins['date_inscription'])) ?>
                            </td>

                            <td>
                                <span class="statut statut-<?= htmlspecialchars($ins['statut']) ?>">
                                    <?php
                                    if ($ins['statut'] === 'en_attente') {
                                        echo "En attente";
                                    } elseif ($ins['statut'] === 'accepte') {
                                        echo "Acceptée";
                                    } elseif ($ins['statut'] === 'refuse') {
                                        echo "Refusée";
                                    } else {
                                        echo htmlspecialchars($ins['statut']);
                                    }
                                    ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($ins['statut'] === 'en_attente') { ?>

                                    <form method="POST" class="actions-inscription">

                                        <input type="hidden"
                                               name="csrf"
                                               value="<?= htmlspecialchars($_SESSION['csrf_inscriptions']) ?>">

                                        <input type="hidden"
                                               name="id_inscription"
                                               value="<?= (int)$ins['id_inscription'] ?>">

                                        <button type="submit"
                                                name="modifier_statut"
                                                value="1"
                                                class="btn-accepter"
                                                onclick="this.form.statut.value='accepte'">
                                            Accepter
                                        </button>

                                        <button type="submit"
                                                name="modifier_statut"
                                                value="1"
                                                class="btn-refuser"
                                                onclick="this.form.statut.value='refuse'">
                                            Refuser
                                        </button>

                                        <input type="hidden" name="statut" value="">

                                    </form>

                                <?php } else { ?>

                                    <span class="action-terminee">
                                        Demande traitée
                                    </span>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    <?php } ?>

</section>
