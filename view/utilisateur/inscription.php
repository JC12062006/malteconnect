<?php

require_once ROOT . 'includes/verification_email.php';

$message = "";

if (isset($_POST['valider']) && empty($_SESSION['user'])) {

    if (!is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf_formulaire'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    if (
        !is_string($_POST['email'] ?? null) ||
        !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) ||
        strlen($_POST['email']) > 255
    ) {

        $message = "Veuillez saisir une adresse email valide.";

    } elseif (!motDePasseValide($_POST['mdp'] ?? null)) {

        $message = aideMotDePasse();

    } else {
        $id_etablissement = null;

        if (isset($_POST['lyceen']) && !empty($_POST['lycee']) && !empty($_POST['ville'])) {

            $infos = [
                ':nom' => $_POST['lycee'],
                ':ville' => $_POST['ville']
            ];

            // Le lycée existe déjà ?
            $req = $bdd->prepare("
                SELECT id FROM etablissement
                WHERE nom = :nom AND ville = :ville
            ");
            $req->execute($infos);
            $id_etablissement = $req->fetchColumn();

            // Sinon on le crée
            if (!$id_etablissement) {
                $req = $bdd->prepare("
                    INSERT INTO etablissement (nom, ville)
                    VALUES (:nom, :ville)
                ");
                $req->execute($infos);
                $id_etablissement = $bdd->lastInsertId();
            }
        }

        // Email déjà utilisé ?
        $req = $bdd->prepare("SELECT id FROM utilisateur WHERE email = :email");
        $req->execute([':email' => $_POST['email']]);

        if ($req->fetchColumn()) {

            $message = "Cet email est déjà utilisé.";

        } else {

            $req = $bdd->prepare("
                INSERT INTO utilisateur
                (nom, prenom, email, mdp, tel, date_naissance, id_etablissement, id_role)
                VALUES
                (:nom, :prenom, :email, :mdp, :tel, :date_naissance, :id_etablissement, :id_role)
            ");

            $req->execute([
                ':nom' => $_POST['nom'],
                ':prenom' => $_POST['prenom'],
                ':email' => $_POST['email'],
                ':mdp' => password_hash($_POST['mdp'], PASSWORD_DEFAULT),
                ':tel' => $_POST['tel'],
                ':date_naissance' => $_POST['date_naissance'],
                ':id_etablissement' => $id_etablissement,
                ':id_role' => 1
            ]);

                        // Récupération de l'identifiant du nouvel utilisateur
            $id_utilisateur = $bdd->lastInsertId();

            // Envoi du mail de confirmation
            if (envoyerVerificationEmail(
                $bdd,
                $id_utilisateur,
                $_POST['email'],
                $_POST['prenom']
            )) {

                $message = "Votre compte a été créé avec succès.
                Consultez votre boîte mail pour confirmer votre adresse email.";

            } else {

                $message = "Votre compte a été créé, mais le mail de confirmation
                n'a pas pu être envoyé. Vous pouvez demander un nouvel envoi.";

            }
        }
    }
}
?>

<main class="contenu">

    <div class="inscription-container">

        <!-- IMAGE À GAUCHE -->
        <div class="inscription-image">
        <img src="img/img_inscription_connexion.jpg"
        alt="Illustration de bienvenue">
        </div>

        <!-- FORMULAIRE À DROITE -->
        <div class="inscription-formulaire">

            <h1 class="titre-page">Créer un compte</h1>

            <?php if (empty($_SESSION['user'])) { ?>

                <form method="POST" action="" class="formulaire">

                    <input type="hidden" name="csrf"
                           value="<?= htmlspecialchars($_SESSION['csrf_formulaire']) ?>">

                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" required>

                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" required>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>

                    <label for="mdp">Créer un mot de passe</label>
                    <input type="password" id="mdp" name="mdp"
                           minlength="8" maxlength="72" autocomplete="new-password"
                           aria-describedby="regles-mdp" required>
                    <p id="regles-mdp" class="regles-mdp"><?= htmlspecialchars(aideMotDePasse()) ?></p>

                    <label for="tel">Téléphone</label>
                    <input type="tel" id="tel" name="tel" required>

                    <label for="date_naissance">Date de naissance</label>
                    <input type="date" id="date_naissance" name="date_naissance" required>

                    <div class="choix-inscription">

                        <label>
                            <input type="checkbox" id="lyceen" name="lyceen">
                            Êtes-vous lycéen
                        </label>

                        <label>
                            <input type="checkbox" name="scout">
                            Faites-vous partie des scouts
                        </label>

                    </div>

                    <div id="champ-lycee" style="display: none;">

                        <label for="lycee">Nom de l'établissement</label>
                        <input type="text" id="lycee" name="lycee">

                        <label for="ville">Ville</label>
                        <input type="text" id="ville" name="ville">

                    </div>

                    <button type="submit" name="valider" class="bouton">
                        S'inscrire
                    </button>
                </form>

            <?php } else { ?>

                <p class="message-info">Vous êtes déjà connecté.</p>

            <?php } ?>

            <?php if (!empty($message)) { ?>
                <p class="message-info">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php } ?>

        </div>

    </div>

</main>


