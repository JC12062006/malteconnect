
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
    if (!is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf_inscriptions'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Erreur de sécurité.');
    }

    $id_inscription = filter_var($_POST['id_inscription'] ?? null,
        FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $nouveau_statut = $_POST['statut'] ?? '';

    if (!$id_inscription || !in_array($nouveau_statut, ['confirmee', 'refusee'], true)) {
        $_SESSION['message_inscriptions'] = 'Demande invalide.';
    } else {
        try {
            $bdd->beginTransaction();
            // Verrouiller l'activité avant de vérifier les places.
            $req = $bdd->prepare("SELECT a.id, a.nb_place, a.cloturee,
                TIMESTAMP(a.date_activite, a.heure_debut) > NOW() AS a_venir
                FROM activite a WHERE a.id = (
                    SELECT id_activite FROM inscription WHERE id = :id
                ) FOR UPDATE");
            $req->execute(['id' => $id_inscription]);
            $activite = $req->fetch(PDO::FETCH_ASSOC);
            if (!$activite) {
                throw new DomainException('Inscription introuvable.');
            }
            $req = $bdd->prepare("SELECT statut FROM inscription
                WHERE id = :id AND id_activite = :activite FOR UPDATE");
            $req->execute(['id' => $id_inscription, 'activite' => $activite['id']]);
            if ($req->fetchColumn() !== 'en_attente') {
                throw new DomainException('Cette inscription a déjà été traitée ou annulée.');
            }
            if ($activite['cloturee'] || !$activite['a_venir']) {
                throw new DomainException('Cette activité est clôturée ou a déjà commencé.');
            }
            if ($nouveau_statut === 'confirmee') {
                $req = $bdd->prepare("SELECT id FROM inscription
                    WHERE id_activite = :id AND statut = 'confirmee' FOR UPDATE");
                $req->execute(['id' => $activite['id']]);
                if (count($req->fetchAll(PDO::FETCH_COLUMN)) >= (int)$activite['nb_place']) {
                    throw new DomainException("Il n'y a plus de places disponibles.");
                }
            }
            $req = $bdd->prepare("UPDATE inscription SET statut = :statut
                WHERE id = :id AND statut = 'en_attente'");
            $req->execute(['statut' => $nouveau_statut, 'id' => $id_inscription]);
            if ($req->rowCount() !== 1) {
                throw new DomainException('Cette inscription a déjà été modifiée.');
            }
            $bdd->commit();
            $_SESSION['message_inscriptions'] = $nouveau_statut === 'confirmee'
                ? 'Inscription confirmée avec succès.' : 'Inscription refusée avec succès.';
        } catch (DomainException $e) {
            if ($bdd->inTransaction()) $bdd->rollBack();
            $_SESSION['message_inscriptions'] = $e->getMessage();
        } catch (Throwable $e) {
            if ($bdd->inTransaction()) $bdd->rollBack();
            error_log('Malte Connect : erreur de validation inscription : ' . $e->getMessage());
            $_SESSION['message_inscriptions'] = 'Impossible de modifier cette inscription. Réessayez.';
        }
    }
    $filtres = array_intersect_key($_GET, array_flip(['statut', 'activite', 'recherche']));
    header('Location: index.php?' . http_build_query(['page' => 'gestion_inscriptions'] + $filtres), true, 303);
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
    'confirmee',
    'refusee',
    'annulee'
];

if (!in_array($filtre, $statuts_autorises, true)) {
    $filtre = 'tous';
}

// Filtre par activité
$filtre_activite = $_GET['activite'] ?? 'tous';

if (
    $filtre_activite !== 'tous' &&
    (!is_string($filtre_activite) || !ctype_digit($filtre_activite) || (int)$filtre_activite <= 0)
) {
    $filtre_activite = 'tous';
}

// Recherche par nom ou prénom
$recherche = trim(is_string($_GET['recherche'] ?? null) ? $_GET['recherche'] : '');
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
        a.nb_place,
        GREATEST(0, a.nb_place - (
            SELECT COUNT(*) FROM inscription ic
            WHERE ic.id_activite = a.id
            AND ic.statut = 'confirmee'
        )) AS places_restantes,
        a.cloturee,
        TIMESTAMP(a.date_activite, a.heure_debut) > NOW() AS a_venir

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
            WHEN 'confirmee' THEN 2
            WHEN 'refusee' THEN 3
            WHEN 'annulee' THEN 4
            ELSE 5
        END,
        i.date_inscription DESC
";

$req = $bdd->prepare($sql);
$req->execute($params);

$inscriptions = $req->fetchAll(PDO::FETCH_ASSOC);

// =========================================
// COMPTE DES INSCRIPTIONS
// =========================================

$req = $bdd->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(statut = 'en_attente'), 0) AS attente,
        COALESCE(SUM(statut = 'confirmee'), 0) AS confirmee,
        COALESCE(SUM(statut = 'refusee'), 0) AS refusee,
        COALESCE(SUM(statut = 'annulee'), 0) AS annulee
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
            <span>Confirmées</span>
            <strong><?= (int)$compteurs['confirmee'] ?></strong>
        </div>

        <div class="compteur refuse">
            <span>Refusées</span>
            <strong><?= (int)$compteurs['refusee'] ?></strong>
        </div>

        <div class="compteur annulee">
            <span>Annulées</span>
            <strong><?= (int)$compteurs['annulee'] ?></strong>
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

            <option value="confirmee" <?= $filtre === 'confirmee' ? 'selected' : '' ?>>
                Confirmées
            </option>

            <option value="refusee" <?= $filtre === 'refusee' ? 'selected' : '' ?>>
                Refusées
            </option>

            <option value="annulee" <?= $filtre === 'annulee' ? 'selected' : '' ?>>
                Annulées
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
                        <th>Places restantes</th>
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

                                $libelles_statuts = [
                                    'en_attente' => 'En attente',
                                    'confirmee' => 'Confirmée',
                                    'refusee' => 'Refusée',
                                    'annulee' => 'Annulée'
                                ];

                                echo htmlspecialchars(
                                    $libelles_statuts[$ins['statut']] ?? $ins['statut']
                                );

                                ?>

                            </span>
                        </td>

                            <td>
                                <?php if (!$ins['a_venir'] || $ins['cloturee']) { ?>
                                    <small>Activité indisponible</small>
                                <?php } else { ?>
                                    <strong class="places-restantes <?= (int)$ins['places_restantes'] === 0 ? 'places-complet' : ((int)$ins['places_restantes'] <= 2 ? 'places-faibles' : 'places-disponibles') ?>">
                                        <?= (int)$ins['places_restantes'] ?> / <?= (int)$ins['nb_place'] ?>
                                    </strong>
                                    <?php if ((int)$ins['places_restantes'] === 0) { ?>
                                        <small>Complet</small>
                                    <?php } ?>
                                <?php } ?>
                            </td>

                            <td>

                                <?php if ($ins['statut'] === 'en_attente' && $ins['a_venir'] && !$ins['cloturee']) { ?>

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
                                                <?= (int)$ins['places_restantes'] === 0 ? 'disabled' : '' ?>
                                                onclick="this.form.statut.value='confirmee'">
                                            Accepter
                                        </button>

                                        <button type="submit"
                                                name="modifier_statut"
                                                value="1"
                                                class="btn-refuser"
                                                onclick="this.form.statut.value='refusee'">
                                            Refuser
                                        </button>

                                        <input type="hidden" name="statut" value="">

                                    </form>

                                <?php } else { ?>

                                    <span class="action-terminee">
                                        <?= $ins['statut'] === 'en_attente' ? 'Activité indisponible' : 'Demande traitée' ?>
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
