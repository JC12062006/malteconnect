<?php
if (!defined('ROOT') || !in_array((int) ($_SESSION['user']['id_role'] ?? 0), [2, 3], true)) {
    http_response_code(403);
    exit('Accès interdit.');
}

$historique = $bdd->query("
    SELECT a.titre, a.descriptions, a.date_activite, a.heure_debut, a.heure_fin, a.nb_place,
           t.libelle AS type, l.ville, l.adresse, l.code_postal,
           b.nb_homme, b.nb_femme, b.commentaire, b.collecte,
           (SELECT COUNT(*) FROM inscription i WHERE i.id_activite = a.id AND i.statut = 'confirmee') AS nb_inscrits
    FROM activite a
    JOIN type_activite t ON t.id = a.id_type_activite
    JOIN lieu l ON l.id = a.id_lieu
    LEFT JOIN bilan b ON b.id_activite = a.id
    WHERE a.cloturee = 1
    ORDER BY a.date_activite DESC, a.heure_debut ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="contenu gestion-page">
    <?php require __DIR__ . '/nav_activites.php'; ?>

    <h2>Historique des activités</h2>

    <?php if (empty($historique)) { ?>
        <p>Aucune activité clôturée pour le moment.</p>
    <?php } ?>

    <?php foreach ($historique as $a) {
        $cat = mb_strtolower((string) ($a['type'] ?? ''), 'UTF-8');
        $cat = str_replace(
            ['à', 'â', 'ä', 'é', 'è', 'ê', 'ë', 'î', 'ï', 'ô', 'ö', 'ù', 'û', 'ü', 'ç'],
            ['a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'o', 'o', 'u', 'u', 'u', 'c'],
            $cat
        );
        $slugCategorie = preg_replace('/[^a-z0-9]+/', '-', trim($cat));
    ?>
        <article class="activite" data-categorie="<?= htmlspecialchars($slugCategorie, ENT_QUOTES, 'UTF-8') ?>">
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

            <div class="bilan">
                <h4>Bilan</h4>
                <?php if ($a['nb_homme'] === null) { ?>
                    <p>Aucun bilan enregistré.</p>
                <?php } else { ?>
                    <p>Hommes : <?= (int)$a['nb_homme'] ?> | Femmes : <?= (int)$a['nb_femme'] ?></p>
                    <?php if (!empty($a['collecte'])) { ?>
                        <p>Collecte : <?= htmlspecialchars($a['collecte']) ?></p>
                    <?php } ?>
                    <?php if (!empty($a['commentaire'])) { ?>
                        <p>Commentaire : <?= htmlspecialchars($a['commentaire']) ?></p>
                    <?php } ?>
                <?php } ?>
            </div>
        </article>
    <?php } ?>
</main>