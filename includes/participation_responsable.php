<?php
// Participation personnelle du responsable, commune à l'accueil et au planning.
if (!defined('ROOT') || (int) ($_SESSION['user']['id_role'] ?? 0) !== 2) {
    http_response_code(403); exit('Accès interdit.');
}
$idResponsable = (int) $_SESSION['user']['id'];
$_SESSION['csrf_participation'] ??= bin2hex(random_bytes(32));
$messageParticipation = $_SESSION['flash_participation'] ?? '';
unset($_SESSION['flash_participation']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['participation'])) {
    $action = $_POST['participation'];
    $id = filter_var($_POST['activite_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if (!is_string($_POST['csrf_participation'] ?? null) || !hash_equals($_SESSION['csrf_participation'], $_POST['csrf_participation'])) {
        http_response_code(403); exit('Requête invalide.');
    }
    try {
        if (!$id || !in_array($action, ['inscrire','annuler'], true)) throw new DomainException('Action invalide.');
        $bdd->beginTransaction();
        $q = $bdd->prepare('SELECT nb_place, cloturee, TIMESTAMP(date_activite, heure_debut) > NOW() AS a_venir FROM activite WHERE id = ? FOR UPDATE');
        $q->execute([$id]); $activite = $q->fetch(PDO::FETCH_ASSOC);
        if (!$activite || $activite['cloturee'] || !$activite['a_venir']) throw new DomainException('Activité indisponible.');
        $q = $bdd->prepare('SELECT id, statut FROM inscription WHERE id_utilisateur = ? AND id_activite = ? FOR UPDATE');
        $q->execute([$idResponsable, $id]); $ins = $q->fetch(PDO::FETCH_ASSOC);
        if ($action === 'annuler') {
            if (!$ins || !in_array($ins['statut'], ['confirmee','en_attente'], true)) throw new DomainException('Aucune participation à annuler.');
            $q = $bdd->prepare("UPDATE inscription SET statut = 'annulee' WHERE id = ?"); $q->execute([$ins['id']]);
            $message = 'Participation annulée.';
        } else {
            if ($ins && $ins['statut'] === 'confirmee') throw new DomainException('Vous participez déjà à cette activité.');
            $q = $bdd->prepare("SELECT id FROM inscription WHERE id_activite = ? AND statut = 'confirmee' FOR UPDATE");
            $q->execute([$id]);
            if (count($q->fetchAll(PDO::FETCH_COLUMN)) >= (int) $activite['nb_place']) throw new DomainException('Cette activité est complète.');
            if ($ins) {
                $q = $bdd->prepare("UPDATE inscription SET statut = 'confirmee', date_inscription = CURRENT_TIMESTAMP WHERE id = ?"); $q->execute([$ins['id']]);
            } else {
                $q = $bdd->prepare("INSERT INTO inscription (id_utilisateur,id_activite,statut) VALUES (?,?,'confirmee')"); $q->execute([$idResponsable,$id]);
            }
            $message = 'Votre participation est confirmée.';
        }
        $bdd->commit();
    } catch (DomainException $e) {
        if ($bdd->inTransaction()) $bdd->rollBack(); $message = $e->getMessage();
    } catch (Throwable $e) {
        if ($bdd->inTransaction()) $bdd->rollBack(); error_log($e->getMessage()); $message = 'Impossible de modifier votre participation.';
    }
    $_SESSION['flash_participation'] = $message;
    header('Location: index.php?page=' . ($page === 'planning' ? 'planning' : 'accueil'), true, 303); exit;
}
