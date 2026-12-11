<?php
// quantite.php : traite les boutons + / - (accessible aux ADMIN et GESTIONNAIRE)
require_once __DIR__ . '/config/database.php';
exigerConnexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {   // accès direct par URL (GET) refusé
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$delta = filter_input(INPUT_POST, 'delta', FILTER_VALIDATE_INT);

if ($id === false || $id === null || !in_array($delta, [1, -1], true)) { // delta limité à +1 / -1
    definirFlash('erreur', 'Requête invalide.');
} else {
    try {
        (new StockManager())->modifierQuantite($id, $delta);
        definirFlash('succes', 'Quantité mise à jour.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        definirFlash('erreur', 'Erreur lors de la mise à jour de la quantité.');
    }
}

// PRG : on revient au tableau de bord en conservant les filtres.
$filtres = array_filter([
    'recherche' => trim($_POST['recherche'] ?? ''),
    'categorie' => trim($_POST['categorie'] ?? ''),
], fn($v) => $v !== '');            // supprime les filtres vides
header('Location: index.php' . ($filtres ? '?' . http_build_query($filtres) : ''));
exit;
