
document.addEventListener("DOMContentLoaded", () => {

    let imageActuelle = 0;
    let animationEnCours = false;

    const images = document.querySelectorAll(".carousel-images img");

    if (images.length < 2) return;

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

        // Préparer la nouvelle image hors du carrousel
        nouvelleImage.classList.add("entering");

        if (direction < 0) {
            nouvelleImage.classList.add("entering-left");
        }

        // Forcer le navigateur à appliquer la position
        nouvelleImage.offsetWidth;

        // Lancer les deux animations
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

});
