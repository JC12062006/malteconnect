<?php

try {
    $user = 'root';
    $mdp = '';
    $bdd = new PDO('mysql:host=localhost;dbname=malte_connect;charset=utf8mb4', $user, $mdp);
} catch (PDOException $e) {
    print "ERREUR! : " . $e->getMessage();
    die();
}

?>