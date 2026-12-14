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