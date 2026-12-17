<?php
// Vérification de l'accès depuis le routeur
if (!defined('ROOT')) {
    http_response_code(403);
    exit("Accès interdit.");
}

$estAdmin = (int) ($_SESSION['user']['id_role'] ?? 0) === 2;
if ($estAdmin) require_once ROOT . 'includes/participation_responsable.php';
$message = '';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer_id'])) {

    $id = filter_input(INPUT_POST, 'supprimer_id', FILTER_VALIDATE_INT);

    if (!$estAdmin || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $message = "Action non autorisée.";
    } elseif ($id) {
        try {
            $bdd->beginTransaction();

            // 1. Les inscriptions liées à l'activité
            $suppr = $bdd->prepare("DELETE FROM inscription WHERE id_activite = ?");
            $suppr->execute([$id]);

            // 2. L'activité elle-même
            $suppr = $bdd->prepare("DELETE FROM activite WHERE id = ?");
            $suppr->execute([$id]);

            $bdd->commit();
            $message = "Activité supprimée.";
        } catch (PDOException $e) {
            $bdd->rollBack();
            $message = $e->getMessage();
        }
    }
}


// Thèmes pour la liste déroulante
$types = $bdd->query("SELECT id, libelle FROM type_activite ORDER BY libelle")
             ->fetchAll(PDO::FETCH_ASSOC);

$type = (int) ($_GET['type'] ?? 0);

$sql = "
    SELECT a.id, (SELECT i.statut FROM inscription i WHERE i.id_activite=a.id AND i.id_utilisateur=?) AS mon_statut, GREATEST(0,a.nb_place-(SELECT COUNT(*) FROM inscription i WHERE i.id_activite=a.id AND i.statut='confirmee')) AS places_restantes, a.titre, a.descriptions, a.date_activite,
           a.heure_debut, a.heure_fin, t.libelle AS categorie,
           l.ville, l.adresse, l.code_postal
    FROM activite a
    INNER JOIN type_activite t ON t.id = a.id_type_activite
    INNER JOIN lieu l ON l.id = a.id_lieu
    WHERE TIMESTAMP(a.date_activite, a.heure_debut) > NOW() AND a.cloturee = 0
";

$params = [$estAdmin ? $idResponsable : 0];

if ($type > 0) {
    $sql .= " AND a.id_type_activite = ?";
    $params[] = $type;
}

$sql .= " ORDER BY a.date_activite, a.heure_debut";

$req = $bdd->prepare($sql);
$req->execute($params);
$activites = $req->fetchAll(PDO::FETCH_ASSOC);

// Fonction de sécurisation de l'affichage
$h = function ($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
};

?>

<main class="contenu">

    <section class="planning-page">
<?php if (!empty($messageParticipation)) { ?><p role="status"><?= $h($messageParticipation) ?></p><?php } ?>
        <?php if ($message) { ?>
            <div class="alert alert-info"><?= $h($message) ?></div>
        <?php } ?>

        <!-- EN-TÊTE -->

        <div class="planning-entete">

            <h1>Les activités solidaires</h1>

            <p>
                Consultez les prochaines activités organisées
                par l'Ordre de Malte à Vincennes.
            </p>

        </div>

        <form method="get" action="index.php" class="filtre-theme">
            <input type="hidden" name="page" value="planning">

            <div>
                <label for="type">Thème</label>
                <select name="type" id="type">
                    <option value="0">Tous les thèmes</option>

                    <?php foreach ($types as $t) { ?>
                        <option value="<?= (int) $t['id'] ?>"
                            <?= $type === (int) $t['id'] ? 'selected' : '' ?>>
                            <?= $h($t['libelle']) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <button type="submit">Filtrer</button>
            <a href="index.php?page=planning">Réinitialiser</a>
        </form>

        <!-- TITRE DU PLANNING -->

        <div class="planning-section-titre">

            <h2>Prochaines activités</h2>

            <span>
                <?= count($activites) ?> activité(s)
            </span>

        </div>

        <!-- LISTE DES ACTIVITÉS -->

        <div class="planning-grille">

            <?php foreach ($activites as $a) {
                $cat = mb_strtolower((string) ($a['categorie'] ?? ''), 'UTF-8');
                $cat = str_replace(
                    ['à', 'â', 'ä', 'é', 'è', 'ê', 'ë', 'î', 'ï', 'ô', 'ö', 'ù', 'û', 'ü', 'ç'],
                    ['a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'o', 'o', 'u', 'u', 'u', 'c'],
                    $cat
                );
                $slugCategorie = preg_replace('/[^a-z0-9]+/', '-', trim($cat));
            ?>

                <article class="planning-carte" data-categorie="<?= $h($slugCategorie) ?>">

                    <!-- DATE ET CATÉGORIE -->

                    <div class="planning-carte-haut">

                        <div class="planning-date">

                            <strong>
                                <?= date('d', strtotime($a['date_activite'])) ?>
                            </strong>

                            <span>
                                <?= date('m/Y', strtotime($a['date_activite'])) ?>
                            </span>

                        </div>

                        <span class="planning-etiquette">
                            <?= $h($a['categorie']) ?>
                        </span>

                    </div>

                    <!-- INFORMATIONS -->

                    <h3>
                        <?= $h($a['titre']) ?>
                    </h3>

                    <p class="planning-description">
                        <?= $h($a['descriptions']) ?>
                    </p>

                    <!-- DÉTAILS -->

                    <dl class="planning-details">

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

                    </dl>

                    <?php if ($estAdmin) { ?>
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
                        <form method="post" action=""
                              onsubmit="return confirm('Supprimer cette activité ?');">

                            <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
                            <input type="hidden" name="supprimer_id" value="<?= (int) $a['id'] ?>">

                            <button type="submit" class="btn-supprimer">
                                Supprimer l'activité
                            </button>
                        </form>
                    <?php } ?>

                </article>

            <?php } ?>

        </div>

        <!-- AUCUNE ACTIVITÉ -->

        <?php if (empty($activites)) { ?>

            <div class="planning-vide">

                <h3>Aucune activité à venir</h3>

                <p>
                    De nouvelles activités seront bientôt proposées.
                </p>

            </div>

        <?php } ?>

    </section>

</main>