<?php

// Vérification des règles du mot de passe
function motDePasseValide($mdp) {

    return is_string($mdp)
        && preg_match('/\A.{8,}\z/us', $mdp) === 1
        && strlen($mdp) <= 72
        && strpos($mdp, "\0") === false
        && preg_match('/[0-9]/', $mdp) === 1
        && preg_match('/[\p{P}\p{S}]/u', $mdp) === 1;

}

// Message commun
function aideMotDePasse() {

    return "Au moins 8 caractères, un chiffre (0 à 9) et un caractère spécial (ex. !, ?, @). Maximum 72 octets.";

}