<main class="page-footer">
    <h1>Nous contacter</h1>

    <p>
        Vous souhaitez obtenir des informations sur nos
        activités solidaires ou devenir bénévole à Vincennes ?
        Contactez-nous à l'aide du formulaire ci-dessous.
    </p>

    <?php if (isset($_SESSION['contact_succes'])): ?>

    <p class="contact-succes" role="status">
        <?= htmlspecialchars($_SESSION['contact_succes'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <?php unset($_SESSION['contact_succes']); ?>

<?php endif; ?>

<?php if (isset($_SESSION['contact_erreur'])): ?>

    <p class="contact-erreur" role="alert">
        <?= htmlspecialchars($_SESSION['contact_erreur'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <?php unset($_SESSION['contact_erreur']); ?>

<?php endif; ?>
<p>* indique les champs obligatoires.</p>

    <form method="POST" action="traitement-contact.php" class="form-contact">

    <input type="hidden" name="csrf"
        value="<?= htmlspecialchars($_SESSION['csrf_formulaire'], ENT_QUOTES, 'UTF-8') ?>">

        <label for="prenom">Prénom *</label>
        <input type="text" id="prenom" name="prenom" required>

        <label for="nom">Nom *</label>
        <input type="text" id="nom" name="nom" required>

        <label for="email">E-mail *</label>
        <input type="email" id="email" name="email" required>

        <label for="telephone">Téléphone</label>
        <input type="tel" id="telephone" name="telephone">

        <label for="sujet">Sujet *</label>
        <select id="sujet" name="sujet" required>
            <option value="">Sélectionnez un sujet</option>
            <option value="Benevolat">Devenir bénévole</option>
            <option value="Petit-dejeuner">Petit-déjeuner solidaire</option>
            <option value="Maraudes">Maraudes</option>
            <option value="Collectes">Collectes</option>
            <option value="Assistance">Assistance technique</option>
            <option value="Autre">Autre demande</option>
        </select>

        <label for="message">Message *</label>
        <textarea id="message" name="message"
                  rows="6" required></textarea>

        <p>
            Les informations saisies sont destinées
            au traitement de votre demande.
        </p>

        <button type="submit">Envoyer le message</button>

    </form>
</main>