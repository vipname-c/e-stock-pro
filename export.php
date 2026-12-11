<?php
// export.php : AUCUN espace ni HTML avant ce fichier, sinon header() échoue ("headers already sent").
require_once __DIR__ . '/config/database.php';
exigerConnexion();

try {
    (new StockManager())->exporterStockCSV('inventaire_' . date('Y-m-d') . '.csv');
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'Erreur lors de la génération du CSV.';
}
exit;
