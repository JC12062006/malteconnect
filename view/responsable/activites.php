<?php

$message = "";

// Protection : connecté et responsable (rôle 2)
if (empty($_SESSION['user']) || $_SESSION['user']['id_role'] != 2) {
    header('Location: index.php?page=connexion');
    exit;
}

if (isset($_POST['valider'])) {

    if ($_POST['heure_fin'] <= $_POST['heure_debut']) {
        $message = "L'heure de fin doit être après l'heure de début.";
    } else {

        // Le lieu existe déjà ?
        $infos = [
            ':ville' => $_POST['ville'],
            ':adresse' => $_POST['adresse'],
            ':code_postal' => $_POST['code_postal']
        ];

        $req = $bdd->prepare("
            SELECT id FROM lieu
            WHERE ville = :ville AND adresse = :adresse AND code_postal = :code_postal
        ");
        $req->execute($infos);
        $id_lieu = $req->fetchColumn();

        // Sinon on le crée
        if (!$id_lieu) {
            $req = $bdd->prepare("
                INSERT INTO lieu (ville, adresse, code_postal)
                VALUES (:ville, :adresse, :code_postal)
            ");
            $req->execute($infos);
            $id_lieu = $bdd->lastInsertId();
        }

        // Création de l'activité
        $req = $bdd->prepare("
            INSERT INTO activite
            (titre, descriptions, date_activite, heure_debut, heure_fin, nb_place, id_type_activite, id_lieu)
            VALUES
            (:titre, :descriptions, :date_activite, :heure_debut, :heure_fin, :nb_place, :id_type_activite, :id_lieu)
        ");

        $req->execute([
            ':titre' => $_POST['titre'],
            ':descriptions' => $_POST['descriptions'],
            ':date_activite' => $_POST['date_activite'],
            ':heure_debut' => $_POST['heure_debut'],
            ':heure_fin' => $_POST['heure_fin'],
            ':nb_place' => $_POST['nb_place'],
            ':id_type_activite' => $_POST['id_type_activite'],
            ':id_lieu' => $id_lieu
        ]);

        $message = "Activité créée avec succès.";
    }
}

// Types pour le menu déroulant
$types = $bdd->query("SELECT id, libelle FROM type_activite ORDER BY libelle")->fetchAll(PDO::FETCH_ASSOC);

// Liste des activités
$activites = $bdd->query("
    SELECT a.titre, a.descriptions, a.date_activite, a.heure_debut, a.heure_fin, a.nb_place,
           t.libelle AS type, l.ville, l.adresse, l.code_postal,
           (SELECT COUNT(*) FROM inscription i WHERE i.id_activite = a.id AND i.statut = 'confirmee') AS nb_inscrits
    FROM activite a
    JOIN type_activite t ON t.id = a.id_type_activite
    JOIN lieu l ON l.id = a.id_lieu
    ORDER BY a.date_activite DESC, a.heure_debut
")->fetchAll(PDO::FETCH_ASSOC);

?>

<main class="contenu">

    <h1 class="titre-page">Créer une activité</h1>

    <form method="POST" action="" class="formulaire">

        <label for="titre">Titre</label>
        <input type="text" id="titre" name="titre" required>

        <label for="descriptions">Description</label>
        <textarea id="descriptions" name="descriptions" maxlength="255" required></textarea>

        <label for="id_type_activite">Type d'activité</label>
        <select id="id_type_activite" name="id_type_activite" required>
            <?php foreach ($types as $t) { ?>
                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['libelle']) ?></option>
            <?php } ?>
        </select>

        <label for="date_activite">Date</label>
        <input type="date" id="date_activite" name="date_activite" required>

        <label for="heure_debut">Heure de début</label>
        <input type="time" id="heure_debut" name="heure_debut" required>

        <label for="heure_fin">Heure de fin</label>
        <input type="time" id="heure_fin" name="heure_fin" required>

        <label for="nb_place">Nombre de places</label>
        <input type="number" id="nb_place" name="nb_place" min="1" required>

        <label for="adresse">Adresse</label>
        <input type="text" id="adresse" name="adresse" required>

        <label for="code_postal">Code postal</label>
        <input type="text" id="code_postal" name="code_postal" maxlength="5" pattern="[0-9]{5}" required>

        <label for="ville">Ville</label>
        <input type="text" id="ville" name="ville" required>

        <button type="submit" name="valider" class="bouton">
            Créer l'activité
        </button>
    </form>

    <?php if (!empty($message)) { ?>
        <p class="message-info"><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <h2>Activités</h2>

    <?php if (empty($activites)) { ?>
        <p>Aucune activité pour le moment.</p>
    <?php } ?>

    <?php foreach ($activites as $a) { ?>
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
            <p><?= $a['nb_inscrits'] ?> / <?= $a['nb_place'] ?> inscrit(s)</p>
        </article>
    <?php } ?>

</main>