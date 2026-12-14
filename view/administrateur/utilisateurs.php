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

        // ==========================
        // Supprimer un utilisateur
        // ==========================

        if (isset($_POST['supprimer_utilisateur'])) {

            $id = filter_var(
                $_POST['id_utilisateur'] ?? '',
                FILTER_VALIDATE_INT
            );

            $csrf = $_POST['csrf'] ?? '';

        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST' ||
            !is_string($csrf) ||
            !hash_equals($_SESSION['csrf_formulaire'], $csrf)
        ) {
            http_response_code(403);
            exit('Requête invalide.');
        }

        // Vérifier la confirmation de suppression.
        if (($_POST['confirmation_suppression'] ?? '') !== '1') {

            $_SESSION['message_admin'] =
                'Vous devez confirmer la suppression du compte.';

            header(
                'Location: index.php?page=gestionutilisateurs',
                true,
                303
            );

            exit;
        }

        if (!$id || $id < 1) {

                $_SESSION['message_admin'] = 'Utilisateur invalide.';

            } else {

                try {

                    $bdd->beginTransaction();

                    // Vérifier le compte et son rôle.
                    $req = $bdd->prepare("
                        SELECT id, id_role
                        FROM utilisateur
                        WHERE id = :id
                        FOR UPDATE
                    ");

                    $req->execute(['id' => $id]);
                    $utilisateur = $req->fetch(PDO::FETCH_ASSOC);

                    if (
                        !$utilisateur ||
                        !in_array((int) $utilisateur['id_role'], [1, 2], true)
                    ) {
                        throw new DomainException(
                            'Ce compte ne peut pas être supprimé.'
                        );
                    }

                    // Supprimer les inscriptions associées au compte.
                    $req = $bdd->prepare("
                        DELETE FROM inscription
                        WHERE id_utilisateur = :id
                    ");

                    $req->execute(['id' => $id]);

                    // Supprimer les disponibilités associées.
                    $req = $bdd->prepare("
                        DELETE FROM disponibilite
                        WHERE id_utilisateur = :id
                    ");

                    $req->execute(['id' => $id]);

                    // Supprimer le compte.
                    $req = $bdd->prepare("
                        DELETE FROM utilisateur
                        WHERE id = :id
                        AND id_role IN (1, 2)
                    ");

                    $req->execute(['id' => $id]);

                    if ($req->rowCount() !== 1) {
                        throw new DomainException(
                            'La suppression du compte a échoué.'
                        );
                    }

                    $bdd->commit();

                    $_SESSION['message_admin'] =
                        'Le compte a bien été supprimé.';

                } catch (DomainException $e) {

                    if ($bdd->inTransaction()) {
                        $bdd->rollBack();
                    }

                    $_SESSION['message_admin'] = $e->getMessage();

                } catch (Throwable $e) {

                    if ($bdd->inTransaction()) {
                        $bdd->rollBack();
                    }

                    error_log('Malte Connect : échec de suppression.');

                    $_SESSION['message_admin'] =
                        'Une erreur est survenue pendant la suppression.';
                }
            }

            header('Location: index.php?page=gestionutilisateurs', true, 303);
            exit;
        }

        $message = $_SESSION['message_admin'] ?? '';
        unset($_SESSION['message_admin']);

        // ==========================
        // Liste des utilisateurs
        // ==========================

            $req = $bdd->query("
                SELECT u.id,
                    u.nom,
                    u.prenom,
                    u.email,
                    u.id_role,
                    u.email_verifie,
                    u.date_inscription,
                    u.derniere_connexion,
                    r.libelle AS role,
                    (
                        SELECT COUNT(*)
                        FROM inscription i
                        WHERE i.id_utilisateur = u.id
                    ) AS nb_inscriptions
                FROM utilisateur u
                JOIN role r ON r.id = u.id_role
                ORDER BY u.nom, u.prenom
            ");

        $utilisateurs = $req->fetchAll(PDO::FETCH_ASSOC);

        // ==========================
        // STATUT D'ACTIVITE DU COMPTE
        // ==========================

        function statutActiviteCompte($derniereConnexion)
        {
            if (empty($derniereConnexion)) {
                return [
                    'libelle' => 'Non enregistrée',
                    'classe' => 'inconnu'
                ];
            }

            $maintenant = new DateTimeImmutable();
            $connexion = new DateTimeImmutable($derniereConnexion);

            if ($connexion <= $maintenant->modify('-2 years')) {
                return [
                    'libelle' => 'À examiner',
                    'classe' => 'a-examiner'
                ];
            }

            if ($connexion <= $maintenant->modify('-1 year')) {
                return [
                    'libelle' => 'Inactif',
                    'classe' => 'inactif'
                ];
            }

            if ($connexion <= $maintenant->modify('-6 months')) {
                return [
                    'libelle' => 'Peu actif',
                    'classe' => 'peu-actif'
                ];
            }

            return [
                'libelle' => 'Actif',
                'classe' => 'actif'
            ];
        }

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

            <a class="admin-retour" href="index.php?page=accueil">&larr; Retour au tableau de bord</a>

            <section class="admin-entete">
                <span class="admin-sur-titre">ESPACE ADMINISTRATEUR</span>
                <h1>Gestion des utilisateurs</h1>
                <p>
                    Consultez les comptes, gérez les rôles et supprimez
                    les utilisateurs lorsque cela est nécessaire.
                </p>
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

                        <!-- Nouveau : filtre par vérification email -->
                        <div>
                            <label for="admin-filtre-email">Vérification email</label>
                            <select id="admin-filtre-email">
                                <option value="">Tous les comptes</option>
                                <option value="1">Emails confirmés</option>
                                <option value="0">Emails non confirmés</option>
                            </select>
                        </div>

                    </div>
                <p id="admin-compteur" aria-live="polite"><?= count($utilisateurs) ?> compte(s)</p>
                <div class="admin-tableau" tabindex="0" role="region" aria-label="Liste des comptes utilisateurs">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Utilisateur</th>
                                <th scope="col">Rôle</th>
                                <th scope="col">Email vérifié</th>
                                <th scope="col">Activité du compte</th>
                                <th scope="col">Inscriptions</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>

            <?php foreach ($utilisateurs as $u) { ?>

                <tr class="admin-ligne"
                    data-role="<?= (int) $u['id_role'] ?>"
                    data-email-verifie="<?= (int) $u['email_verifie'] ?>">

                    <!-- IDENTITE DE L'UTILISATEUR -->

                    <td class="admin-identite">

                        <strong>
                            <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>
                        </strong>

                        <span>
                            <?= htmlspecialchars($u['email']) ?>
                        </span>

                    </td>

                    <!-- ROLE ACTUEL ET MODIFICATION -->

                    <td class="admin-gestion-role">

                        <span class="admin-role role-<?= (int) $u['id_role'] ?>">
                            <?= htmlspecialchars($u['role']) ?>
                        </span>

                        <?php if (in_array((int) $u['id_role'], [1, 2], true)) { ?>

                            <form method="POST"
                                action="index.php?page=gestionutilisateurs"
                                class="admin-form-role">

                                <input type="hidden"
                                    name="id_utilisateur"
                                    value="<?= (int) $u['id'] ?>">

                                <input type="hidden"
                                    name="csrf"
                                    value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">

                                <select name="id_role"
                                        aria-label="Nouveau rôle de <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>">

                                    <option value="1"
                                        <?= $u['id_role'] == 1 ? 'selected' : '' ?>>
                                        Bénévole
                                    </option>

                                    <option value="2"
                                        <?= $u['id_role'] == 2 ? 'selected' : '' ?>>
                                        Responsable
                                    </option>

                                </select>

                                <button type="submit"
                                        name="modifier_role"
                                        class="bouton"
                                        title="Enregistrer le nouveau rôle"
                                        aria-label="Enregistrer le nouveau rôle">
                                    OK
                                </button>

                            </form>

                        <?php } ?>

                    </td>

                    <!-- VERIFICATION EMAIL -->

                    <td>

                        <?php if ($u['email_verifie']) { ?>

                            <span class="admin-email-verifie">
                                Confirmé
                            </span>

                        <?php } else { ?>

                            <span class="admin-email-non-verifie">
                                Non confirmé
                            </span>

                        <?php } ?>

                    </td>

                    <!-- ACTIVITE DU COMPTE ET DERNIERE CONNEXION -->

                    <td class="admin-activite-compte">

                        <?php
                        $statut = statutActiviteCompte(
                            $u['derniere_connexion']
                        );
                        ?>

                        <span class="admin-statut-compte statut-<?= htmlspecialchars($statut['classe']) ?>">
                            <?= htmlspecialchars($statut['libelle']) ?>
                        </span>

                        <?php if (!empty($u['derniere_connexion'])) { ?>

                            <small class="admin-derniere-connexion">

                                <?= date(
                                    'd/m/Y à H:i',
                                    strtotime($u['derniere_connexion'])
                                ) ?>

                            </small>

                        <?php } ?>

                    </td>

                    <!-- NOMBRE D'INSCRIPTIONS -->

                    <td class="admin-nb-inscriptions">

                        <?= (int) $u['nb_inscriptions'] ?>

                    </td>

                    <!-- SUPPRESSION DU COMPTE -->

                    <td>

                        <?php if ((int) $u['id_role'] === 3) { ?>

                            <span class="admin-protege">
                                Compte protégé
                            </span>

                        <?php } else { ?>

                            <button type="button"
                                    class="admin-bouton-supprimer"
                                    data-id="<?= (int) $u['id'] ?>"
                                    data-nom="<?= htmlspecialchars($u['prenom'] . ' ' . $u['nom'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-inscriptions="<?= (int) $u['nb_inscriptions'] ?>">

                                Supprimer

                            </button>

                        <?php } ?>

                    </td>

                </tr>

            <?php } ?>

        </tbody>
    </table>
                </div>
                <p id="admin-vide" <?= count($utilisateurs) > 0 ? 'hidden' : '' ?>>Aucun utilisateur trouvé.</p>
            </section>
            <p class="admin-note">
                Les comptes administrateurs sont protégés et leurs rôles
                ne peuvent pas être modifiés depuis cette interface.
                La suppression d'un compte bénévole ou responsable est
                définitive et entraîne également la suppression de ses
                inscriptions et de ses disponibilités.
            </p>

            <!-- FENETRE DE CONFIRMATION DE SUPPRESSION -->

            <dialog id="admin-modal-suppression"
                    class="admin-modal"
                    aria-labelledby="admin-modal-titre">

                <div class="admin-modal-entete">

                    <span class="admin-modal-icone" aria-hidden="true">

                        <svg viewBox="0 0 24 24"
                            width="28"
                            height="28"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round">

                            <path d="M3 6h18"/>
                            <path d="M8 6V4h8v2"/>
                            <path d="M5 6l1 14h12l1-14"/>
                            <path d="M10 10v6"/>
                            <path d="M14 10v6"/>

                        </svg>

                    </span>

                    <h2 id="admin-modal-titre">
                        Supprimer cet utilisateur ?
                    </h2>

                    <p>
                        Vous êtes sur le point de supprimer
                        définitivement le compte suivant.
                    </p>

                </div>

                <div class="admin-modal-utilisateur">

                    <strong id="admin-modal-nom"></strong>

                    <span id="admin-modal-email"></span>

                    <small id="admin-modal-inscriptions"></small>

                </div>

                <div class="admin-modal-avertissement">

                    <strong>Attention, cette action est irréversible.</strong>

                    <p>
                        Le compte, ses informations personnelles,
                        ses inscriptions et ses disponibilités
                        seront définitivement supprimés.
                    </p>

                </div>

                <form method="POST"
                    action="index.php?page=gestionutilisateurs"
                    id="admin-form-suppression">

                    <input type="hidden"
                        name="id_utilisateur"
                        id="admin-modal-id">

                    <input type="hidden"
                        name="csrf"
                        value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">

                    <label class="admin-modal-confirmation">

                        <input type="checkbox"
                            name="confirmation_suppression"
                            id="admin-confirmation-suppression"
                            value="1"
                            required>

                        <span>
                            Je confirme vouloir supprimer
                            définitivement ce compte.
                        </span>

                    </label>

                    <div class="admin-modal-actions">

                        <button type="button"
                                id="admin-annuler-suppression"
                                class="admin-modal-annuler"
                                autofocus>

                            Annuler

                        </button>

                        <button type="submit"
                                name="supprimer_utilisateur"
                                id="admin-valider-suppression"
                                class="admin-modal-valider"
                                disabled>

                            Supprimer le compte

                        </button>

                    </div>

                </form>

            </dialog>
        </main>