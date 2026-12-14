<?php
if (!defined('ROOT') || !in_array((int) ($_SESSION['user']['id_role'] ?? 0), [2], true)) {
    http_response_code(403);
    exit('Accès interdit.');
}

$message = "";
$erreur = false;

if (isset($_POST['valider'])) {
    $titre = trim($_POST['titre'] ?? '');
    $descriptions = trim($_POST['descriptions'] ?? '');
    $date_activite = $_POST['date_activite'] ?? '';
    $heure_debut = $_POST['heure_debut'] ?? '';
    $heure_fin = $_POST['heure_fin'] ?? '';
    $nb_place = filter_input(INPUT_POST, 'nb_place', FILTER_VALIDATE_INT) ?: 0;
    $id_type_activite = filter_input(INPUT_POST, 'id_type_activite', FILTER_VALIDATE_INT) ?: 0;
    $adresse = trim($_POST['adresse'] ?? '');
    $code_postal = trim($_POST['code_postal'] ?? '');
    $ville = trim($_POST['ville'] ?? '');

    if ($titre === '' || $descriptions === '' || $date_activite === '' || $heure_debut === '' || $heure_fin === '' || $adresse === '' || $ville === '') {
        $message = "Veuillez remplir tous les champs obligatoires.";
        $erreur = true;
    } elseif ($nb_place < 1) {
        $message = "Le nombre de places doit être supérieur ou égal à 1.";
        $erreur = true;
    } elseif (!preg_match('/^[0-9]{5}$/', $code_postal)) {
        $message = "Le code postal doit contenir exactement 5 chiffres.";
        $erreur = true;
    } elseif ($heure_fin <= $heure_debut) {
        $message = "L'heure de fin doit être après l'heure de début.";
        $erreur = true;
    } else {
        try {
            $bdd->beginTransaction();

            $infos_lieu = [
                ':ville' => $ville,
                ':adresse' => $adresse,
                ':code_postal' => $code_postal
            ];

            $req = $bdd->prepare("
                SELECT id FROM lieu
                WHERE ville = :ville AND adresse = :adresse AND code_postal = :code_postal
            ");
            $req->execute($infos_lieu);
            $id_lieu = $req->fetchColumn();

            if (!$id_lieu) {
                $req = $bdd->prepare("
                    INSERT INTO lieu (ville, adresse, code_postal)
                    VALUES (:ville, :adresse, :code_postal)
                ");
                $req->execute($infos_lieu);
                $id_lieu = (int)$bdd->lastInsertId();
            } else {
                $id_lieu = (int)$id_lieu;
            }

            $req = $bdd->prepare("
                INSERT INTO activite
                (titre, descriptions, date_activite, heure_debut, heure_fin, nb_place, id_type_activite, id_lieu)
                VALUES
                (:titre, :descriptions, :date_activite, :heure_debut, :heure_fin, :nb_place, :id_type_activite, :id_lieu)
            ");
            $req->execute([
                ':titre' => $titre,
                ':descriptions' => $descriptions,
                ':date_activite' => $date_activite,
                ':heure_debut' => $heure_debut,
                ':heure_fin' => $heure_fin,
                ':nb_place' => $nb_place,
                ':id_type_activite' => $id_type_activite,
                ':id_lieu' => $id_lieu
            ]);

            $bdd->commit();
            $message = "Activité créée avec succès.";
            $_POST = [];
        } catch (PDOException $e) {
            if ($bdd->inTransaction()) {
                $bdd->rollBack();
            }
            $message = "Erreur lors de la création de l'activité.";
            $erreur = true;
        }
    }
}

$types = $bdd->query("SELECT id, libelle FROM type_activite ORDER BY libelle")->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="contenu gestion-page">
    <?php require __DIR__ . '/nav_activites.php'; ?>

    <?php if ($message !== "") { ?>
        <p class="message-info <?= $erreur ? 'message-erreur' : 'message-succes' ?>">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php } ?>

    <h2>Créer une activité</h2>

    <form method="POST" action="" class="formulaire-lignes">

        <div class="champ">
            <label for="titre">Titre</label>
            <input type="text" id="titre" name="titre"
                   value="<?= htmlspecialchars($_POST['titre'] ?? '') ?>" required>
        </div>

        <div class="champ">
            <label for="descriptions">Description</label>
            <textarea id="descriptions" name="descriptions" maxlength="255" required><?= htmlspecialchars($_POST['descriptions'] ?? '') ?></textarea>
        </div>

        <div class="champ">
            <label for="id_type_activite">Type d'activité</label>
            <select id="id_type_activite" name="id_type_activite" required>
                <option value="">-- Choisir un type --</option>
                <?php foreach ($types as $t) { ?>
                    <option value="<?= (int)$t['id'] ?>" <?= (($_POST['id_type_activite'] ?? '') == $t['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t['libelle']) ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="champ">
            <label for="nb_place">Nombre de places</label>
            <input type="number" id="nb_place" name="nb_place" min="1"
                   value="<?= htmlspecialchars($_POST['nb_place'] ?? '') ?>" required>
        </div>

        <div class="champ">
            <label for="date_activite">Date</label>
            <input type="date" id="date_activite" name="date_activite"
                   value="<?= htmlspecialchars($_POST['date_activite'] ?? '') ?>" required>
        </div>

        <div class="champ">
            <label for="heure_debut">Horaires</label>
            <div class="ligne">
                <div>
                    <span class="sous-label">Début</span>
                    <input type="time" id="heure_debut" name="heure_debut"
                           value="<?= htmlspecialchars($_POST['heure_debut'] ?? '') ?>" required>
                </div>
                <div>
                    <span class="sous-label">Fin</span>
                    <input type="time" id="heure_fin" name="heure_fin" aria-label="Heure de fin"
                           value="<?= htmlspecialchars($_POST['heure_fin'] ?? '') ?>" required>
                </div>
            </div>
        </div>

        <div class="champ">
            <label for="adresse">Adresse</label>
            <input type="text" id="adresse" name="adresse"
                   value="<?= htmlspecialchars($_POST['adresse'] ?? '') ?>" required>
        </div>

        <div class="champ">
            <label for="code_postal">Code postal / Ville</label>
            <div class="ligne">
                <input type="text" id="code_postal" name="code_postal" maxlength="5" pattern="[0-9]{5}"
                       placeholder="Code postal"
                       value="<?= htmlspecialchars($_POST['code_postal'] ?? '') ?>" required>
                <input type="text" id="ville" name="ville" aria-label="Ville" placeholder="Ville"
                       value="<?= htmlspecialchars($_POST['ville'] ?? '') ?>" required>
            </div>
        </div>

        <div class="champ champ-bouton">
            <button type="submit" name="valider" class="bouton">
                Créer l'activité
            </button>
        </div>
    </form>
</main>