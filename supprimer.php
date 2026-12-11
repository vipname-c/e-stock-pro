<?php
// supprimer.php : suppression (ADMIN uniquement, POST uniquement)
require_once __DIR__ . '/config/database.php';
exigerAdmin();   // bloque un GESTIONNAIRE même s'il tape l'URL

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null) {
    definirFlash('erreur', 'Identifiant invalide.');
} else {
    try {
        $manager = new StockManager();
        if ($manager->getProduitById($id) === null) {
            definirFlash('erreur', 'Produit introuvable.');
        } else {
            $manager->supprimerProduit($id);
            definirFlash('succes', 'Produit supprimé.');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        definirFlash('erreur', 'Erreur lors de la suppression.');
    }
}
header('Location: index.php'); // PRG
exit;
