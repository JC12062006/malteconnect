
//""""""""""CARROUSEL"""""""""""""

document.addEventListener("DOMContentLoaded", () => {

    let imageActuelle = 0;
    let animationEnCours = false;

    const images = document.querySelectorAll(".carousel-images img");

    if (images.length >= 2) {

        // Initialisation
        images.forEach((image, index) => {
            image.classList.toggle("active", index === 0);
        });

        function afficherImage(index, direction) {

            if (animationEnCours) return;

            animationEnCours = true;

            const ancienneImage = images[imageActuelle];
            const nouvelIndex = (index + images.length) % images.length;
            const nouvelleImage = images[nouvelIndex];

            // Préparer la nouvelle image
            nouvelleImage.classList.add("entering");

            if (direction < 0) {
                nouvelleImage.classList.add("entering-left");
            }

            // Forcer le navigateur à appliquer la position
            nouvelleImage.offsetWidth;

            // Lancer les animations
            requestAnimationFrame(() => {

                ancienneImage.classList.add(
                    direction > 0 ? "leaving-left" : "leaving-right"
                );

                nouvelleImage.classList.add("active");

                // Attendre la fin de la transition
                nouvelleImage.addEventListener("transitionend", function terminer() {

                    nouvelleImage.removeEventListener("transitionend", terminer);

                    ancienneImage.classList.remove(
                        "active",
                        "leaving-left",
                        "leaving-right"
                    );

                    nouvelleImage.classList.remove(
                        "entering",
                        "entering-left"
                    );

                    imageActuelle = nouvelIndex;
                    animationEnCours = false;

                }, { once: true });

            });
        }

        // Défilement automatique
        setInterval(() => {
            afficherImage(imageActuelle + 1, 1);
        }, 4000);

    }

});


//""""""""""AFFICHER / CACHER LYCEE"""""""""""""

document.addEventListener("DOMContentLoaded", () => {

    const checkbox = document.getElementById("lyceen");
    const champ = document.getElementById("champ-lycee");

    if (checkbox && champ) {

        checkbox.addEventListener("change", function () {

            champ.style.display = this.checked ? "block" : "none";

            // Rendre les champs obligatoires si la case est cochée
            document.getElementById("lycee").required = this.checked;
            document.getElementById("ville").required = this.checked;

        });

    }

});

// ==========================
// AFFICHER / MASQUER
// LES MOTS DE PASSE
// ==========================

document.addEventListener("DOMContentLoaded", () => {

    document.querySelectorAll('input[type="password"]').forEach((champ) => {

        if (!champ.id) return;

        const label = document.createElement("label");
        label.className = "afficher-mdp";

        const caseAfficher = document.createElement("input");

        caseAfficher.type = "checkbox";
        caseAfficher.setAttribute("aria-controls", champ.id);

        const texte = document.createElement("span");
        texte.textContent = "Afficher le mot de passe";

        const titre = document.querySelector(
            'label[for="' + champ.id + '"]'
        );

        if (titre && champ.id !== "mdp") {
            caseAfficher.setAttribute(
                "aria-label",
                "Afficher le mot de passe — " + titre.textContent.trim()
            );
        }

        label.append(caseAfficher, texte);

        champ.after(label);

        caseAfficher.addEventListener("change", () => {

            champ.type = caseAfficher.checked
                ? "text"
                : "password";

        });

    });

});

/* ========================================
   CONFIRMATION D'INSCRIPTION
   ======================================== */

document.addEventListener("DOMContentLoaded", function () {

    const popup = document.getElementById("popup-inscription");

    if (popup) {
        popup.showModal();
    }

});
