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

$id_utilisateur = $_SESSION['user']['id'];

$message = "";
$type_message = "";

// ==========================
// Récupération du profil
// ==========================

$req = $bdd->prepare("
    SELECT utilisateur.*,
           role.libelle AS role,
           etablissement.nom AS etablissement,
           etablissement.ville AS ville_etablissement
    FROM utilisateur
    INNER JOIN role
        ON utilisateur.id_role = role.id
    LEFT JOIN etablissement
        ON utilisateur.id_etablissement = etablissement.id
    WHERE utilisateur.id = :id
");

$req->execute([
    'id' => $id_utilisateur
]);

$utilisateur = $req->fetch(PDO::FETCH_ASSOC);

// Vérification de l'existence du compte
if (!$utilisateur) {
    unset($_SESSION['user']);
    header("Location: index.php?page=connexion");
    exit;
}

$id_role = (int) $utilisateur['id_role'];

// ==========================
// Informations selon le rôle
// ==========================

switch ($id_role) {

    case 1:
        $role = "Bénévole";
        $classe_role = "role-benevole";
        $description_role = "Engagé dans les actions solidaires de l'Ordre de Malte.";
        $lien_espace = "index.php?page=listeactivite";
        $texte_espace = "Consulter les activités";
        break;

    case 2:
        $role = "Responsable";
        $classe_role = "role-responsable";
        $description_role = "Organisation des activités et coordination des bénévoles.";
        $lien_espace = "index.php?page=activitesresponsable";
        $texte_espace = "Gérer les activités";
        break;

    case 3:
        $role = "Administrateur";
        $classe_role = "role-administrateur";
        $description_role = "Administration des utilisateurs et de Malte Connect.";
        $lien_espace = "index.php?page=accueil";
        $texte_espace = "Accéder à mon espace administrateur";
        break;

    default:
        http_response_code(403);
        exit("Votre rôle est invalide.");
}

// ==========================
// Protection des formulaires
// ==========================

if (empty($_SESSION['csrf_profil'])) {
    $_SESSION['csrf_profil'] = bin2hex(random_bytes(32));
}

// Récupération sécurisée d'un champ POST
function champProfil($nom) {
    return isset($_POST[$nom]) && is_string($_POST[$nom])
        ? $_POST[$nom]
        : '';
}

// Fonction pour sécuriser l'affichage HTML
function afficherProfil($valeur) {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

// Message après une modification réussie
if (isset($_SESSION['message_profil'])) {

    $message = $_SESSION['message_profil'];
    $type_message = "succes";

    unset($_SESSION['message_profil']);
}

// ==========================
// Traitements des formulaires
// ==========================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_profil'], champProfil('csrf'))) {

        $message = "Requête invalide.";
        $type_message = "erreur";

    // ==========================
    // Modification du profil
    // ==========================

    } elseif (isset($_POST['modifier_profil'])) {

        $nom = trim(champProfil('nom'));
        $prenom = trim(champProfil('prenom'));
        $email = trim(champProfil('email'));
        $tel = trim(champProfil('tel'));
        $date_naissance = champProfil('date_naissance');

        $date = DateTime::createFromFormat('!Y-m-d', $date_naissance);

        // Vérification des champs
        if (
            empty($nom) ||
            empty($prenom) ||
            empty($email) ||
            empty($tel) ||
            empty($date_naissance)
        ) {

            $message = "Veuillez remplir tous les champs.";
            $type_message = "erreur";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Adresse email invalide.";
            $type_message = "erreur";

        } elseif (
            strlen($nom) > 255 ||
            strlen($prenom) > 255 ||
            strlen($email) > 255 ||
            strlen($tel) > 255
        ) {

            $message = "Un des champs est trop long.";
            $type_message = "erreur";

        } elseif (
            !$date ||
            $date->format('Y-m-d') !== $date_naissance ||
            $date_naissance > date('Y-m-d')
        ) {

            $message = "Date de naissance invalide.";
            $type_message = "erreur";

        } elseif (
            $email !== $utilisateur['email'] &&
            !password_verify(
                champProfil('mdp_email'),
                $utilisateur['mdp']
            )
        ) {

            $message = "Confirmez votre mot de passe pour modifier votre email.";
            $type_message = "erreur";

        } else {

            // Vérification de l'adresse email
            $req = $bdd->prepare("
                SELECT id
                FROM utilisateur
                WHERE email = :email
                AND id != :id
            ");

            $req->execute([
                'email' => $email,
                'id' => $id_utilisateur
            ]);

            if ($req->fetchColumn()) {

                $message = "Cette adresse email est déjà utilisée.";
                $type_message = "erreur";

            } else {

                try {

                    // Mise à jour des informations
                    $req = $bdd->prepare("
                        UPDATE utilisateur
                        SET nom = :nom,
                            prenom = :prenom,
                            email = :email,
                            tel = :tel,
                            date_naissance = :date_naissance,
                            reset_token_hash = NULL, reset_expire = NULL
                        WHERE id = :id
                    ");

                    $req->execute([
                        'nom' => $nom,
                        'prenom' => $prenom,
                        'email' => $email,
                        'tel' => $tel,
                        'date_naissance' => $date_naissance,
                        'id' => $id_utilisateur
                    ]);

                    // Mise à jour de la session
                    $_SESSION['user']['nom'] = $nom;
                    $_SESSION['user']['prenom'] = $prenom;
                    $_SESSION['user']['email'] = $email;

                    $_SESSION['message_profil'] =
                        "Vos informations ont été modifiées avec succès.";

                    header("Location: index.php?page=profil");
                    exit;

                } catch (PDOException $e) {

                    $message = "Impossible de modifier vos informations.";
                    $type_message = "erreur";
                }
            }
        }

    // ==========================
    // Suppression du compte
    // ==========================

    } elseif (isset($_POST['supprimer_compte'])) {

        $mdp_suppression = champProfil('mdp_suppression');

        // Seuls les bénévoles peuvent supprimer leur compte
        if ($id_role !== 1) {

            $message = "Vous ne pouvez pas supprimer votre compte.";
            $type_message = "erreur";

        } elseif (!isset($_POST['confirmation_suppression'])) {

            $message = "Veuillez confirmer la suppression.";
            $type_message = "erreur";

        } elseif (!password_verify(
            $mdp_suppression,
            $utilisateur['mdp']
        )) {

            $message = "Le mot de passe est incorrect.";
            $type_message = "erreur";

        } else {

            try {

                // Démarrage de la transaction
                $bdd->beginTransaction();

                // Suppression des inscriptions
                $req = $bdd->prepare("
                    DELETE FROM inscription
                    WHERE id_utilisateur = :id
                ");

                $req->execute([
                    'id' => $id_utilisateur
                ]);

                // Suppression des disponibilités
                $req = $bdd->prepare("
                    DELETE FROM disponibilite
                    WHERE id_utilisateur = :id
                ");

                $req->execute([
                    'id' => $id_utilisateur
                ]);

                // Suppression du compte bénévole
                $req = $bdd->prepare("
                    DELETE FROM utilisateur
                    WHERE id = :id
                    AND id_role = 1
                ");

                $req->execute([
                    'id' => $id_utilisateur
                ]);

                if ($req->rowCount() !== 1) {
                    throw new RuntimeException(
                        "Le compte ne peut pas être supprimé."
                    );
                }

                // Validation des suppressions
                $bdd->commit();

                // Suppression de la session
                $_SESSION = [];
                session_destroy();

                // Retour vers l'accueil public
                header("Location: index.php?page=accueil");
                exit;

            } catch (Exception $e) {

                // Annulation en cas d'erreur
                if ($bdd->inTransaction()) {
                    $bdd->rollBack();
                }

                $message = "Impossible de supprimer votre compte.";
                $type_message = "erreur";
            }
        }

    // ==========================
    // Modification du mot de passe
    // ==========================

    } elseif (isset($_POST['modifier_mdp'])) {

        $ancien_mdp = champProfil('ancien_mdp');
        $nouveau_mdp = champProfil('nouveau_mdp');
        $confirmation_mdp = champProfil('confirmation_mdp');

        if (
            empty($ancien_mdp) ||
            empty($nouveau_mdp) ||
            empty($confirmation_mdp)
        ) {

            $message = "Veuillez remplir tous les champs.";
            $type_message = "erreur";

        } elseif (!password_verify($ancien_mdp, $utilisateur['mdp'])) {

            $message = "Le mot de passe actuel est incorrect.";
            $type_message = "erreur";

        } elseif (!motDePasseValide($nouveau_mdp)) {

            $message = aideMotDePasse();
            $type_message = "erreur";

        } elseif ($nouveau_mdp !== $confirmation_mdp) {

            $message = "Les mots de passe ne correspondent pas.";
            $type_message = "erreur";

        } else {

            // Hachage du nouveau mot de passe
            $mdp_hash = password_hash(
                $nouveau_mdp,
                PASSWORD_DEFAULT
            );

            // Mise à jour dans la BDD
            $req = $bdd->prepare("
                UPDATE utilisateur
                SET mdp = :mdp, reset_token_hash = NULL, reset_expire = NULL
                WHERE id = :id
            ");

            $req->execute([
                'mdp' => $mdp_hash,
                'id' => $id_utilisateur
            ]);

            $_SESSION['user']['empreinte_mdp'] = hash('sha256', $mdp_hash);
            session_regenerate_id(true);

            $_SESSION['message_profil'] =
                "Votre mot de passe a été modifié avec succès.";

            header("Location: index.php?page=profil");
            exit;
        }
    }
}

?>

<main class="contenu profil-page">

    <!-- ==========================
         TITRE DE LA PAGE
         ========================== -->

    <div class="profil-navigation">

        <a href="index.php?page=accueil">Accueil</a>

        <span>/</span>

        <span>Mon profil</span>

    </div>

    <div class="profil-titre">

        <h1>Mon profil</h1>

        <p>
            Gérez votre compte et vos informations personnelles.
        </p>

    </div>

    <!-- ==========================
         MESSAGE
         ========================== -->

    <?php if (!empty($message)) { ?>

        <div class="profil-message <?= afficherProfil($type_message) ?>"
             role="status">

            <?= afficherProfil($message) ?>

        </div>

    <?php } ?>

    <!-- ==========================
         CARTE UTILISATEUR
         ========================== -->

    <section class="profil-identite">

        <div class="profil-banniere">

            <span>MALTE CONNECT</span>

        </div>

        <div class="profil-identite-contenu">

            <!-- Avatar avec les initiales -->

            <div class="profil-avatar">

                <?= afficherProfil(
                    mb_strtoupper(
                        mb_substr($utilisateur['prenom'], 0, 1) .
                        mb_substr($utilisateur['nom'], 0, 1)
                    )
                ) ?>

            </div>

            <div class="profil-identite-infos">

                <h2>

                    <?= afficherProfil($utilisateur['prenom']) ?>

                    <?= afficherProfil($utilisateur['nom']) ?>

                </h2>

                <p>
                    <?= afficherProfil($utilisateur['email']) ?>
                </p>

                <span class="profil-role <?= $classe_role ?>">

                    <?= afficherProfil($role) ?>

                </span>

            </div>

        </div>

        <div class="profil-description">

            <p>
                <?= afficherProfil($description_role) ?>
            </p>

            <a href="<?= afficherProfil($lien_espace) ?>"
               class="profil-lien">

                <?= afficherProfil($texte_espace) ?> &rarr;

            </a>

        </div>

    </section>

    <!-- ==========================
         INFORMATIONS DU COMPTE
         ========================== -->

    <div class="profil-grille">

        <!-- Informations personnelles -->

        <section class="profil-carte">

            <div class="profil-carte-titre">

                <h2>Informations personnelles</h2>

                <p>
                    Consultez et modifiez vos coordonnées.
                </p>

            </div>

            <form method="POST"
                  action="index.php?page=profil"
                  class="profil-formulaire">

                <input type="hidden"
                       name="csrf"
                       value="<?= afficherProfil($_SESSION['csrf_profil']) ?>">

                <div class="profil-champs">

                    <div class="profil-champ">

                        <label for="prenom">Prénom</label>

                        <input type="text"
                               id="prenom"
                               name="prenom"
                               value="<?= afficherProfil($utilisateur['prenom']) ?>"
                               maxlength="255"
                               required>

                    </div>

                    <div class="profil-champ">

                        <label for="nom">Nom</label>

                        <input type="text"
                               id="nom"
                               name="nom"
                               value="<?= afficherProfil($utilisateur['nom']) ?>"
                               maxlength="255"
                               required>

                    </div>

                    <div class="profil-champ profil-champ-large">

                        <label for="email">Adresse email</label>

                        <input type="email"
                               id="email"
                               name="email"
                               value="<?= afficherProfil($utilisateur['email']) ?>"
                               maxlength="255"
                               required>

                    </div>

                    <div class="profil-champ">

                        <label for="tel">Téléphone</label>

                        <input type="tel"
                               id="tel"
                               name="tel"
                               value="<?= afficherProfil($utilisateur['tel']) ?>"
                               maxlength="255"
                               required>

                    </div>

                    <div class="profil-champ">

                        <label for="date_naissance">Date de naissance</label>

                        <input type="date"
                               id="date_naissance"
                               name="date_naissance"
                               value="<?= afficherProfil($utilisateur['date_naissance']) ?>"
                               max="<?= date('Y-m-d') ?>"
                               required>

                    </div>

                    <div class="profil-champ profil-champ-large">

                        <label for="mdp_email">Mot de passe actuel</label>

                        <input type="password"
                               id="mdp_email"
                               name="mdp_email"
                               autocomplete="current-password"
                               placeholder="Uniquement si vous modifiez votre email">

                    </div>

                </div>

                <button type="submit"
                        name="modifier_profil"
                        class="bouton">

                    Enregistrer les modifications

                </button>

            </form>

        </section>

        <!-- Informations complémentaires -->

        <section class="profil-carte">

            <div class="profil-carte-titre">

                <h2>Mon compte</h2>

                <p>Informations relatives à votre espace.</p>

            </div>

            <div class="profil-information">

                <span>Rôle utilisateur</span>

                <strong>
                    <?= afficherProfil($role) ?>
                </strong>

            </div>

            <div class="profil-information">

                <span>Membre depuis</span>

                <strong>

                    <?= afficherProfil(
                        date(
                            'd/m/Y',
                            strtotime($utilisateur['date_inscription'])
                        )
                    ) ?>

                </strong>

            </div>

            <!-- Établissement uniquement pour les bénévoles -->

            <?php if ($id_role == 1) { ?>

                <div class="profil-information">

                    <span>Établissement scolaire</span>

                    <strong>

                        <?= afficherProfil(
                            $utilisateur['etablissement']
                            ?? 'Non renseigné'
                        ) ?>

                    </strong>

                </div>

                <?php if (!empty($utilisateur['ville_etablissement'])) { ?>

                    <div class="profil-information">

                        <span>Ville de l'établissement</span>

                        <strong>

                            <?= afficherProfil(
                                $utilisateur['ville_etablissement']
                            ) ?>

                        </strong>

                    </div>

                <?php } ?>

            <?php } ?>

            <div class="profil-information">

                <span>Statut du compte</span>

                <strong class="profil-actif">
                    Compte actif
                </strong>

            </div>

            <div class="profil-note">

                Pour toute modification de votre rôle ou
                de votre rattachement scolaire, contactez
                un administrateur.

            </div>

        </section>

        <!-- ==========================
             SÉCURITÉ
             ========================== -->

        <section class="profil-carte profil-securite">

            <div class="profil-carte-titre">

                <h2>Sécurité du compte</h2>

                <p>
                    Modifiez votre mot de passe pour protéger votre compte.
                </p>

            </div>

            <form method="POST"
                  action="index.php?page=profil"
                  class="profil-formulaire">

                <input type="hidden"
                       name="csrf"
                       value="<?= afficherProfil($_SESSION['csrf_profil']) ?>">

                <div class="profil-champs">

                    <div class="profil-champ profil-champ-large">

                        <label for="ancien_mdp">
                            Mot de passe actuel
                        </label>

                        <input type="password"
                               id="ancien_mdp"
                               name="ancien_mdp"
                               autocomplete="current-password"
                               placeholder="Votre mot de passe actuel"
                               required>

                    </div>

                    <div class="profil-champ">

                        <label for="nouveau_mdp">
                            Nouveau mot de passe
                        </label>

                        <input type="password"
                               id="nouveau_mdp"
                               name="nouveau_mdp"
                               autocomplete="new-password"
                               minlength="8"
                               maxlength="72"
                               aria-describedby="regles-mdp-profil"
                               placeholder="8 caractères minimum"
                               required>
                        <p id="regles-mdp-profil" class="regles-mdp"><?= afficherProfil(aideMotDePasse()) ?></p>

                    </div>

                    <div class="profil-champ">

                        <label for="confirmation_mdp">
                            Confirmer le mot de passe
                        </label>

                        <input type="password"
                               id="confirmation_mdp"
                               name="confirmation_mdp"
                               autocomplete="new-password"
                               minlength="8"
                               maxlength="72"
                               placeholder="Confirmer le mot de passe"
                               required>

                    </div>

                </div>

                <button type="submit"
                        name="modifier_mdp"
                        class="bouton">

                    Modifier mon mot de passe

                </button>

            </form>

        </section>

        <!-- ==========================
        SUPPRESSION DU COMPTE
        ========================== -->

    <?php if ($id_role === 1) { ?>

        <section class="profil-carte profil-danger">

            <div class="profil-carte-titre">

                <h2>Supprimer mon compte</h2>

                <p>Cette action est définitive et irréversible.</p>

            </div>

            <p class="danger-description">
                Vos informations personnelles, vos inscriptions
                et vos disponibilités seront supprimées.
            </p>

            <form method="POST"
                action="index.php?page=profil"
                class="profil-formulaire">

                <input type="hidden"
                    name="csrf"
                    value="<?= afficherProfil($_SESSION['csrf_profil']) ?>">

                <div class="profil-champ">

                    <label for="mdp_suppression">
                        Mot de passe actuel
                    </label>

                    <input type="password"
                        id="mdp_suppression"
                        name="mdp_suppression"
                        autocomplete="current-password"
                        required>

                </div>

                <label class="confirmation-suppression">

                    <input type="checkbox"
                        name="confirmation_suppression"
                        value="1"
                        required>

                    Je confirme vouloir supprimer définitivement mon compte.

                </label>

                <button type="submit"
                        name="supprimer_compte"
                        class="bouton-danger">

                    Supprimer définitivement mon compte

                </button>

            </form>

        </section>

    <?php } ?>

    </div>

</main>