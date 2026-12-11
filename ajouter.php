<?php
// ajouter.php : formulaire d'ajout (ADMIN)
require_once __DIR__ . '/config/database.php';
exigerAdmin();

$manager = new StockManager();
$erreurs = [];
// Valeurs par défaut du formulaire (réaffichées si une erreur survient)
$valeurs = ['libelle' => '', 'prix' => '', 'quantite' => '0', 'seuil_alerte' => '5', 'categorie_id' => ''];

try {
    $categories = $manager->getCategories();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $categories = [];
}
$idsCategories = array_map('intval', array_column($categories, 'id')); // ids valides

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $_) {                  // récupère chaque champ attendu
        $valeurs[$cle] = trim($_POST[$cle] ?? '');
    }
    $prixTexte = str_replace(',', '.', $valeurs['prix']); // accepte 12,5 et 12.5

    // ----- Validation serveur -----
    if ($valeurs['libelle'] === '' || mb_strlen($valeurs['libelle']) > 100) {
        $erreurs[] = 'Le libellé est obligatoire (100 caractères maximum).';
    }
    if (!is_numeric($prixTexte) || (float)$prixTexte <= 0) {
        $erreurs[] = 'Le prix doit être un nombre strictement positif.';
    }
    if (filter_var($valeurs['quantite'], FILTER_VALIDATE_INT) === false || (int)$valeurs['quantite'] < 0) {
        $erreurs[] = 'La quantité doit être un entier positif ou nul.';
    }
    if (filter_var($valeurs['seuil_alerte'], FILTER_VALIDATE_INT) === false || (int)$valeurs['seuil_alerte'] < 0) {
        $erreurs[] = "Le seuil d'alerte doit être un entier positif ou nul.";
    }
    if ($valeurs['categorie_id'] !== '' && !in_array((int)$valeurs['categorie_id'], $idsCategories, true)) {
        $erreurs[] = 'Catégorie invalide.';
    }

    // ----- Écriture seulement si aucune erreur -----
    if (empty($erreurs)) {
        try {
            $produit = new Produit(
                null, $valeurs['libelle'], (float)$prixTexte, (int)$valeurs['quantite'],
                (int)$valeurs['seuil_alerte'],
                $valeurs['categorie_id'] === '' ? null : (int)$valeurs['categorie_id']
            );
            $manager->ajouterProduit($produit);
            definirFlash('succes', 'Produit ajouté avec succès.');
            header('Location: index.php'); // PRG
            exit;
        } catch (InvalidArgumentException $e) {      // règle métier violée dans un setter
            $erreurs[] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            // Code 1062 = doublon (contrainte UNIQUE) ; 1452 = clé étrangère invalide
            $code = $e->errorInfo[1] ?? 0;
            $erreurs[] = $code === 1062 ? 'Ce produit existe déjà.' : "Erreur lors de l'enregistrement.";
        }
    }
}

$titre = 'Ajouter un produit';
require __DIR__ . '/templates/header.php';
?>
<div class="card">
    <h2>Ajouter un produit</h2>
    <?php if ($erreurs): ?>
        <ul class="erreurs"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" action="ajouter.php">
        <label>Libellé</label>
        <input type="text" name="libelle" value="<?= e($valeurs['libelle']) ?>" required>
        <label>Prix (DH)</label>
        <input type="text" name="prix" value="<?= e($valeurs['prix']) ?>" required>
        <label>Quantité</label>
        <input type="number" name="quantite" min="0" value="<?= e($valeurs['quantite']) ?>" required>
        <label>Seuil d'alerte</label>
        <input type="number" name="seuil_alerte" min="0" value="<?= e($valeurs['seuil_alerte']) ?>" required>
        <label>Catégorie</label>
        <select name="categorie_id">
            <option value="">-- Aucune --</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= e((string)$c['id']) ?>" <?= $valeurs['categorie_id'] === (string)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p><button class="btn btn-vert" type="submit">Enregistrer</button>
           <a class="btn btn-gris" href="index.php">Annuler</a></p>
    </form>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
