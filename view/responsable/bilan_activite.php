<?php
if (!defined('ROOT') || !in_array((int) ($_SESSION['user']['id_role'] ?? 0), [2, 3], true)) {
    http_response_code(403);
    exit('Accès interdit.');
}

$message = "";
$erreur = false;

if (isset($_POST['cloturer'])) {
    if (!is_string($_POST['csrf'] ?? null)
        || !hash_equals($_SESSION['csrf_formulaire'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    $id_activite = filter_input(INPUT_POST, 'id_activite', FILTER_VALIDATE_INT) ?: 0;
    $nb_homme = filter_input(INPUT_POST, 'nb_homme', FILTER_VALIDATE_INT);
    $nb_femme = filter_input(INPUT_POST, 'nb_femme', FILTER_VALIDATE_INT);
    $commentaire = trim($_POST['commentaire'] ?? '');
    $collecte = trim($_POST['collecte'] ?? '');

    if ($id_activite < 1 || $nb_homme === false || $nb_homme === null || $nb_homme < 0 || $nb_femme === false || $nb_femme === null || $nb_femme < 0) {
        $message = "Veuillez saisir des effectifs valides (0 ou plus).";
        $erreur = true;
    } else {
        $req = $bdd->prepare("SELECT date_activite, heure_fin, cloturee FROM activite WHERE id = :id");
        $req->execute([':id' => $id_activite]);
        $act = $req->fetch(PDO::FETCH_ASSOC);

        if (!$act || (int)$act['cloturee'] === 1) {
            $message = "Cette activité est introuvable ou déjà clôturée.";
            $erreur = true;
        } elseif (strtotime($act['date_activite'] . ' ' . $act['heure_fin']) > time()) {
            $message = "L'activité n'est pas encore terminée.";
            $erreur = true;
        } else {
            try {
                $bdd->beginTransaction();

                $req = $bdd->prepare("
                    INSERT INTO bilan (nb_homme, nb_femme, commentaire, collecte, id_activite)
                    VALUES (:nb_homme, :nb_femme, :commentaire, :collecte, :id_activite)
                ");
                $req->execute([
                    ':nb_homme' => $nb_homme,
                    ':nb_femme' => $nb_femme,
                    ':commentaire' => $commentaire,
                    ':collecte' => $collecte,
                    ':id_activite' => $id_activite
                ]);

                $req = $bdd->prepare("UPDATE activite SET cloturee = 1 WHERE id = :id");
                $req->execute([':id' => $id_activite]);

                $bdd->commit();
                $message = "Bilan enregistré et activité clôturée.";
            } catch (PDOException $e) {
                if ($bdd->inTransaction()) {
                    $bdd->rollBack();
                }
                $message = "Erreur lors de l'enregistrement du bilan.";
                $erreur = true;
            }
        }
    }
}

$en_cours = $bdd->query("
    SELECT a.id, a.titre, a.descriptions, a.date_activite, a.heure_debut, a.heure_fin, a.nb_place,
           t.libelle AS type, l.ville, l.adresse, l.code_postal,
           (SELECT COUNT(*) FROM inscription i WHERE i.id_activite = a.id AND i.statut = 'confirmee') AS nb_inscrits
    FROM activite a
    JOIN type_activite t ON t.id = a.id_type_activite
    JOIN lieu l ON l.id = a.id_lieu
    WHERE a.cloturee = 0
    ORDER BY a.date_activite ASC, a.heure_debut ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="contenu gestion-page">
        <?php require __DIR__ . '/nav_activites.php'; ?>

    <?php if ($message !== "") { ?>
        <p class="message-info <?= $erreur ? 'message-erreur' : 'message-succes' ?>">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php } ?>

    <h2>Saisir un bilan et clôturer une activité</h2>
    <br>


    <?php if (empty($en_cours)) { ?>
        <p>Aucune activité à clôturer pour le moment.</p>
    <?php } ?>

    <?php foreach ($en_cours as $a) {
        $terminee = strtotime($a['date_activite'] . ' ' . $a['heure_fin']) <= time();
    ?>
        <article class="activite">
            <h3><?= htmlspecialchars($a['titre']) ?></h3>
            <p><strong><?= htmlspecialchars($a['type']) ?></strong></p>
            <p><?= htmlspecialchars($a['descriptions']) ?></p>
            <p>
                Le <?= date('d/m/Y', strtotime($a['date_activite'])) ?>,
                de <?= substr($a['heure_debut'], 0, 5) ?>
                à <?= substr($a['heure_fin'], 0, 5) ?>
            </p>
            <p>
                <?= htmlspecialchars($a['adresse']) ?>,
                <?= htmlspecialchars($a['code_postal']) ?>
                <?= htmlspecialchars($a['ville']) ?>
            </p>
            <p><?= (int)$a['nb_inscrits'] ?> / <?= (int)$a['nb_place'] ?> inscription(s) confirmée(s)</p>

            <?php if ($terminee) { ?>
                <form method="POST" action="" class="formulaire">
                    <h4>Bilan de l'activité</h4>
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">
                    <input type="hidden" name="id_activite" value="<?= (int)$a['id'] ?>">

                    <label for="nb_homme_<?= (int)$a['id'] ?>">Nombre d'hommes</label>
                    <input type="number" id="nb_homme_<?= (int)$a['id'] ?>" name="nb_homme" min="0" required>

                    <label for="nb_femme_<?= (int)$a['id'] ?>">Nombre de femmes</label>
                    <input type="number" id="nb_femme_<?= (int)$a['id'] ?>" name="nb_femme" min="0" required>

                    <label for="commentaire_<?= (int)$a['id'] ?>">Commentaire</label>
                    <textarea id="commentaire_<?= (int)$a['id'] ?>" name="commentaire" maxlength="255"></textarea>

                    <label for="collecte_<?= (int)$a['id'] ?>">Collecte</label>
                    <input type="text" id="collecte_<?= (int)$a['id'] ?>" name="collecte" maxlength="255">

                    <button type="submit" name="cloturer" class="bouton">
                        Enregistrer le bilan et clôturer
                    </button>
                </form>
            <?php } else { ?>
                <p class="statut statut-attente">Bilan disponible après la fin de l'activité</p>
            <?php } ?>
        </article>
    <?php } ?>
</main>