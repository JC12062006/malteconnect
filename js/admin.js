document.addEventListener("DOMContentLoaded", function () {
    const recherche = document.getElementById("admin-recherche");
    const filtre = document.getElementById("admin-filtre");
    const filtreEmail = document.getElementById("admin-filtre-email");
    const lignes = document.querySelectorAll(".admin-ligne");
    const compteur = document.getElementById("admin-compteur");
    const vide = document.getElementById("admin-vide");

    if (!recherche || !filtre || !filtreEmail) return;

    // Une recherche fonctionne aussi sans accents.
    function normaliser(texte) {
        return texte.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
    }

    function filtrer() {
        const texte = normaliser(recherche.value.trim());
        let nombre = 0;

        lignes.forEach(function (ligne) {
            const identite = normaliser(ligne.querySelector(".admin-identite").textContent);

            const bonRole = filtre.value === "" || ligne.dataset.role === filtre.value;

            // Vérification du filtre email.
            const bonEmail = filtreEmail.value === "" || ligne.dataset.emailVerifie === filtreEmail.value;

            const visible = identite.includes(texte) && bonRole && bonEmail;

            ligne.hidden = !visible;

            if (visible) nombre++;
        });

        if (compteur) compteur.textContent = nombre + " compte(s)";
        if (vide) vide.hidden = nombre !== 0;
    }

    recherche.addEventListener("input", filtrer);
    filtre.addEventListener("change", filtrer);
    filtreEmail.addEventListener("change", filtrer);

    filtrer();

    // Demander une confirmation avant de modifier des droits.
    document.querySelectorAll(".admin-form-role").forEach(function (formulaire) {
        formulaire.addEventListener("submit", function (event) {
            const nouveauRole = formulaire.querySelector("select");
            const actuel = formulaire.closest("tr").dataset.role;

            if (nouveauRole.value === actuel) {
                event.preventDefault();
                return;
            }

            const libelle = nouveauRole.options[nouveauRole.selectedIndex].text;

            if (!confirm("Attribuer le rôle « " + libelle + " » à cet utilisateur ?")) {
                event.preventDefault();
            }
        });
    });
});

/* ========================================
   CONFIRMATION DE SUPPRESSION
   ======================================== */

document.addEventListener("DOMContentLoaded", function () {

    const modal = document.getElementById("admin-modal-suppression");

    if (!modal) return;

    const nom = document.getElementById("admin-modal-nom");
    const email = document.getElementById("admin-modal-email");
    const inscriptions = document.getElementById("admin-modal-inscriptions");
    const id = document.getElementById("admin-modal-id");

    const confirmation = document.getElementById("admin-confirmation-suppression");
    const annuler = document.getElementById("admin-annuler-suppression");
    const valider = document.getElementById("admin-valider-suppression");
    const formulaire = document.getElementById("admin-form-suppression");

    // Ouvrir la fenêtre de confirmation.

    document.querySelectorAll(".admin-bouton-supprimer")
        .forEach(function (bouton) {

            bouton.addEventListener("click", function () {

                nom.textContent = bouton.dataset.nom;
                email.textContent = bouton.dataset.email;

                inscriptions.textContent =
                    bouton.dataset.inscriptions + " inscription(s)";

                id.value = bouton.dataset.id;

                confirmation.checked = false;
                valider.disabled = true;

                modal.showModal();

            });

        });

    // Activer le bouton après confirmation.

    confirmation.addEventListener("change", function () {

        valider.disabled = !confirmation.checked;

    });

    // Annuler la suppression.

    annuler.addEventListener("click", function () {

        modal.close();

    });

    // Vérifier la confirmation avant l'envoi.

    formulaire.addEventListener("submit", function (event) {

        if (!confirmation.checked || !id.value) {

            event.preventDefault();

        }

    });

    // Réinitialiser la fenêtre après fermeture.

    modal.addEventListener("close", function () {

        confirmation.checked = false;
        valider.disabled = true;
        id.value = "";

    });

});