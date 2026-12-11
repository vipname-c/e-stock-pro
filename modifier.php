<?php
// modifier.php : formulaire de modification (ADMIN)
require_once __DIR__ . '/config/database.php';
exigerAdmin();

$manager = new StockManager();
$erreurs = [];

// L'id vient de l'URL (GET) au 1er affichage, du champ caché (POST) à la soumission.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    definirFlash('erreur', 'Identifiant invalide.');
    header('Location: index.php');
    exit;
}

try {
    $produit = $manager->getProduitById($id);
    $categories = $manager->getCategories();
} catch (PDOException $e) {
    error_log($e->getMessage());
    definirFlash('erreur', 'Erreur de chargement.');
    header('Location: index.php');
    exit;
}
if ($produit === null) {
    definirFlash('erreur', 'Produit introuvable.');
    header('Location: index.php');
    exit;
}
$idsCategories = array_map('intval', array_column($categories, 'id'));

// Valeurs pré-remplies avec les données actuelles du produit.
$valeurs = [
    'libelle' => $produit->getLibelle(),
    'prix' => (string)$produit->getPrix(),
    'quantite' => (string)$produit->getQuantite(),
    'seuil_alerte' => (string)$produit->getSeuilAlerte(),
    'categorie_id' => (string)($produit->getCategorieId() ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $_) {
        $valeurs[$cle] = trim($_POST[$cle] ?? '');
    }
    $prixTexte = str_replace(',', '.', $valeurs['prix']);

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

    if (empty($erreurs)) {
        try {
            // On met à jour l'objet via ses setters (validation métier au passage).
            $produit->setLibelle($valeurs['libelle']);
            $produit->setPrix((float)$prixTexte);
            $produit->setQuantite((int)$valeurs['quantite']);
            $produit->setSeuilAlerte((int)$valeurs['seuil_alerte']);
            $produit->setCategorieId($valeurs['categorie_id'] === '' ? null : (int)$valeurs['categorie_id']);
            $manager->modifierProduit($produit);
            definirFlash('succes', 'Produit modifié avec succès.');
            header('Location: index.php'); // PRG
            exit;
        } catch (InvalidArgumentException $e) {
            $erreurs[] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $erreurs[] = 'Erreur lors de la modification.';
        }
    }
}

$titre = 'Modifier un produit';
require __DIR__ . '/templates/header.php';
?>
<div class="card">
    <h2>Modifier le produit #<?= e((string)$id) ?></h2>
    <?php if ($erreurs): ?>
        <ul class="erreurs"><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" action="modifier.php">
        <input type="hidden" name="id" value="<?= e((string)$id) ?>">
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
        <p><button class="btn btn-vert" type="submit">Mettre à jour</button>
           <a class="btn btn-gris" href="index.php">Annuler</a></p>
    </form>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
