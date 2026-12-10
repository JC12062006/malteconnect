<?php

// Seul un administrateur peut accéder à cette page.
if (!defined('ROOT') || ($_SESSION['user']['id_role'] ?? 0) != 3) {
    http_response_code(403);
    exit('Accès interdit.');
}

// ==========================
// Modifier le rôle
// ==========================

if (isset($_POST['modifier_role'])) {

    $id = filter_var($_POST['id_utilisateur'] ?? '', FILTER_VALIDATE_INT);
    $role = filter_var($_POST['id_role'] ?? '', FILTER_VALIDATE_INT);
    $csrf = $_POST['csrf'] ?? '';

    if (!is_string($csrf) || !hash_equals($_SESSION['csrf_formulaire'], $csrf)) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    // On ne peut attribuer que les rôles bénévole ou responsable.
    if (!$id || $id < 1 || !in_array($role, [1, 2], true)) {
        $_SESSION['message_admin'] = 'Modification invalide.';
    } else {
        // Les comptes administrateurs restent protégés.
        $req = $bdd->prepare("
            UPDATE utilisateur
            SET id_role = :role
            WHERE id = :id AND id_role IN (1, 2)
        ");
        $req->execute(['role' => $role, 'id' => $id]);

        if ($req->rowCount() > 0) {
            $_SESSION['message_admin'] = 'Le rôle a bien été modifié.';
        } else {
            $_SESSION['message_admin'] = 'Aucun changement effectué.';
        }
    }

    // Éviter un nouvel envoi du formulaire au rafraîchissement.
    header('Location: index.php?page=gestionutilisateurs', true, 303);
    exit;
}

$message = $_SESSION['message_admin'] ?? '';
unset($_SESSION['message_admin']);

// ==========================
// Liste des utilisateurs
// ==========================

$req = $bdd->query("
    SELECT u.id, u.nom, u.prenom, u.email, u.id_role,
           r.libelle AS role
    FROM utilisateur u
    JOIN role r ON r.id = u.id_role
    ORDER BY u.nom, u.prenom
");
$utilisateurs = $req->fetchAll(PDO::FETCH_ASSOC);

$nb_benevoles = 0;
$nb_responsables = 0;
$nb_admins = 0;

foreach ($utilisateurs as $u) {
    if ($u['id_role'] == 1) {
        $nb_benevoles++;
    } elseif ($u['id_role'] == 2) {
        $nb_responsables++;
    } elseif ($u['id_role'] == 3) {
        $nb_admins++;
    }
}

?>

<main class="contenu admin-page">

    <a class="admin-retour" href="index.php?page=accueil">&larr; Retour à l'accueil</a>

    <section class="admin-entete">
        <span class="admin-sur-titre">ESPACE ADMINISTRATEUR</span>
        <h1>Gestion des utilisateurs</h1>
        <p>Consultez les comptes et attribuez les droits de responsable.</p>
    </section>

    <div class="admin-statistiques">
        <div class="admin-stat"><span>Utilisateurs</span><strong><?= count($utilisateurs) ?></strong></div>
        <div class="admin-stat"><span>Bénévoles</span><strong><?= $nb_benevoles ?></strong></div>
        <div class="admin-stat"><span>Responsables</span><strong><?= $nb_responsables ?></strong></div>
        <div class="admin-stat"><span>Administrateurs</span><strong><?= $nb_admins ?></strong></div>
    </div>

    <?php if ($message != '') { ?>
        <p class="admin-message" role="status"><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <section class="admin-panneau">
        <h2>Liste des comptes</h2>
        <div class="admin-filtres">
            <div>
                <label for="admin-recherche">Rechercher un utilisateur</label>
                <input type="search" id="admin-recherche" placeholder="Nom, prénom, email…">
            </div>
            <div>
                <label for="admin-filtre">Filtrer par rôle</label>
                <select id="admin-filtre">
                    <option value="">Tous les rôles</option>
                    <option value="1">Bénévoles</option>
                    <option value="2">Responsables</option>
                    <option value="3">Administrateurs</option>
                </select>
            </div>
        </div>
        <p id="admin-compteur" aria-live="polite"><?= count($utilisateurs) ?> compte(s)</p>
        <div class="admin-tableau" tabindex="0" role="region" aria-label="Liste des comptes utilisateurs">
            <table>
                <thead>
                    <tr><th scope="col">Utilisateur</th><th scope="col">Rôle actuel</th><th scope="col">Modifier le rôle</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $u) { ?>
                        <tr class="admin-ligne" data-role="<?= (int) $u['id_role'] ?>">
                            <td class="admin-identite">
                                <strong><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></strong>
                                <span><?= htmlspecialchars($u['email']) ?></span>
                            </td>
                            <td><span class="admin-role role-<?= (int) $u['id_role'] ?>"><?= htmlspecialchars($u['role']) ?></span></td>
                            <td>
                                <?php if ($u['id_role'] == 1 || $u['id_role'] == 2) { ?>
                                    <form method="POST" action="index.php?page=gestionutilisateurs" class="admin-form-role">
                                        <input type="hidden" name="id_utilisateur" value="<?= (int) $u['id'] ?>">
                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">
                                        <select name="id_role" aria-label="Nouveau rôle de <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>">
                                            <option value="1" <?= $u['id_role'] == 1 ? 'selected' : '' ?>>Bénévole</option>
                                            <option value="2" <?= $u['id_role'] == 2 ? 'selected' : '' ?>>Responsable</option>
                                        </select>
                                        <button type="submit" name="modifier_role" class="bouton">Enregistrer</button>
                                    </form>
                                <?php } else { ?>
                                    <span class="admin-protege">Compte protégé</span>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <p id="admin-vide" <?= count($utilisateurs) > 0 ? 'hidden' : '' ?>>Aucun utilisateur trouvé.</p>
    </section>
    <p class="admin-note">Les comptes administrateurs ne peuvent pas être modifiés depuis cette page.</p>
</main>