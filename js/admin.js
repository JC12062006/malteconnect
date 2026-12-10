document.addEventListener("DOMContentLoaded", function () {
    const recherche = document.getElementById("admin-recherche");
    const filtre = document.getElementById("admin-filtre");
    const lignes = document.querySelectorAll(".admin-ligne");
    const compteur = document.getElementById("admin-compteur");
    const vide = document.getElementById("admin-vide");

    if (!recherche || !filtre) return;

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
            const visible = identite.includes(texte) && bonRole;
            ligne.hidden = !visible;
            if (visible) nombre++;
        });

        compteur.textContent = nombre + " compte(s)";
        vide.hidden = nombre !== 0;
    }

    recherche.addEventListener("input", filtrer);
    filtre.addEventListener("change", filtrer);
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